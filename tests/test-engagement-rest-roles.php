<?php
/**
 * Who may vote, write, search and read the numbers on wedocs/v1.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-engagement-testcase.php';

/**
 * Every route, called by every role, on a doc in every state.
 */
class WeDocs_Engagement_Rest_Roles_Test extends WeDocs_Engagement_TestCase {

	/**
	 * A doc in every state, each with votes and views.
	 */
	public function set_up() {
		parent::set_up();

		$this->make_docs_in_every_state();

		foreach ( $this->docs as $id ) {
			update_post_meta( $id, 'positive', 3 );
			update_post_meta( $id, 'wedocs_views', 5 );
		}

		$stats = wedocs_get_container()->get( \WeDevs\WeDocs\Stores\StatsStore::class );
		$stats->create_tables();

		foreach ( $this->docs as $id ) {
			$stats->add( 'view', $id );
		}
	}

	/**
	 * The status every route on a doc answers.
	 *
	 * Columns: published, draft, pending, private, password-protected, trashed,
	 * child of a private doc, vendor doc, id of another post type.
	 *
	 * @return array[]
	 */
	public function data_matrix() {
		$routes = [
			'vote'    => [ 'feedback/%d/vote', [ 'vote' => 'yes' ] ],
			'comment' => [ 'feedback/%d/comment', [ 'feedback' => 'More pictures' ] ],
			'mail'    => [
				'feedback/%d/mail',
				[
					'name'    => 'Reader',
					'email'   => 'reader@example.org',
					'subject' => 'A question',
					'message' => 'Hello',
				],
			],
		];
		$matrix = [
			// phpcs:disable WordPress.Arrays.MultipleStatementAlignment
			'guest'         => '200 403 403 401 200 403 403 200 404',
			'subscriber'    => '200 403 403 403 200 403 403 200 404',
			'author'        => '200 403 403 403 200 403 403 200 404',
			'editor'        => '200 403 403 200 200 403 200 200 404',
			'administrator' => '200 403 403 200 200 403 200 200 404',
			// phpcs:enable
		];
		$cases  = [];

		foreach ( $routes as $name => $request ) {
			foreach ( $matrix as $role => $expected ) {
				$cases[ "$name as $role" ] = [ $request, $role, $expected ];
			}
		}

		return $cases;
	}

	/**
	 * The role matrix of the routes on one doc.
	 *
	 * @dataProvider data_matrix
	 *
	 * @param array  $request  Path and parameters, with %d for the id.
	 * @param string $role     Role.
	 * @param string $expected Status for each doc.
	 */
	public function test_who_gives_feedback_on_a_doc_in_which_state( $request, $role, $expected ) {
		list( $path, $params ) = $request;

		$this->act_as( $role );

		$actual = [];

		foreach ( $this->states as $state ) {
			$id     = $this->docs[ $state ];
			$before = [ $this->feedback_meta( $id ), count( $this->mails() ) ];
			$result = $this->v1( 'POST', sprintf( $path, $id ), $params );
			$after  = [ $this->feedback_meta( $id ), count( $this->mails() ) ];

			$actual[] = $result['status'];

			$this->assertStringNotContainsString( $state . ' title', $result['text'], "$state for $role" );

			if ( 200 === $result['status'] ) {
				$this->assertNotSame( $before, $after, "$state for $role" );
			} else {
				$this->assertNotSame( '', $result['code'], "$state for $role" );
				$this->assertSame( $before, $after, "$state for $role" );
			}
		}

		$this->assertSame( $expected, implode( ' ', $actual ) );
	}

