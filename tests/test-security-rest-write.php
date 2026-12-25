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
	 * Send a helpfulness vote.
	 *
	 * @param int    $id   Post id.
	 * @param string $type Vote type.
	 *
	 * @return array Result of rest_result().
	 */
	private function vote( $id, $type = 'yes' ) {
		return $this->rest_result( $this->rest( 'POST', "/wedocs/v1/feedback/{$id}/vote", [ 'vote' => $type ] ) );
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

				// A page is no doc at all.
				$this->assertSame( 'PAGE' === $name ? 404 : 403, $result['status'], "$role $name" );
				$this->assertSame( 'PAGE' === $name ? 'rest_doc_invalid_id' : 'rest_doc_invalid_status', $result['code'], "$role $name" );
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

		$this->assertSame( 200, $this->vote( $this->docs['PUB'], 'no' )['status'] );

		$second = $this->vote( $this->docs['PUB'], 'no' );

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
