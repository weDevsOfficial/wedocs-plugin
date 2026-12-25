<?php
/**
 * Security regression tests: what the REST API lets a caller change.
 *
 * Numbers in the test docblocks are the invariants of
 * docs/openspec/architecture-revamp/inventory/free-security.md.
 *
 * @package WeDocs
 */

/**
 * REST write routes check who the caller is and which object is touched.
 */
class WeDocs_Security_Rest_Write_Test extends WeDocs_Security_TestCase {

	/**
	 * Roles that hold no docs capability.
	 *
	 * @var string[]
	 */
	private $low_roles = [ 'subscriber', 'contributor', 'author' ];

	/**
	 * Outbound HTTP requests the code under test tried to make.
	 *
	 * @var string[]
	 */
	private $http_calls = [];

	/**
	 * A published doc, and no outbound HTTP.
	 */
	public function set_up() {
		parent::set_up();

		$this->http_calls = [];
		add_filter( 'pre_http_request', [ $this, 'refuse_http' ], 10, 3 );

		$this->make_doc( 'PUB', 'publish', 0, [ 'post_title' => 'Public doc' ] );
	}

	/**
	 * Roles are kept in memory as well as in the database.
	 */
	public function tear_down() {
		parent::tear_down();

		wp_roles()->for_site();
	}

	/**
	 * Record an outbound HTTP request and answer it with an error.
	 *
	 * @param mixed  $response Response so far.
	 * @param array  $args     Request arguments.
	 * @param string $url      URL.
	 *
	 * @return WP_Error
	 */
	public function refuse_http( $response, $args, $url ) {
		$this->http_calls[] = $url;

		return new WP_Error( 'http_blocked', 'No outbound HTTP in tests.' );
	}

