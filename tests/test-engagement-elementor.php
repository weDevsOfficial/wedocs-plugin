<?php
/**
 * The parts of wedocs/v1 that read an Elementor widget: the cards of a Docs
 * Grid and the "Need More Help" form.
 *
 * @package WeDocs
 */

/**
 * Each test runs in a process of its own, because the stand-in for Elementor
 * cannot be unloaded.
 */
class WeDocs_Engagement_Elementor_Test extends WeDocs_Ajax_TestCase {

	/**
	 * Load Elementor, and put both widgets on a page, below a container.
	 *
	 * @param array $settings Settings of the grid.
	 *
	 * @return int Post ID of the page.
	 */
	private function page_with_widgets( $settings = [] ) {
		require_once __DIR__ . '/support/fake-elementor.php';

		wedocs_get_container()->get( \WeDevs\WeDocs\REST\Manager::class )->register_hooks();
		$GLOBALS['wp_rest_server'] = null;

		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );

		\Elementor\Plugin::$instance->elements[ $page ] = [
			[
				'id'       => 'box',
				'elements' => [
					[ 'id' => 'other', 'settings' => [ 'docsPerPage' => 1 ], 'elements' => [] ],
					[ 'id' => 'grid', 'settings' => $settings ],
				],
			],
			[ 'id' => 'help', 'settings' => [ 'recipient_email' => 'team@example.org' ] ],
		];

		return $page;
	}

	/**
	 * Ask for the cards of a page of the grid.
	 *
	 * @param array $params Parameters.
	 *
	 * @return array{status:int, code:string, data:mixed, text:string}
	 */
	private function grid( $params ) {
		return $this->rest_result( $this->rest( 'GET', '/wedocs/v1/search/grid', $params ) );
	}

	/**
	 * The action and the route give the same cards, by the saved settings.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_the_grid_route_gives_the_cards_of_the_action() {
		for ( $i = 1; $i <= 12; $i++ ) {
			$this->make_doc( "ROOT_$i", 'publish', 0, [ 'menu_order' => $i ] );
		}

		$this->make_doc( 'SECTION', 'publish', $this->docs['ROOT_5'] );
		$this->make_doc( 'DRAFT_SECTION', 'draft', $this->docs['ROOT_5'] );
		$this->make_doc( 'DRAFT', 'draft' );
		$this->make_doc( 'PRIVATE', 'private' );
		$this->make_password_doc( [ 'menu_order' => 50 ] );

		$page = $this->page_with_widgets(
			[
				'docsPerPage' => 4,
				'excludeDocs' => [ (string) $this->docs['ROOT_1'] ],
				'order'       => 'asc',
				'orderBy'     => 'menu_order',
			]
		);

		foreach ( [ 'guest', 'subscriber', 'author', 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			// A widget of a theme builder template is not on the page and gets the defaults.
			foreach ( [ [ 'grid', $page, 3 ], [ 'missing', $page, 2 ], [ 'grid', 0, 2 ] ] as list( $widget, $post_id, $pages ) ) {
				for ( $number = 1; $number <= $pages; $number++ ) {
					$params = [ 'widget_id' => $widget, 'post_id' => $post_id, 'page' => $number ];
					$old    = $this->ajax( 'wedocs_load_more_docs', $params + [ 'nonce' => $this->nonce( 'wedocs_load_more' ) ] )['json'];
					$new    = $this->grid( $params );

					$this->assertSame( 200, $new['status'] );
					$this->assertSame( $old['data'], $new['data'], "$role $widget $number" );
					$this->assertSame( $pages, $new['data']['max_pages'] );

					foreach ( [ 'DRAFT', 'PRIVATE', '_BODY', 'pw123' ] as $secret ) {
						$this->assertStringNotContainsString( $secret, $new['text'] );
					}
				}

				$after = $this->grid( [ 'page' => $pages + 1 ] + $params );
				$this->assertSame( [ 400, 'rest_docs_invalid_page_number' ], [ $after['status'], $after['code'] ] );
			}
		}

		$first = $this->grid( [ 'widget_id' => 'grid', 'post_id' => $page ] )['data']['html'];
		$this->assertStringNotContainsString( 'ROOT_1 title', $first );
		$this->assertStringContainsString( 'ROOT_2 title', $first );
		$this->assertStringContainsString( 'SECTION title', $first );
	}

	/**
	 * A caller cannot shape the query, and is limited like in every search.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_the_grid_route_takes_no_settings_from_the_request() {
		for ( $i = 1; $i <= 12; $i++ ) {
			$this->make_doc( "ROOT_$i" );
		}

		$this->page_with_widgets();

		$plain  = $this->grid( [] );
		$shaped = $this->grid( [ 'docsPerPage' => 999, 'per_page' => 100, 'posts_per_page' => -1, 'post_status' => 'draft', 'excludeDocs' => [ $this->docs['ROOT_1'] ], 'settings' => [ 'docsPerPage' => 999 ] ] );

		$this->assertSame( 2, $plain['data']['max_pages'] );
		$this->assertSame( $plain['data'], $shaped['data'] );

		set_transient( 'wedocs_rl_docs_search_' . md5( '203.0.113.7' ), [ 'count' => 300, 'start' => time() ], 60 );
		$this->assertSame( 429, $this->grid( [] )['status'] );
	}

	/**
	 * A site without docs gets no cards, and no error.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_the_grid_of_a_site_without_docs_is_empty() {
		$this->page_with_widgets();

		$this->assertSame(
			[
				'html'      => '',
				'page'      => 1,
				'max_pages' => 0,
			],
			$this->grid( [] )['data']
		);
	}

	/**
	 * The help form mails the address saved in the widget, never one of the
	 * request, and files the same row as the action.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_the_help_form_mails_the_address_of_the_widget_and_files_the_form() {
		$page = $this->page_with_widgets();
		$form = [
			'widget_id'         => 'help',
			'nonce'             => $this->nonce( 'wedocs_need_help_help' ),
			'post_id'           => $page,
			'name'              => 'Reader',
			'email'             => 'reader@example.org',
			'message'           => 'Hello',
			'page_title'        => 'A page',
			'page_url'          => 'https://example.org/a-page/',
			'recipient_email'   => 'evil@example.net',
			'save_to_elementor' => 'yes',
		];

		$this->ajax( 'wedocs_need_help_submit', $form );
		$sent = $this->rest_result( $this->rest( 'POST', '/wedocs/v1/feedback/help', [ 'save_to_elementor' => true ] + $form ) );

		$this->assertSame( [ 'success' => true ], $sent['data'] );
		$this->assertSame( [ [ [ 'team@example.org', '' ] ], [ [ 'team@example.org', '' ] ] ], array_column( $this->sent_mails(), 'to' ) );

		$added = \ElementorPro\Modules\Forms\Submissions\Database\Query::$added;

		$this->assertCount( 2, $added );
		$this->assertSame( $added[0], $added[1] );
		$this->assertSame( [ 'name', 'email', 'message' ], array_column( $added[1][1], 'id' ) );

		// Not asked for, not filed.
		$this->rest( 'POST', '/wedocs/v1/feedback/help', [ 'save_to_elementor' => false ] + $form );
		$this->assertCount( 3, $this->sent_mails() );
		$this->assertCount( 2, \ElementorPro\Modules\Forms\Submissions\Database\Query::$added );
	}
}
