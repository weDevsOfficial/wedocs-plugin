<?php
/**
 * The ajax actions that read an Elementor widget: the cards of a Docs Grid and
 * the "Need More Help" form.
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
	 * @return array JSON of the answer.
	 */
	private function grid( $params ) {
		return $this->ajax( 'wedocs_load_more_docs', $params + [ 'nonce' => $this->nonce( 'wedocs_load_more' ) ] )['json'];
	}

	/**
	 * The cards follow the saved settings of the widget.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_the_grid_gives_its_cards_by_the_saved_settings() {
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
					$answer = $this->grid( $params );

					$this->assertTrue( $answer['success'], "$role $widget $number" );
					$this->assertSame( [ 'html', 'page', 'max_pages' ], array_keys( $answer['data'] ) );
					$this->assertSame( [ $number, $pages ], [ $answer['data']['page'], $answer['data']['max_pages'] ] );

					foreach ( [ 'DRAFT', 'PRIVATE', '_BODY', 'pw123' ] as $secret ) {
						$this->assertStringNotContainsString( $secret, $answer['data']['html'] );
					}
				}

				$after = $this->grid( [ 'page' => $pages + 1 ] + $params );
				$this->assertFalse( $after['success'] );
				$this->assertSame( [ 'message' ], array_keys( $after['data'] ) );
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
	public function test_the_grid_takes_no_settings_from_the_request() {
		for ( $i = 1; $i <= 12; $i++ ) {
			$this->make_doc( "ROOT_$i" );
		}

		$this->page_with_widgets();

		$plain  = $this->grid( [] );
		$shaped = $this->grid( [ 'docsPerPage' => 999, 'per_page' => 100, 'posts_per_page' => -1, 'post_status' => 'draft', 'excludeDocs' => [ $this->docs['ROOT_1'] ], 'settings' => [ 'docsPerPage' => 999 ] ] );

		$this->assertSame( 2, $plain['data']['max_pages'] );
		$this->assertSame( $plain['data'], $shaped['data'] );

		set_transient( 'wedocs_rl_docs_search_' . md5( '203.0.113.7' ), [ 'count' => 300, 'start' => time() ], 60 );
		$this->assertStringContainsString( 'Too many requests', $this->grid( [] )['data']['message'] );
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
				'success' => false,
				'data'    => [ 'message' => 'No more docs found.' ],
			],
			$this->grid( [] )
		);
	}

	/**
	 * The help form mails the address saved in the widget, never one of the
	 * request, and files what was sent when the widget asks for it.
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

		$this->assertSame( [ 'success' => true ], $this->ajax( 'wedocs_need_help_submit', $form )['json'] );
		$this->assertSame( [ [ [ 'team@example.org', '' ] ] ], array_column( $this->sent_mails(), 'to' ) );

		$added = \ElementorPro\Modules\Forms\Submissions\Database\Query::$added;

		$this->assertCount( 1, $added );
		$this->assertSame( [ 'name', 'email', 'message' ], array_column( $added[0][1], 'id' ) );

		// Not asked for, not filed.
		$this->ajax( 'wedocs_need_help_submit', [ 'save_to_elementor' => '' ] + $form );
		$this->assertCount( 2, $this->sent_mails() );
		$this->assertCount( 1, \ElementorPro\Modules\Forms\Submissions\Database\Query::$added );
	}
}