	/**
	 * Invariant 16.
	 */
	public function test_callers_who_cannot_edit_the_doc_cannot_save_or_delete_its_summary() {
		update_post_meta( $this->docs['PUB'], '_wedocs_ai_summary', 'ORIGINAL' );

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$route = '/wp/v2/docs/' . $this->docs['PUB'] . '/ai-summary';

			$this->assertRestRefused( $this->rest( 'POST', $route, [ 'summary' => 'x' ] ), 'wedocs_permission_failure' );
			$this->assertRestRefused( $this->rest( 'DELETE', $route ), 'wedocs_permission_failure' );
			$this->assertSame( 'ORIGINAL', get_post_meta( $this->docs['PUB'], '_wedocs_ai_summary', true ), $role );
		}
	}

	/**
	 * Invariant 16.
	 */
	public function test_saved_summary_is_stripped_of_script() {
		$this->act_as( 'editor' );

		$response = $this->rest(
			'POST',
			'/wp/v2/docs/' . $this->docs['PUB'] . '/ai-summary',
			[ 'summary' => '<p>ok</p><script>alert(1)</script><img src=x onerror=alert(2)>' ]
		);

		$stored = get_post_meta( $this->docs['PUB'], '_wedocs_ai_summary', true );

		$this->assertSame( 200, $response->get_status() );
		$this->assertStringContainsString( '<p>ok</p>', $stored );
		$this->assertStringNotContainsString( '<script', $stored );
		$this->assertStringNotContainsString( 'onerror', $stored );
	}

	/**
	 * Invariant 16.
	 */
	public function test_summary_cannot_be_saved_on_a_post_that_is_not_a_doc() {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );

		foreach ( [ 'guest', 'subscriber', 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$this->assertSame( 404, $this->rest( 'POST', "/wp/v2/docs/{$page}/ai-summary", [ 'summary' => 'x' ] )->get_status(), $role );
			$this->assertSame( 404, $this->rest( 'DELETE', "/wp/v2/docs/{$page}/ai-summary" )->get_status(), $role );
			$this->assertSame( '', get_post_meta( $page, '_wedocs_ai_summary', true ), $role );
		}
	}

	/**
	 * Invariant 23.
	 */
	public function test_callers_without_edit_docs_cannot_set_the_vendor_flag() {
		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$response = $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['PUB'], [ 'meta' => [ '_is_vendor_doc' => '1' ] ] );

			$this->assertSame( 'guest' === $role ? 401 : 403, $response->get_status(), $role );
			$this->assertNotSame( '1', get_post_meta( $this->docs['PUB'], '_is_vendor_doc', true ), $role );
		}
	}

	/**
	 * Invariant 23. Editing the doc is not enough: the flag asks for edit_docs
	 * by itself. A role can hold the capabilities to edit published docs of
	 * others without edit_docs.
	 */
	public function test_user_who_may_edit_the_doc_but_holds_no_edit_docs_cannot_change_the_vendor_flag() {
		$this->make_vendor_doc();

		$this->act_as( 'subscriber' );

		wp_get_current_user()->add_cap( 'edit_others_docs' );
		wp_get_current_user()->add_cap( 'edit_published_docs' );

		$this->assertTrue( current_user_can( 'edit_post', $this->docs['PUB'] ) );
		$this->assertFalse( current_user_can( 'edit_docs' ) );

		$set   = $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['PUB'], [ 'meta' => [ '_is_vendor_doc' => '1' ] ] );
		$clear = $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['V'], [ 'meta' => [ '_is_vendor_doc' => '0' ] ] );

		$this->assertSame( 403, $set->get_status() );
		$this->assertSame( 403, $clear->get_status() );
		$this->assertNotSame( '1', get_post_meta( $this->docs['PUB'], '_is_vendor_doc', true ) );
		$this->assertSame( '1', get_post_meta( $this->docs['V'], '_is_vendor_doc', true ) );

		// The same user does change what edit_post covers.
		$this->assertSame( 200, $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['PUB'], [ 'title' => 'Renamed' ] )->get_status() );
	}

	/**
	 * Invariant 23.
	 */
	public function test_callers_without_edit_docs_cannot_clear_the_vendor_flag() {
		$this->make_vendor_doc();

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$response = $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['V'], [ 'meta' => [ '_is_vendor_doc' => '0' ] ] );

			$this->assertSame( 'guest' === $role ? 401 : 403, $response->get_status(), $role );
			$this->assertSame( '1', get_post_meta( $this->docs['V'], '_is_vendor_doc', true ), $role );
		}
	}

	/**
	 * Invariant 23.
	 */
	public function test_vendor_flag_set_on_a_root_doc_reaches_its_sections_and_articles() {
		$this->make_doc( 'C1', 'publish', $this->docs['PUB'] );
		$this->make_doc( 'C2', 'publish', $this->docs['C1'] );
		$this->act_as( 'editor' );

		$response = $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['PUB'], [ 'meta' => [ '_is_vendor_doc' => '1' ] ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], '_is_vendor_doc', true ) );

		$this->assertOrReportDifference(
			'POST /wp/v2/docs/<root> {meta:{_is_vendor_doc:"1"}} as editor, on a root doc that never had the flag. Expected: its section and article get "1". Actual: they keep "0", so they stay public.',
			function () {
				$this->assertSame( '1', get_post_meta( $this->docs['C1'], '_is_vendor_doc', true ) );
				$this->assertSame( '1', get_post_meta( $this->docs['C2'], '_is_vendor_doc', true ) );
			}
		);
	}

	/**
	 * Invariant 23. The flag was stored on the root doc before.
	 */
	public function test_vendor_flag_changed_on_a_root_doc_reaches_its_sections_and_articles() {
		$this->make_doc( 'C1', 'publish', $this->docs['PUB'] );
		$this->make_doc( 'C2', 'publish', $this->docs['C1'] );
		update_post_meta( $this->docs['PUB'], '_is_vendor_doc', '0' );
		$this->act_as( 'editor' );

		$this->rest( 'POST', '/wp/v2/docs/' . $this->docs['PUB'], [ 'meta' => [ '_is_vendor_doc' => '1' ] ] );

		$this->assertSame( '1', get_post_meta( $this->docs['C1'], '_is_vendor_doc', true ) );
		$this->assertSame( '1', get_post_meta( $this->docs['C2'], '_is_vendor_doc', true ) );

		$this->rest( 'POST', '/wp/v2/docs/' . $this->docs['PUB'], [ 'meta' => [ '_is_vendor_doc' => '0' ] ] );

		$this->assertSame( '0', get_post_meta( $this->docs['C1'], '_is_vendor_doc', true ) );
		$this->assertSame( '0', get_post_meta( $this->docs['C2'], '_is_vendor_doc', true ) );
	}

	/**
	 * Invariant 23.
	 */
	public function test_doc_created_under_a_vendor_doc_gets_the_vendor_flag() {
		$this->make_vendor_doc();
		$this->act_as( 'editor' );

		$response = $this->rest(
			'POST',
			'/wp/v2/docs',
			[
				'title'  => 'New section',
				'status' => 'publish',
				'parent' => $this->docs['V'],
			]
		);

		$this->assertSame( 201, $response->get_status() );
		$this->assertSame( '1', get_post_meta( $response->get_data()['id'], '_is_vendor_doc', true ) );
	}

	/**
	 * Invariant 23.
	 */
	public function test_doc_moved_out_of_a_vendor_doc_loses_the_vendor_flag() {
		$this->make_vendor_doc();
		$this->make_doc( 'V_child', 'publish', $this->docs['V'] );
		update_post_meta( $this->docs['V_child'], '_is_vendor_doc', '1' );
		$this->act_as( 'editor' );

		$response = $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['V_child'], [ 'parent' => $this->docs['PUB'] ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( '0', get_post_meta( $this->docs['V_child'], '_is_vendor_doc', true ) );
	}

	/**
	 * Invariant 24.
	 */
	public function test_callers_who_cannot_edit_the_doc_cannot_delete_it() {
		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			foreach ( [ [], [ 'force' => true ] ] as $params ) {
				$this->assertRestRefused( $this->rest( 'DELETE', '/wp/v2/docs/' . $this->docs['PUB'], $params ), 'wedocs_permission_failure' );
				$this->assertSame( 'publish', get_post_status( $this->docs['PUB'] ), $role );
			}
		}
	}

	/**
	 * Invariant 24.
	 */
	public function test_docs_delete_route_does_not_delete_other_post_types() {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );
		$post = self::factory()->post->create();

		foreach ( [ 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			foreach ( [ $page, $post ] as $id ) {
				foreach ( [ [], [ 'force' => true ] ] as $params ) {
					$result = $this->rest_result( $this->rest( 'DELETE', "/wp/v2/docs/{$id}", $params ) );

					$this->assertSame( 404, $result['status'], $role );
					$this->assertSame( 'rest_doc_invalid_id', $result['code'], $role );
					$this->assertSame( 'publish', get_post_status( $id ), $role );
				}
			}
		}
	}

	/**
	 * Invariant 24. A docs capability is not enough: the caller must be
	 * allowed to edit this doc.
	 */
	public function test_doc_the_caller_cannot_edit_is_not_deleted_by_a_caller_with_edit_docs() {
		$locked = $this->docs['PUB'];

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) use ( $locked ) {
				return 'edit_post' === $cap && isset( $args[0] ) && (int) $args[0] === $locked ? [ 'do_not_allow' ] : $caps;
			},
			10,
			4
		);

		$this->act_as( 'editor' );

		$this->assertTrue( current_user_can( 'edit_docs' ) );

		foreach ( [ [], [ 'force' => true ] ] as $params ) {
			$result = $this->rest_result( $this->rest( 'DELETE', '/wp/v2/docs/' . $this->docs['PUB'], $params ) );

			$this->assertSame( 403, $result['status'] );
			$this->assertSame( 'wedocs_permission_failure', $result['code'] );
			$this->assertSame( 'publish', get_post_status( $this->docs['PUB'] ) );
		}
	}

	/**
	 * Invariant 24.
	 */
	public function test_doc_with_an_article_the_caller_cannot_edit_is_not_deleted() {
		$this->make_doc( 'S', 'publish', $this->docs['PUB'] );
		$this->make_doc( 'A', 'publish', $this->docs['S'] );

		$locked = $this->docs['A'];

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) use ( $locked ) {
				return 'edit_post' === $cap && isset( $args[0] ) && (int) $args[0] === $locked ? [ 'do_not_allow' ] : $caps;
			},
			10,
			4
		);

		$this->act_as( 'editor' );

		foreach ( [ [], [ 'force' => true ] ] as $params ) {
			$result = $this->rest_result( $this->rest( 'DELETE', '/wp/v2/docs/' . $this->docs['PUB'], $params ) );

			$this->assertSame( 403, $result['status'] );
			$this->assertSame( 'wedocs_permission_failure', $result['code'] );
			$this->assertSame( 'This documentation contains articles you cannot delete.', $result['data']['message'] );

			foreach ( [ 'PUB', 'S', 'A' ] as $name ) {
				$this->assertSame( 'publish', get_post_status( $this->docs[ $name ] ), $name );
			}
		}
	}

	/**
	 * A doc tree with an attachment and a page parented to the root doc.
	 *
	 * @return array{attachment:int, page:int}
	 */
	private function make_tree_with_foreign_children() {
		$this->make_doc( 'S', 'publish', $this->docs['PUB'] );
		$this->make_doc( 'A', 'private', $this->docs['S'] );

		return [
			'attachment' => self::factory()->attachment->create(
				[
					'post_parent' => $this->docs['PUB'],
					'file'        => 'picture.jpg',
				]
			),
			'page'       => self::factory()->post->create(
				[
					'post_type'   => 'page',
					'post_parent' => $this->docs['PUB'],
				]
			),
		];
	}

	/**
	 * Invariant 25.
	 */
	public function test_deleting_a_doc_trashes_its_docs_only() {
		$other  = $this->make_tree_with_foreign_children();
		$status = get_post_status( $other['attachment'] );
		$this->act_as( 'editor' );

		$response = $this->rest( 'DELETE', '/wp/v2/docs/' . $this->docs['PUB'] );

		$this->assertSame( 200, $response->get_status() );

		foreach ( [ 'PUB', 'S', 'A' ] as $name ) {
			$this->assertSame( 'trash', get_post_status( $this->docs[ $name ] ), $name );
		}

		$this->assertSame( $this->docs['PUB'], (int) get_post_meta( $this->docs['S'], '_wedocs_trashed_with', true ) );
		$this->assertSame( $this->docs['PUB'], (int) get_post_meta( $this->docs['A'], '_wedocs_trashed_with', true ) );
		$this->assertSame( $status, get_post_status( $other['attachment'] ) );
		$this->assertSame( $this->docs['PUB'], get_post( $other['attachment'] )->post_parent );
		$this->assertSame( 'publish', get_post_status( $other['page'] ) );
	}

	/**
	 * Invariant 25.
	 */
	public function test_restoring_a_doc_brings_its_docs_back_with_their_statuses() {
		$this->make_tree_with_foreign_children();
		$this->act_as( 'editor' );

		$this->rest( 'DELETE', '/wp/v2/docs/' . $this->docs['PUB'] );
		wp_untrash_post( $this->docs['PUB'] );

		$this->assertSame( 'publish', get_post_status( $this->docs['PUB'] ) );
		$this->assertSame( 'publish', get_post_status( $this->docs['S'] ) );
		$this->assertSame( 'private', get_post_status( $this->docs['A'] ) );
	}

	/**
	 * Invariant 25.
	 */
	public function test_force_delete_removes_the_doc_tree_and_nothing_else() {
		$other = $this->make_tree_with_foreign_children();
		$this->act_as( 'editor' );

		$response = $this->rest( 'DELETE', '/wp/v2/docs/' . $this->docs['PUB'], [ 'force' => true ] );

		$this->assertSame( 200, $response->get_status() );

		foreach ( [ 'PUB', 'S', 'A' ] as $name ) {
			$this->assertNull( get_post( $this->docs[ $name ] ), $name );
		}

		$this->assertInstanceOf( 'WP_Post', get_post( $other['attachment'] ) );
		$this->assertSame( 'publish', get_post_status( $other['page'] ) );
	}

	/**
	 * Invariant 26.
	 */
	public function test_callers_without_edit_docs_cannot_use_the_sorting_routes() {
		$requests = [
			[ 'GET', '/wp/v2/docs/sorting_status', [] ],
			[ 'GET', '/wp/v2/docs/need_sorting_status', [] ],
			[ 'POST', '/wp/v2/docs/need_sorting_status', [ 'need_sortable_status' => true ] ],
			[
				'POST',
				'/wp/v2/docs/sorting_status',
				[
					'sortable_status' => true,
					'documentations'  => [ [ 'id' => 0 ], [ 'id' => $this->docs['PUB'] ] ],
				],
			],
		];

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			foreach ( $requests as $request ) {
				$this->assertRestRefused( $this->rest( $request[0], $request[1], $request[2] ), 'wedocs_permission_failure' );
			}

			$this->assertSame( 0, get_post( $this->docs['PUB'] )->menu_order, $role );
		}
	}

	/**
	 * Invariant 26.
	 */
	public function test_sorting_reorders_docs_and_leaves_other_post_types_alone() {
		$page = self::factory()->post->create(
			[
				'post_type'  => 'page',
				'menu_order' => 7,
			]
		);

		$this->act_as( 'editor' );

		$response = $this->rest(
			'POST',
			'/wp/v2/docs/sorting_status',
			[
				'sortable_status' => true,
				'documentations'  => [ [ 'id' => $page ], [ 'id' => $this->docs['PUB'] ] ],
			]
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'page', get_post_type( $page ) );
		$this->assertSame( 7, get_post( $page )->menu_order );
		$this->assertSame( 1, get_post( $this->docs['PUB'] )->menu_order );
	}

	/**
	 * Invariant 26.
	 */
	public function test_sorting_skips_a_doc_the_caller_cannot_edit() {
		$this->make_doc( 'OTHER', 'publish' );

		$locked = $this->docs['OTHER'];

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) use ( $locked ) {
				return 'edit_post' === $cap && isset( $args[0] ) && (int) $args[0] === $locked ? [ 'do_not_allow' ] : $caps;
			},
			10,
			4
		);

		$this->act_as( 'editor' );

		$this->rest(
			'POST',
			'/wp/v2/docs/sorting_status',
			[
				'sortable_status' => true,
				'documentations'  => [ [ 'id' => 0 ], [ 'id' => 0 ], [ 'id' => $locked ], [ 'id' => $this->docs['PUB'] ] ],
			]
		);

		$this->assertSame( 0, get_post( $locked )->menu_order );
		$this->assertSame( 3, get_post( $this->docs['PUB'] )->menu_order );
	}

	/**
	 * Invariant 27.
	 */
	public function test_callers_without_edit_docs_cannot_change_doc_statuses() {
		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$response = $this->rest(
				'POST',
				'/wp/v2/docs/update_docs_status',
				[
					'status' => 'private',
					'docIds' => [ $this->docs['PUB'] ],
				]
			);

			$this->assertRestRefused( $response, 'wedocs_permission_failure' );
			$this->assertSame( 'publish', get_post_status( $this->docs['PUB'] ), $role );
		}
	}

	/**
	 * Invariant 27.
	 */
	public function test_doc_status_route_accepts_publish_and_private_only() {
		$this->act_as( 'editor' );

		foreach ( [ 'trash', 'draft', 'pending', 'future', 'inherit', 'auto-draft' ] as $status ) {
			$result = $this->rest_result(
				$this->rest(
					'POST',
					'/wp/v2/docs/update_docs_status',
					[
						'status' => $status,
						'docIds' => [ $this->docs['PUB'] ],
					]
				)
			);

			$this->assertSame( 400, $result['status'], $status );
			$this->assertSame( 'wedocs_invalid_status', $result['code'], $status );
			$this->assertSame( 'publish', get_post_status( $this->docs['PUB'] ), $status );
		}
	}

	/**
	 * Invariant 27.
	 */
	public function test_doc_status_route_leaves_other_post_types_alone() {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );
		$this->act_as( 'editor' );

		$this->rest(
			'POST',
			'/wp/v2/docs/update_docs_status',
			[
				'status'   => 'private',
				'parentId' => $page,
				'docIds'   => [ $page ],
			]
		);

		$this->assertSame( 'publish', get_post_status( $page ) );
	}

	/**
	 * Invariant 27.
	 */
	public function test_doc_status_route_does_not_publish_drafts_or_pending_docs() {
		$this->make_doc( 'DRAFT', 'draft' );
		$this->make_doc( 'PENDING', 'pending' );
		$this->act_as( 'editor' );

		foreach ( [ 'private', 'publish' ] as $status ) {
			$this->rest(
				'POST',
				'/wp/v2/docs/update_docs_status',
				[
					'status' => $status,
					'docIds' => [ $this->docs['DRAFT'], $this->docs['PENDING'] ],
				]
			);

			$this->assertSame( 'draft', get_post_status( $this->docs['DRAFT'] ), $status );
			$this->assertSame( 'pending', get_post_status( $this->docs['PENDING'] ), $status );
		}
	}

	/**
	 * Invariant 27.
	 */
	public function test_making_a_doc_private_makes_everything_under_it_private() {
		$this->make_doc( 'S', 'publish', $this->docs['PUB'] );
		$this->make_doc( 'A', 'publish', $this->docs['S'] );
		$this->act_as( 'editor' );

		$response = $this->rest(
			'POST',
			'/wp/v2/docs/update_docs_status',
			[
				'status'   => 'private',
				'parentId' => $this->docs['PUB'],
				'docIds'   => [ $this->docs['PUB'] ],
			]
		);

		$this->assertSame( 200, $response->get_status() );

		foreach ( [ 'PUB', 'S', 'A' ] as $name ) {
			$this->assertSame( 'private', get_post_status( $this->docs[ $name ] ), $name );
		}
	}

	/**
	 * Invariant 27.
	 */
	public function test_doc_status_route_skips_a_doc_the_caller_cannot_edit() {
		$locked = $this->docs['PUB'];

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) use ( $locked ) {
				return 'edit_post' === $cap && isset( $args[0] ) && (int) $args[0] === $locked ? [ 'do_not_allow' ] : $caps;
			},
			10,
			4
		);

		$this->act_as( 'editor' );

		$this->rest(
			'POST',
			'/wp/v2/docs/update_docs_status',
			[
				'status' => 'private',
				'docIds' => [ $locked ],
			]
		);

		$this->assertSame( 'publish', get_post_status( $locked ) );
	}

	/**
	 * Invariant 27.
	 */
	public function test_user_without_the_publish_capability_cannot_change_doc_statuses() {
		$this->make_doc( 'PRIVATE', 'private' );

		$user = self::factory()->user->create_and_get( [ 'role' => 'editor' ] );
		$user->add_cap( 'publish_docs', false );
		wp_set_current_user( $user->ID );

		$this->assertTrue( current_user_can( 'edit_docs' ) );

		$response = $this->rest(
			'POST',
			'/wp/v2/docs/update_docs_status',
			[
				'status' => 'publish',
				'docIds' => [ $this->docs['PRIVATE'] ],
			]
		);

		$this->assertFalse( $response->get_data() );
		$this->assertSame( 'private', get_post_status( $this->docs['PRIVATE'] ) );
	}

	/**
	 * Send a helpfulness vote.
	 *
	 * @param int    $id   Post id.
	 * @param string $type Vote type.
	 *
	 * @return array Result of rest_result().
	 */
	private function vote( $id, $type = 'positive' ) {
		return $this->rest_result( $this->rest( 'POST', "/wp/v2/docs/{$id}/helpfullness", [ 'type' => $type ] ) );
	}

	/**
	 * Invariant 34.
	 */
	public function test_nobody_votes_on_a_doc_that_is_not_published_or_private() {
		$this->make_visibility_tree();
		$this->make_doc( 'DRAFT', 'draft' );
		$this->make_doc( 'PENDING', 'pending' );
		$this->make_doc( 'TRASHED', 'publish' );
		wp_trash_post( $this->docs['TRASHED'] );

		$this->docs['PAGE'] = self::factory()->post->create( [ 'post_type' => 'page' ] );

		foreach ( [ 'guest', 'subscriber' ] as $role ) {
			$this->act_as( $role );

			foreach ( [ 'DRAFT', 'PENDING', 'TRASHED', 'PAGE', 'S_hidden', 'A_hidden', 'S_hidden_draft' ] as $name ) {
				$result = $this->vote( $this->docs[ $name ] );

				$this->assertSame( 403, $result['status'], "$role $name" );
				$this->assertSame( 'rest_doc_invalid_status', $result['code'], "$role $name" );
				$this->assertSame( '', get_post_meta( $this->docs[ $name ], 'positive', true ), "$role $name" );
			}
		}
	}

	/**
	 * Invariant 34.
	 */
	public function test_visitor_cannot_vote_on_a_private_doc() {
		$this->make_doc( 'PRIVATE', 'private' );

		$result = $this->vote( $this->docs['PRIVATE'] );

		$this->assertSame( 401, $result['status'] );
		$this->assertSame( '', get_post_meta( $this->docs['PRIVATE'], 'positive', true ) );
	}

	/**
	 * Invariant 34.
	 */
	public function test_visitor_votes_once_per_doc() {
		$first = $this->vote( $this->docs['PUB'] );

		$this->assertSame( 200, $first['status'] );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], 'positive', true ) );

		// The browser sends back the cookie the first vote set.
		$_COOKIE['wedocs_response'] = (string) $this->docs['PUB'];

		$second = $this->vote( $this->docs['PUB'] );

		$this->assertSame( 409, $second['status'] );
		$this->assertSame( 'rest_doc_invalid_helpful_update', $second['code'] );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], 'positive', true ) );
	}

	/**
	 * Invariant 34.
	 */
	public function test_logged_in_user_votes_once_per_doc() {
		$this->act_as( 'subscriber' );

		$this->assertSame( 200, $this->vote( $this->docs['PUB'], 'negative' )['status'] );

		$second = $this->vote( $this->docs['PUB'], 'negative' );

		$this->assertSame( 409, $second['status'] );
		$this->assertSame( 'rest_doc_invalid_helpful_update', $second['code'] );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], 'negative', true ) );
	}

	/**
	 * Invariant 34.
	 */
	public function test_vote_type_cannot_name_another_meta_key() {
		foreach ( [ '_edit_lock', '_wedocs_ai_summary', 'wedocs_contributors', '' ] as $type ) {
			$result = $this->vote( $this->docs['PUB'], $type );

			$this->assertSame( 400, $result['status'], $type );
			$this->assertSame( [], get_post_meta( $this->docs['PUB'], $type ), $type );
		}
	}

	/**
	 * Invariant 36.
	 */
	public function test_callers_without_settings_rights_cannot_read_or_save_settings() {
		$stored = [
			'general' => [ 'docs_home' => 1 ],
			'ai'      => [ 'providers' => [ 'openai' => [ 'api_key' => 'sk-TESTKEY123' ] ] ],
		];
		update_option( 'wedocs_settings', $stored );

		foreach ( array_merge( [ 'guest' ], $this->low_roles, [ 'editor' ] ) as $role ) {
			$this->act_as( $role );

			$read = $this->rest( 'GET', '/wp/v2/docs/settings', [ 'data' => 'wedocs_settings' ] );
			$save = $this->rest( 'POST', '/wp/v2/docs/settings', [ 'settings' => [ 'general' => [ 'docs_home' => 99 ] ] ] );

			$this->assertRestRefused( $read, 'rest_forbidden' );
			$this->assertRestRefused( $save, 'rest_forbidden' );
			$this->assertStringNotContainsString( 'sk-TESTKEY123', $this->rest_result( $read )['text'], $role );
			$this->assertSame( $stored, get_option( 'wedocs_settings' ), $role );
		}
	}

	/**
	 * Invariant 36, on a site whose settings were never saved.
	 */
	public function test_callers_without_settings_rights_cannot_create_the_settings_option() {
		delete_option( 'wedocs_settings' );

		foreach ( array_merge( [ 'guest' ], $this->low_roles, [ 'editor' ] ) as $role ) {
			$this->act_as( $role );

			$save = $this->rest( 'POST', '/wp/v2/docs/settings', [ 'settings' => [ 'permission' => [ 'a' => 2 ] ] ] );

			$this->assertRestRefused( $save, 'rest_forbidden' );
			$this->assertFalse( get_option( 'wedocs_settings' ), $role );
		}
	}

	/**
	 * Invariant 36.
	 */
	public function test_administrator_reads_and_saves_settings() {
		update_option( 'wedocs_settings', [ 'permission' => [ 'a' => 1 ] ] );
		$this->act_as( 'administrator' );

		$save = $this->rest(
			'POST',
			'/wp/v2/docs/settings',
			[
				'settings' => [
					'permission' => [ 'a' => 2 ],
					'general'    => [ 'x' => 1 ],
				],
			]
		);

		$this->assertSame( 200, $save->get_status() );
		$this->assertSame( [ 'a' => 2 ], get_option( 'wedocs_settings' )['permission'] );
		$this->assertSame( 200, $this->rest( 'GET', '/wp/v2/docs/settings', [ 'data' => 'wedocs_settings' ] )->get_status() );
	}

	/**
	 * Invariant 36.
	 */
	public function test_non_administrator_with_the_settings_screen_cannot_change_permissions() {
		update_option(
			'wedocs_settings',
			[
				'permission' => [ 'a' => 1 ],
				'kept'       => [ 'b' => 1 ],
			]
		);

		add_filter( 'wedocs_current_user_can_manage_settings', '__return_true' );
		$this->act_as( 'editor' );

		$save = $this->rest(
			'POST',
			'/wp/v2/docs/settings',
			[
				'settings' => [
					'permission' => [ 'a' => 2 ],
					'general'    => [ 'x' => 1 ],
				],
			]
		);

		$settings = get_option( 'wedocs_settings' );

		$this->assertSame( 200, $save->get_status() );
		$this->assertSame( [ 'a' => 1 ], $settings['permission'] );
		$this->assertSame( [ 'x' => 1 ], $settings['general'] );
		$this->assertSame( [ 'b' => 1 ], $settings['kept'] );
	}

	/**
	 * Invariant 36, on a site whose settings were never saved.
	 */
	public function test_non_administrator_cannot_add_permissions_to_never_saved_settings() {
		delete_option( 'wedocs_settings' );

		add_filter( 'wedocs_current_user_can_manage_settings', '__return_true' );
		$this->act_as( 'editor' );

		$this->rest(
			'POST',
			'/wp/v2/docs/settings',
			[
				'settings' => [
					'permission' => [ 'a' => 2 ],
					'general'    => [ 'x' => 1 ],
				],
			]
		);

		$settings = get_option( 'wedocs_settings' );

		$this->assertArrayNotHasKey( 'permission', $settings );
		$this->assertSame( [ 'x' => 1 ], $settings['general'] );
	}

	/**
	 * Give the site an AI provider key, so a refusal is not just "not configured".
	 *
	 * @return void
	 */
	private function configure_ai_provider() {
		update_option(
			'wedocs_settings',
			[
				'ai' => [
					'default_provider' => 'openai',
					'providers'        => [
						'openai' => [
							'api_key'        => 'sk-TESTKEY123',
							'selected_model' => 'gpt-4o-mini',
						],
					],
				],
			]
		);
	}

	/**
	 * Invariant 38.
	 */
	public function test_callers_without_edit_docs_cannot_use_the_ai_routes() {
		$this->configure_ai_provider();

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$generate = $this->rest_result( $this->rest( 'POST', '/wp/v2/docs/ai/generate', [ 'prompt' => 'x' ] ) );
			$models   = $this->rest_result( $this->rest( 'GET', '/wp/v2/docs/ai/models/openai', [ 'refresh' => true ] ) );

			$this->assertSame( 403, $generate['status'], $role );
			$this->assertSame( 'wedocs_permission_failure', $generate['code'], $role );
			$this->assertSame( 403, $models['status'], $role );
			$this->assertSame( 'wedocs_permission_failure', $models['code'], $role );
		}

		$this->assertSame( [], $this->http_calls );
	}

	/**
	 * Invariant 38. Image upload is a Pro feature; without Pro nobody uploads.
	 */
	public function test_nobody_uploads_an_ai_image_without_pro() {
		$this->assertFalse( wedocs_is_pro_active(), 'Free is tested with Pro not loaded.' );

		$before = wp_count_posts( 'attachment' )->inherit;

		foreach ( [ 'guest', 'subscriber', 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$result = $this->rest_result( $this->rest( 'POST', '/wp/v2/docs/ai/upload-image' ) );

			$this->assertSame( 403, $result['status'], $role );
			$this->assertSame( 'wedocs_pro_feature', $result['code'], $role );
		}

		$this->assertSame( $before, wp_count_posts( 'attachment' )->inherit );
	}

	/**
	 * Invariant 38. Without Pro no attachment is sent to the AI provider.
	 */
	public function test_images_are_not_sent_to_the_ai_provider_without_pro() {
		$this->configure_ai_provider();

		$image = self::factory()->attachment->create(
			[
				'file'           => 'picture.jpg',
				'post_mime_type' => 'image/jpeg',
				'post_author'    => $this->user_id( 'administrator' ),
			]
		);

		$this->act_as( 'editor' );

		$result = $this->rest_result(
			$this->rest(
				'POST',
				'/wp/v2/docs/ai/generate',
				[
					'prompt' => 'x',
					'images' => [ $image ],
				]
			)
		);

		$this->assertSame( 403, $result['status'] );
		$this->assertSame( 'wedocs_pro_feature', $result['code'] );
		$this->assertSame( [], $this->http_calls );
	}

	/**
	 * Invariant 38. With Pro active an image goes to the AI provider only when
	 * the caller uploaded it or is an administrator.
	 *
	 * Pro counts as active once its version constant exists, and a constant
	 * stays for the rest of the PHP process: this test runs in one of its own.
	 * No Pro code is loaded.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_images_of_another_user_are_not_sent_to_the_ai_provider() {
		define( 'WEDOCS_PRO_VERSION', '0.0.0-tests' );

		$this->configure_ai_provider();

		$images = [];

		foreach ( [ 'editor', 'author', 'administrator' ] as $owner ) {
			$images[ $owner ] = self::factory()->attachment->create(
				[
					'file'           => 'picture.jpg',
					'post_mime_type' => 'image/jpeg',
					'post_author'    => $this->user_id( $owner ),
				]
			);
		}

		$generate = function ( $image_ids ) {
			$this->http_calls = [];

			return $this->rest_result(
				$this->rest(
					'POST',
					'/wp/v2/docs/ai/generate',
					[
						'prompt' => 'x',
						'images' => $image_ids,
					]
				)
			);
		};

		$this->act_as( 'editor' );

		foreach ( [ [ $images['author'] ], [ $images['administrator'] ], [ $images['editor'], $images['author'] ] ] as $image_ids ) {
			$refused = $generate( $image_ids );

			$this->assertSame( 403, $refused['status'] );
			$this->assertSame( 'wedocs_attachment_permission_denied', $refused['code'] );
			$this->assertSame( [], $this->http_calls );
		}

		// The editor's own image, and any image for an administrator, pass this check.
		$this->assertNotContains( $generate( [ $images['editor'] ] )['code'], [ 'wedocs_attachment_permission_denied', 'wedocs_pro_feature' ] );
		$this->assertCount( 1, $this->http_calls );

		$this->act_as( 'administrator' );

		$this->assertNotContains( $generate( [ $images['editor'], $images['author'] ] )['code'], [ 'wedocs_attachment_permission_denied', 'wedocs_pro_feature' ] );
		$this->assertCount( 1, $this->http_calls );
	}

	/**
	 * Invariant 38. With Pro active the upload route asks for edit_docs and
	 * for the right to upload files. Runs in a process of its own, as above.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_callers_without_edit_docs_or_upload_rights_cannot_upload_an_ai_image() {
		define( 'WEDOCS_PRO_VERSION', '0.0.0-tests' );

		$before = wp_count_posts( 'attachment' )->inherit;

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$result = $this->rest_result( $this->rest( 'POST', '/wp/v2/docs/ai/upload-image' ) );

			$this->assertSame( 403, $result['status'], $role );
			$this->assertSame( 'wedocs_permission_failure', $result['code'], $role );
		}

		// A contributor may not upload files, with or without edit_docs.
		$this->act_as( 'contributor' );

		wp_get_current_user()->add_cap( 'edit_docs' );

		$result = $this->rest_result( $this->rest( 'POST', '/wp/v2/docs/ai/upload-image' ) );

		$this->assertSame( 403, $result['status'] );
		$this->assertSame( 'wedocs_upload_permission_failure', $result['code'] );

		// An editor gets past both checks, to the handler that finds no file.
		$this->act_as( 'editor' );

		$result = $this->rest_result( $this->rest( 'POST', '/wp/v2/docs/ai/upload-image' ) );

		$this->assertSame( 400, $result['status'] );
		$this->assertSame( 'wedocs_no_image', $result['code'] );
		$this->assertSame( $before, wp_count_posts( 'attachment' )->inherit );
	}

	/**
	 * Invariant 38. Checked before Pro is asked for, so it holds without Pro.
	 */
	public function test_ai_generate_refuses_an_attachment_that_is_not_an_image() {
		$this->configure_ai_provider();
		$this->act_as( 'editor' );

		$document = self::factory()->attachment->create(
			[
				'file'           => 'manual.pdf',
				'post_mime_type' => 'application/pdf',
				'post_author'    => get_current_user_id(),
			]
		);
		$deleted  = self::factory()->attachment->create(
			[
				'file'           => 'picture.jpg',
				'post_mime_type' => 'image/jpeg',
				'post_author'    => get_current_user_id(),
			]
		);

		wp_delete_attachment( $deleted, true );

		foreach ( [ $document, $deleted, $this->docs['PUB'] ] as $id ) {
			$result = $this->rest_result(
				$this->rest(
					'POST',
					'/wp/v2/docs/ai/generate',
					[
						'prompt' => 'x',
						'images' => [ $id ],
					]
				)
			);

			$this->assertSame( 400, $result['status'], "id $id" );
			$this->assertSame( 'rest_invalid_param', $result['code'], "id $id" );
		}

		$this->assertSame( [], $this->http_calls );
	}

	/**
	 * Invariant 38.
	 */
	public function test_ai_generate_refuses_more_than_8000_tokens() {
		$this->configure_ai_provider();
		$this->act_as( 'editor' );

		$result = $this->rest_result(
			$this->rest(
				'POST',
				'/wp/v2/docs/ai/generate',
				[
					'prompt'    => 'x',
					'maxTokens' => 9000,
				]
			)
		);

		$this->assertSame( 400, $result['status'] );
		$this->assertSame( [], $this->http_calls );
	}

	/**
	 * Invariant 38.
	 */
	public function test_ai_generate_refuses_more_than_five_images() {
		$this->configure_ai_provider();
		$this->act_as( 'editor' );

		$images = self::factory()->attachment->create_many(
			6,
			[
				'file'           => 'picture.jpg',
				'post_mime_type' => 'image/jpeg',
				'post_author'    => get_current_user_id(),
			]
		);

		$result = $this->rest_result(
			$this->rest(
				'POST',
				'/wp/v2/docs/ai/generate',
				[
					'prompt' => 'x',
					'images' => $images,
				]
			)
		);

		$this->assertSame( 400, $result['status'] );
		$this->assertSame( 'wedocs_ai_too_many_images', $result['code'] );
		$this->assertSame( [], $this->http_calls );
	}

	/**
	 * Invariant 39.
	 */
	public function test_callers_who_are_not_administrators_cannot_use_the_promotion_notice_routes() {
		$blogname = get_option( 'blogname' );

		foreach ( array_merge( [ 'guest' ], $this->low_roles, [ 'editor' ] ) as $role ) {
			$this->act_as( $role );

			$hide = $this->rest( 'POST', '/wp/v2/docs/hide-promotion-notice', [ 'option_name' => 'blogname' ] );
			$read = $this->rest( 'GET', '/wp/v2/docs/promotion-notice' );

			$this->assertRestRefused( $hide, 'wedocs_permission_failure' );
			$this->assertRestRefused( $read, 'wedocs_permission_failure' );
			$this->assertSame( $blogname, get_option( 'blogname' ), $role );
		}
	}

	/**
	 * Invariant 39. The hide route answers by itself and ends the request; the
	 * harness hands that over as the response the client receives.
	 */
	public function test_administrator_reads_and_hides_a_promotion_notice() {
		$this->act_as( 'administrator' );

		$read = $this->rest( 'GET', '/wp/v2/docs/promotion-notice' );
		$hide = $this->rest_result( $this->rest( 'POST', '/wp/v2/docs/hide-promotion-notice', [ 'option_name' => 'wedocs_promo_test' ] ) );

		$this->assertSame( 200, $read->get_status() );
		$this->assertSame( 200, $hide['status'] );
		$this->assertSame(
			[
				'success' => true,
				'data'    => 'Successfully dismissed.',
			],
			$hide['data']
		);
		$this->assertSame( 'hide', get_option( 'wedocs_promo_test' ) );
	}

	/**
	 * Invariant 40. Today the refusal carries no HTTP status, so WordPress
	 * answers 500; any refusal status keeps the invariant.
	 */
	public function test_callers_who_are_not_administrators_cannot_run_the_upgrader() {
		update_option( 'wedocs_upgrader_runner', 'idle' );

		foreach ( array_merge( [ 'guest' ], $this->low_roles, [ 'editor' ] ) as $role ) {
			$this->act_as( $role );

			foreach ( [ '/wp/v2/docs/upgrade', '/wp/v2/docs/upgrade/done' ] as $route ) {
				$result = $this->rest_result( $this->rest( 'POST', $route ) );

				$this->assertGreaterThanOrEqual( 400, $result['status'], "$role $route" );
				$this->assertContains( $result['code'], [ 'rest_invalid_authenication', 'rest_invalid_permission' ], "$role $route" );
				$this->assertSame( 'idle', get_option( 'wedocs_upgrader_runner' ), "$role $route" );
			}
		}
	}

	/**
	 * Invariant 40.
	 */
	public function test_visitor_cannot_read_the_upgrader_state() {
		$this->assertRestRefused( $this->rest( 'GET', '/wp/v2/docs/upgrade' ), 'wedocs_permission_failure' );
	}

	/**
	 * Invariant 42.
	 */
	public function test_only_administrator_and_editor_roles_hold_the_docs_capabilities() {
		$caps = [ 'edit_docs', 'publish_docs', 'edit_others_docs', 'read_private_docs', 'edit_private_docs', 'edit_published_docs' ];

		foreach ( wp_roles()->role_objects as $name => $role ) {
			foreach ( $caps as $cap ) {
				$this->assertSame( in_array( $name, [ 'administrator', 'editor' ], true ), $role->has_cap( $cap ), "$name $cap" );
			}
		}
	}

	/**
	 * Invariant 42. Activation takes the docs capabilities back from a role
	 * that must not hold them.
	 */
	public function test_activation_removes_docs_capabilities_from_other_roles() {
		get_role( 'author' )->add_cap( 'edit_docs' );
		get_role( 'subscriber' )->add_cap( 'publish_docs' );

		do_action( 'activate_' . plugin_basename( WEDOCS_FILE ) );
		wp_roles()->for_site();

		$this->assertFalse( get_role( 'author' )->has_cap( 'edit_docs' ) );
		$this->assertFalse( get_role( 'subscriber' )->has_cap( 'publish_docs' ) );
		$this->assertTrue( get_role( 'editor' )->has_cap( 'edit_docs' ) );
		$this->assertTrue( get_role( 'administrator' )->has_cap( 'edit_docs' ) );
	}

	/**
	 * Invariant 42.
	 */
	public function test_only_administrator_and_editor_may_delete_a_doc() {
		$expected = [
			'subscriber'    => false,
			'contributor'   => false,
			'author'        => false,
			'editor'        => true,
			'administrator' => true,
		];

		foreach ( $expected as $role => $allowed ) {
			$this->assertSame( $allowed, user_can( $this->user_id( $role ), 'delete_post', $this->docs['PUB'] ), $role );
		}

		$this->assertFalse( user_can( 0, 'delete_post', $this->docs['PUB'] ) );
	}

	/**
	 * Invariant 42. An author's own doc is no exception.
	 */
	public function test_author_cannot_edit_or_delete_a_doc_they_wrote() {
		$this->make_doc( 'OWN', 'publish', 0, [ 'post_author' => $this->user_id( 'author' ) ] );
		$this->act_as( 'author' );

		$this->assertFalse( current_user_can( 'edit_post', $this->docs['OWN'] ) );
		$this->assertFalse( current_user_can( 'delete_post', $this->docs['OWN'] ) );
		$this->assertSame( 403, $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['OWN'], [ 'title' => 'y' ] )->get_status() );
		$this->assertRestRefused( $this->rest( 'DELETE', '/wp/v2/docs/' . $this->docs['OWN'] ), 'wedocs_permission_failure' );
	}

	/**
	 * Invariant 42.
	 */
	public function test_callers_without_docs_capabilities_cannot_create_or_update_docs() {
		$count = wp_count_posts( 'docs' );

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$create = $this->rest(
				'POST',
				'/wp/v2/docs',
				[
					'title'  => 'x',
					'status' => 'publish',
				]
			);
			$update = $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['PUB'], [ 'title' => 'y' ] );

			$this->assertSame( 'guest' === $role ? 401 : 403, $create->get_status(), $role );
			$this->assertSame( 'guest' === $role ? 401 : 403, $update->get_status(), $role );
			$this->assertSame( 'Public doc', get_post( $this->docs['PUB'] )->post_title, $role );
		}

		$this->assertEquals( $count, wp_count_posts( 'docs' ) );
	}
}