	/**
	 * The docs every list holds: + for yes, - for no, or the status of a refusal.
	 *
	 * Columns: published, draft, pending, private, password-protected, trashed,
	 * child of a private doc, vendor doc, id of another post type.
	 *
	 * @return array[]
	 */
	public function data_lists() {
		$routes = [
			'search'       => [ 'search', [ 'query' => 'title' ] ],
			'search, all'  => [ 'search', [ 'query' => '' ] ],
			'quick'        => [ 'search/quick', [ 'query' => 'title' ] ],
			'modal'        => [ 'search/modal', [] ],
			'vendor modal' => [ 'search/vendor-modal', [] ],
			'most helpful' => [ 'feedback/most-helpful', [] ],
			'analytics'    => [ 'analytics', [] ],
			'grid'         => [ 'search/grid', [] ],
		];
		$matrix = [
			// phpcs:disable WordPress.Arrays.MultipleStatementAlignment
			// WordPress looks into password-protected posts only for users.
			'search' => [
				'guest'         => '+ - - - - - - - -',
				'subscriber'    => '+ - - - + - - - -',
				'author'        => '+ - - - + - - - -',
				'editor'        => '+ - - + + - + + -',
				'administrator' => '+ - - + + - + + -',
			],
			'search, all' => [
				'guest'         => '+ - - - + - - - -',
				'subscriber'    => '+ - - - + - - - -',
				'author'        => '+ - - - + - - - -',
				'editor'        => '+ - - + + - + + -',
				'administrator' => '+ - - + + - + + -',
			],
			'quick' => [
				'guest'         => '+ - - - - - - - -',
				'subscriber'    => '+ - - - + - - - -',
				'author'        => '+ - - - + - - - -',
				'editor'        => '+ - - - + - + + -',
				'administrator' => '+ - - - + - + + -',
			],
			'modal' => [
				'guest'         => '+ - - - + - - - -',
				'subscriber'    => '+ - - - + - - - -',
				'author'        => '+ - - - + - - - -',
				'editor'        => '+ + + - + - + - -',
				'administrator' => '+ + + - + - + - -',
			],
			'vendor modal' => [
				'guest'         => '401',
				'subscriber'    => '403',
				'author'        => '403',
				'editor'        => '403',
				'administrator' => '- - - - - - - + -',
			],
			'most helpful' => [
				'guest'         => '+ - - - + - - - -',
				'subscriber'    => '+ - - - + - - - -',
				'author'        => '+ - - - + - - - -',
				'editor'        => '+ - - - + - + - -',
				'administrator' => '+ - - - + - + - -',
			],
			// Asked for its list of the most viewed docs.
			'analytics' => [
				'guest'         => '401',
				'subscriber'    => '403',
				'author'        => '403',
				'editor'        => '+ - - - + - + + -',
				'administrator' => '+ - - - + - + + -',
			],
			// No Elementor in this process. With it: test-engagement-elementor.php.
			'grid' => [
				'guest'         => '501',
				'subscriber'    => '501',
				'author'        => '501',
				'editor'        => '501',
				'administrator' => '501',
			],
			// phpcs:enable
		];
		$cases  = [];

		foreach ( $routes as $name => $request ) {
			foreach ( $matrix[ $name ] as $role => $expected ) {
				$cases[ "$name as $role" ] = [ $request, $role, $expected ];
			}
		}

		return $cases;
	}

	/**
	 * The role matrix of the lists.
	 *
	 * @dataProvider data_lists
	 *
	 * @param array  $request  Path and parameters.
	 * @param string $role     Role.
	 * @param string $expected What the list holds.
	 */
	public function test_who_finds_a_doc_in_which_state( $request, $role, $expected ) {
		$this->act_as( $role );

		$before = $this->stored();
		$result = $this->v1( 'GET', ...$request );

		$this->assertSame( $before, $this->stored(), 'A read changed something.' );

		if ( 200 !== $result['status'] ) {
			$this->assertSame( $expected, (string) $result['status'] );
			$this->assertStringNotContainsString( ' title', $result['text'] );

			return;
		}

		$data = $result['data'];

		if ( isset( $data['all_docs'] ) ) {
			$ids = array_column( $data['all_docs'], 'ID' );
		} elseif ( isset( $data['popular'] ) ) {
			$ids = array_column( $data['popular'], 'id' );
		} else {
			$ids = is_array( $data[0] ?? 0 ) ? array_column( $data, 'id' ) : $data;
		}

		$actual = [];

		foreach ( $this->states as $state ) {
			$listed   = in_array( $this->docs[ $state ], $ids, true );
			$actual[] = $listed ? '+' : '-';

			if ( ! $listed && ! isset( $data['popular'] ) ) {
				$this->assertStringNotContainsString( $state . ' title', $result['text'], $state );
			}
		}

		$this->assertSame( $expected, implode( ' ', $actual ) );
	}

	/**
	 * Searching inside a doc gives away no more than searching everywhere.
	 */
	public function test_a_search_inside_a_doc_keeps_to_what_the_caller_may_read() {
		foreach ( [ 'PUBLISHED', 'DRAFT', 'PRIVATE', 'HIDING', 'VENDOR' ] as $state ) {
			$this->make_doc( 'BELOW_' . $state, 'publish', $this->docs[ $state ] );
		}

		// As a section made in the editor gets it from its doc.
		update_post_meta( $this->docs['BELOW_VENDOR'], '_is_vendor_doc', '1' );

		$editor = [
			'PUBLISHED' => [ 'PUBLISHED', 'BELOW_PUBLISHED' ],
			'DRAFT'     => [ 'BELOW_DRAFT' ],
			'PRIVATE'   => [ 'PRIVATE', 'BELOW_PRIVATE' ],
			'PASSWORD'  => [ 'PASSWORD' ],
			'TRASHED'   => [],
			'HIDING'    => [ 'HIDING', 'CHILD', 'BELOW_HIDING' ],
			'CHILD'     => [ 'CHILD' ],
			'VENDOR'    => [ 'VENDOR', 'BELOW_VENDOR' ],
			'OTHER'     => [],
		];
		$reader = array_merge(
			array_fill_keys( array_keys( $editor ), [] ),
			[
				'PUBLISHED' => $editor['PUBLISHED'],
				'PASSWORD'  => $editor['PASSWORD'],
			]
		);

		foreach ( [ 'guest' => $reader, 'subscriber' => $reader, 'author' => $reader, 'editor' => $editor, 'administrator' => $editor ] as $role => $expected ) {
			$this->act_as( $role );

			foreach ( $expected as $state => $names ) {
				$found = $this->rest( 'GET', '/wedocs/v1/search', [ 'query' => '', 'in' => $this->docs[ $state ] ] );

				$this->assertSame( $this->ids_of( ...$names ), $this->rest_ids( $found ), "$role in $state" );
			}
		}
	}

	/**
	 * A user who edits docs, but not those of others, finds no draft of theirs.
	 */
	public function test_the_search_modal_leaves_out_a_draft_the_caller_cannot_read() {
		$this->act_with_caps( [ 'edit_docs' ] );

		$own = $this->make_doc( 'OWN', 'draft', 0, [ 'post_author' => get_current_user_id() ] );
		$ids = array_column( $this->v1( 'GET', 'search/modal' )['data']['all_docs'], 'ID' );

		$this->assertContains( $own, $ids );
		$this->assertContains( $this->docs['PUBLISHED'], $ids );
		$this->assertNotContains( $this->docs['DRAFT'], $ids );
		$this->assertNotContains( $this->docs['PENDING'], $ids );
	}

	/**
	 * Unpublished docs are for whoever edits docs, not for a reader who was let
	 * into one of them.
	 */
	public function test_the_search_modal_lists_unpublished_docs_for_editors_only() {
		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap ) {
				return 'read_post' === $cap ? [ 'read' ] : $caps;
			},
			10,
			2
		);
		$this->act_as( 'subscriber' );

		$this->assertTrue( current_user_can( 'read_post', $this->docs['DRAFT'] ) );
		$this->assertNotContains( $this->docs['DRAFT'], array_column( $this->v1( 'GET', 'search/modal' )['data']['all_docs'], 'ID' ) );
	}

	/**
	 * A Dokan vendor gets the published vendor docs, without what is below an unpublished one.
	 */
	public function test_a_vendor_lists_the_vendor_docs() {
		$draft = $this->make_doc( 'VENDOR_DRAFT', 'draft' );
		$child = $this->make_doc( 'VENDOR_CHILD', 'publish', $draft );
		update_post_meta( $draft, '_is_vendor_doc', '1' );
		update_post_meta( $child, '_is_vendor_doc', '1' );

		$this->act_with_caps( [ 'dokandar' ] );

		$this->assertSame( [ $this->docs['VENDOR'] ], array_column( $this->v1( 'GET', 'search/vendor-modal' )['data']['all_docs'], 'ID' ) );
	}

	/**
	 * What is below an unpublished vendor doc is as closed as below any other.
	 *
	 * WordPress's own route wp/v2/docs/{id} serves it: DocVisibility looks for
	 * unpublished docs with a query that leaves vendor docs out for this caller.
	 */
	public function test_a_doc_below_an_unpublished_vendor_doc_takes_no_feedback() {
		$root  = $this->make_doc( 'VENDOR_PRIVATE', 'private' );
		$child = $this->make_doc( 'VENDOR_CHILD', 'publish', $root );
		update_post_meta( $root, '_is_vendor_doc', '1' );
		update_post_meta( $child, '_is_vendor_doc', '1' );

		foreach ( [ 'guest', 'subscriber', 'author' ] as $role ) {
			$this->act_as( $role );
			$this->assertSame( 403, $this->v1( 'POST', "feedback/$child/vote", [ 'vote' => 'yes' ] )['status'], $role );
		}
	}

	/**
	 * Each route names its permission callback, and none is left out above.
	 */
	public function test_every_route_has_a_named_permission_callback() {
		$found = [];

		foreach ( rest_get_server()->get_routes( 'wedocs/v1' ) as $route => $handlers ) {
			if ( ! preg_match( '#^/wedocs/v1/(feedback|search|analytics)#', $route ) ) {
				continue;
			}

			foreach ( $handlers as $handler ) {
				$this->assertIsArray( $handler['permission_callback'], $route );
				$found[] = implode( '|', array_keys( $handler['methods'] ) ) . ' ' . substr( $route, 11 ) . ' ' . $handler['permission_callback'][1];
			}
		}

		$this->assertSame(
			[
				'GET feedback/most-helpful get_most_helpful_permissions_check',
				'POST feedback/(?P<id>-?\d+)/vote doc_permissions_check',
				'POST feedback/(?P<id>-?\d+)/comment doc_permissions_check',
				'POST feedback/(?P<id>-?\d+)/mail doc_permissions_check',
				'POST feedback/help send_help_permissions_check',
				'GET search get_items_permissions_check',
				'GET search/quick get_items_permissions_check',
				'POST search/count get_items_permissions_check',
				'GET search/modal get_items_permissions_check',
				'GET search/vendor-modal get_vendor_modal_docs_permissions_check',
				'GET search/grid get_items_permissions_check',
				'GET analytics get_items_permissions_check',
			],
			$found
		);
	}

	/**
	 * WordPress asks for the permission twice, the second time for the Allow
	 * header, so asking must change nothing.
	 */
	public function test_asking_for_permission_changes_nothing() {
		$request = new WP_REST_Request( 'POST', '/wedocs/v1/feedback/' . $this->docs['PUBLISHED'] . '/vote' );
		$request->set_body_params( [ 'vote' => 'yes' ] );

		$response = rest_get_server()->dispatch( $request );
		$votes    = $this->feedback_meta( $this->docs['PUBLISHED'] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [ 'Allow' => 'POST' ], rest_send_allow_header( $response, rest_get_server(), $request )->get_headers() );
		$this->assertSame( $votes, $this->feedback_meta( $this->docs['PUBLISHED'] ) );
	}

	/**
	 * Frontend takes vendor docs out of the queries of a visitor. The search
	 * for unpublished docs must not lose a private vendor doc that way, or what
	 * is published below it shows.
	 */
	public function test_what_is_below_a_private_vendor_doc_stays_hidden() {
		$root    = $this->make_doc( 'PV', 'private' );
		$section = $this->make_doc( 'PV_S', 'publish', $root, [ 'post_title' => 'Zebrafish pricing' ] );

		update_post_meta( $root, '_is_vendor_doc', '1' );
		delete_post_meta( $section, '_is_vendor_doc' );
		update_post_meta( $section, 'positive', 5 );

		$requests = [
			[ 'search', [ 'query' => 'Zebrafish' ] ],
			[ 'search', [ 'query' => 'Zebrafish', 'in' => $root ] ],
			[ 'search/quick', [ 'query' => 'Zebrafish' ] ],
			[ 'search/modal', [] ],
			[ 'feedback/most-helpful', [] ],
		];

		foreach ( [ 'guest' => false, 'editor' => true ] as $role => $seen ) {
			$this->act_as( $role );

			foreach ( $requests as list( $route, $params ) ) {
				if ( $seen && 'search' !== $route ) {
					continue;
				}

				$this->assertSame( $seen, false !== strpos( $this->v1( 'GET', $route, $params )['text'], (string) $section ), "$role $route" );
			}
		}
	}
}
