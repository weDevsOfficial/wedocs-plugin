<?php
/**
 * The Trash of the docs on wedocs/v1: the list, restoring, deleting and emptying it.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-docs-api-testcase.php';

/**
 * Who gets what, and what happens to the content that went along.
 *
 * Restoring and deleting one doc in every state, as every role, is in test-docs-rest-roles.php.
 */
class WeDocs_Docs_Rest_Trash_Test extends WeDocs_Docs_Api_TestCase {

	const TRASH = '/wedocs/v1/docs/trash';

	/**
	 * The rows of the list, by post ID.
	 *
	 * @param array $params Parameters.
	 *
	 * @return array[]
	 */
	private function rows( $params = [] ) {
		$response = $this->rest( 'GET', self::TRASH, $params );
		$this->assertSame( 200, $response->get_status() );

		return array_column( $response->get_data(), null, 'id' );
	}

	/**
	 * Restore a doc.
	 *
	 * @param int $id Post ID.
	 *
	 * @return array Result of rest_result().
	 */
	private function restore( $id ) {
		return $this->rest_result( $this->rest( 'POST', "/wedocs/v1/docs/$id/restore" ) );
	}

	/**
	 * Only who edits docs gets the list, or empties it.
	 */
	public function test_the_trash_is_closed_to_who_does_not_edit_docs() {
		$this->make_branch( 'DOC' );
		wp_trash_post( $this->docs['DOC'] );
		$before = $this->stored();

		foreach ( [ 'guest', 'subscriber', 'author' ] as $role ) {
			$this->act_as( $role );

			foreach ( [ 'GET', 'DELETE' ] as $method ) {
				$this->assertRestRefused( $this->rest( $method, self::TRASH ), 'wedocs_permission_failure' );
			}
		}

		$this->assertSame( $before, $this->stored() );
	}

	/**
	 * One row for each doc that was trashed by itself, with its place, its dates and what went along.
	 */
	public function test_the_list_has_what_was_trashed_by_itself() {
		$this->act_as( 'editor' );
		$ids   = $this->make_branch( 'DOC' );
		$other = $this->make_branch( 'OTHER' );
		$this->make_doc( 'PAGE', 'publish', 0, [ 'post_type' => 'page' ] );
		$this->make_doc( 'FAQ', 'publish', 0, [ 'post_type' => 'wedocs_faq' ] );
		wp_update_post( [ 'ID' => $ids[0], 'post_title' => 'Pay &amp; <b>go</b>' ] );

		// A section, then an article of another doc, then the whole other doc, a page and a question.
		$times = [ 1700000300 => $ids[1], 1700000200 => $other[3], 1700000100 => $other[0], 1700000400 => $this->docs['PAGE'], 1700000500 => $this->docs['FAQ'] ];

		foreach ( $times as $time => $id ) {
			wp_trash_post( $id );
			update_post_meta( $id, '_wp_trash_meta_time', $time );
		}

		$rows = $this->rows();

		$this->assertSame( [ $ids[1], $other[3], $other[0] ], array_keys( $rows ) );
		$this->assertSame(
			[
				'id'         => $ids[1],
				'title'      => 'DOC_S1 title',
				'type'       => 'section',
				'parent'     => [
					'id'      => $ids[0],
					'title'   => 'Pay & go',
					'trashed' => false,
				],
				'trashed_at' => '2023-11-14T22:18:20Z',
				'deleted_at' => gmdate( 'Y-m-d\TH:i:s\Z', 1700000300 + EMPTY_TRASH_DAYS * DAY_IN_SECONDS ),
				'entries'    => 2,
			],
			$rows[ $ids[1] ]
		);
		$this->assertSame( [ 'article', true, 1 ], [ $rows[ $other[3] ]['type'], $rows[ $other[3] ]['parent']['trashed'], $rows[ $other[3] ]['entries'] ] );
		// Two sections; the article and what is below it had been trashed before.
		$this->assertSame( [ 'doc', null, 2 ], [ $rows[ $other[0] ]['type'], $rows[ $other[0] ]['parent'], $rows[ $other[0] ]['entries'] ] );
	}

	/**
	 * Vendor docs are kept from who does not edit docs, also when a rule lets them edit this one.
	 */
	public function test_vendor_docs_come_back_with_their_doc_for_who_may_edit_only_these() {
		$this->act_as( 'administrator' );
		$ids = $this->make_branch( 'DOC' );

		foreach ( $ids as $id ) {
			update_post_meta( $id, '_is_vendor_doc', '1' );
		}

		$this->act_as( 'author' );
		$closed = 0;
		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user, $args ) use ( $ids, &$closed ) {
				$id = (int) ( $args[0] ?? 0 );

				return in_array( $cap, [ 'edit_post', 'delete_post' ], true ) && in_array( $id, $ids, true ) && $id !== $closed ? [ 'read' ] : $caps;
			},
			10,
			4
		);

		$this->assertSame( 200, $this->rest( 'DELETE', "/wedocs/v1/docs/$ids[0]" )->get_status() );
		$this->assertSame( [ 'trash' ], array_values( array_unique( array_map( 'get_post_status', $ids ) ) ) );

		$closed = end( $ids );
		$this->assertSame( 403, $this->restore( $ids[0] )['status'], 'One that went along is closed to them.' );
		$this->assertSame( 403, $this->rest( 'DELETE', self::TRASH . "/$ids[0]" )->get_status() );

		$closed = 0;
		$this->assertSame( 200, $this->restore( $ids[0] )['status'] );
		$this->assertNotContains( 'trash', array_map( 'get_post_status', $ids ) );
	}

	/**
	 * Pages, and a doc that WordPress keeps no time for.
	 */
	public function test_the_list_comes_in_pages() {
		$this->act_as( 'editor' );

		for ( $i = 1; $i <= 5; $i++ ) {
			wp_trash_post( $this->make_doc( "D$i" ) );
			update_post_meta( $this->docs[ "D$i" ], '_wp_trash_meta_time', $i );
		}

		delete_post_meta( $this->docs['D5'], '_wp_trash_meta_time' );

		$response = $this->rest( 'GET', self::TRASH, [ 'per_page' => 2, 'page' => 2 ] );

		$this->assertSame( [ $this->docs['D2'], $this->docs['D1'] ], wp_list_pluck( $response->get_data(), 'id' ) );
		$this->assertSame( [ '5', '3' ], [ $response->get_headers()['X-WP-Total'], $response->get_headers()['X-WP-TotalPages'] ] );

		$last = $this->rows( [ 'per_page' => 2, 'page' => 3 ] )[ $this->docs['D5'] ];
		$this->assertSame( [ null, null ], [ $last['trashed_at'], $last['deleted_at'] ] );
		$this->assertSame( [], $this->rows( [ 'page' => 9 ] ) );
		$this->assertSame( 400, $this->rest( 'GET', self::TRASH, [ 'per_page' => 101 ] )->get_status() );
	}

	/**
	 * What the user may not edit is not in the list, not even as the parent or
	 * as something that went along, and Empty Trash leaves it.
	 */
	public function test_what_the_user_may_not_edit_stays_out_of_sight_and_in_trash() {
		$this->act_as( 'editor' );
		$this->make_branch( 'OPEN' );
		$this->make_branch( 'PART' );
		$this->make_branch( 'CLOSED' );
		$this->make_doc( 'IN_CLOSED', 'publish', $this->docs['CLOSED'] );

		foreach ( [ 'OPEN', 'PART', 'IN_CLOSED', 'CLOSED' ] as $name ) {
			wp_trash_post( $this->docs[ $name ] );
		}

		$this->forbid_editing( 'PART_N', 'CLOSED' );

		$response = $this->rest( 'GET', self::TRASH );
		$text     = wp_json_encode( $response->get_data() );

		$this->assertSame( $this->ids_of( 'OPEN', 'IN_CLOSED' ), $this->rest_ids( $response ) );
		$this->assertSame( '2', $response->get_headers()['X-WP-Total'] );
		$this->assertStringNotContainsString( 'PART', $text );
		$this->assertStringNotContainsString( '"CLOSED title"', $text );

		foreach ( [ 'PART', 'CLOSED' ] as $name ) {
			$this->assertSame( 403, $this->restore( $this->docs[ $name ] )['status'], $name );
			$this->assertSame( 403, $this->rest( 'DELETE', self::TRASH . '/' . $this->docs[ $name ] )->get_status(), $name );
		}

		// The refusal does not name the doc above either.
		$refused = $this->restore( $this->docs['IN_CLOSED'] );
		$this->assertSame( 409, $refused['status'] );
		$this->assertStringNotContainsString( 'CLOSED title', $refused['text'] );

		$this->assertSame( [ 'deleted' => 6, 'left' => 0 ], $this->rest( 'DELETE', self::TRASH )->get_data() );

		foreach ( [ 'PART', 'CLOSED' ] as $name ) {
			$this->assertSame( array_fill( 0, 5, 'trash' ), $this->statuses( [ $this->docs[ $name ], $this->docs[ "{$name}_S1" ], $this->docs[ "{$name}_S2" ], $this->docs[ "{$name}_A" ], $this->docs[ "{$name}_N" ] ] ), $name );
		}
	}

	/**
	 * A doc comes back with everything that went along, each in its old status.
	 */
	public function test_a_doc_is_restored_with_what_went_along() {
		$this->act_as( 'editor' );
		$ids = $this->make_branch( 'DOC' );
		$was = $this->statuses( $ids );
		wp_trash_post( $ids[4] );
		wp_trash_post( $ids[0] );

		$fired = did_action( 'untrashed_post' );

		$this->assertSame( [ 'id' => $ids[0], 'status' => 'publish' ], $this->restore( $ids[0] )['data'] );
		$this->assertSame( array_replace( $was, [ 4 => 'trash' ] ), $this->statuses( $ids ) );
		$this->assertSame( 4, did_action( 'untrashed_post' ) - $fired );

		// What had been trashed before comes back by itself.
		$this->assertSame( 200, $this->restore( $ids[4] )['status'] );
		$this->assertSame( $was, $this->statuses( $ids ) );
		$this->assertSame( [], $this->rows() );
		$this->assertSame( 409, $this->restore( $ids[0] )['status'] );
	}

	/**
	 * Below a doc in Trash nobody would see it, so the doc comes first. It is
	 * the highest one: the section between them is not in the list.
	 */
	public function test_nothing_is_restored_below_a_doc_in_trash() {
		$this->act_as( 'editor' );
		$ids = $this->make_branch( 'DOC' );
		wp_trash_post( $ids[3] );
		wp_trash_post( $ids[0] );
		$before = $this->stored();

		foreach ( [ $ids[3], $ids[1] ] as $id ) {
			$refused = $this->restore( $id );
			$this->assertSame( [ 409, 'wedocs_parent_in_trash' ], [ $refused['status'], $refused['code'] ] );
			$this->assertStringContainsString( '“DOC title”', $refused['data']['message'] );
		}

		$this->assertSame( $before, $this->stored() );

		$this->assertSame( 200, $this->restore( $ids[0] )['status'] );
		$this->assertSame( 200, $this->restore( $ids[3] )['status'] );
	}

	/**
	 * Only what is in Trash is deleted here: another window can have restored the doc.
	 */
	public function test_a_doc_that_was_restored_meanwhile_is_not_deleted() {
		$this->act_as( 'editor' );
		$ids = $this->make_branch( 'DOC' );

		$this->assertSame( 409, $this->rest( 'DELETE', self::TRASH . '/' . $ids[0] )->get_status() );
		$this->assertNotContains( false, $this->statuses( $ids ) );

		wp_trash_post( $ids[0] );
		// Restored by itself in a list of WordPress.
		wp_untrash_post( $ids[1] );

		$this->assertSame( [ 'deleted' => true, 'id' => $ids[0] ], $this->rest( 'DELETE', self::TRASH . '/' . $ids[0] )->get_data() );
		$this->assertSame( [ false, 'draft', false, false, false ], $this->statuses( $ids ) );
	}

	/**
	 * Empty Trash takes a number of docs with each request, and nothing but docs in Trash.
	 */
	public function test_the_trash_is_emptied_in_parts() {
		$this->act_as( 'editor' );
		$live = $this->make_doc( 'LIVE' );
		$page = $this->make_doc( 'PAGE', 'publish', 0, [ 'post_type' => 'page' ] );
		$faq  = $this->make_doc( 'FAQ', 'publish', 0, [ 'post_type' => 'wedocs_faq' ] );
		$doc  = $this->make_doc( 'DOC' );

		for ( $i = 0; $i < 54; $i++ ) {
			$this->make_doc( "S$i", 'publish', $doc );
		}

		array_map( 'wp_trash_post', [ $page, $faq, $doc ] );

		$this->assertSame( [ 'deleted' => 50, 'left' => 5 ], $this->rest( 'DELETE', self::TRASH )->get_data() );
		$this->assertSame( 4, $this->rows()[ $doc ]['entries'] );
		$this->assertSame( [ 'deleted' => 5, 'left' => 0 ], $this->rest( 'DELETE', self::TRASH )->get_data() );
		$this->assertSame( [ 'deleted' => 0, 'left' => 0 ], $this->rest( 'DELETE', self::TRASH )->get_data() );
		$this->assertSame( [ 'publish', 'trash', 'trash', false ], $this->statuses( [ $live, $page, $faq, $doc ] ) );
	}

	/**
	 * What WordPress does not delete is not counted as deleted.
	 */
	public function test_what_cannot_be_deleted_is_left() {
		$this->act_as( 'editor' );
		wp_trash_post( $this->make_doc( 'DOC' ) );
		add_filter( 'pre_delete_post', '__return_false' );

		$this->assertSame( [ 'deleted' => 0, 'left' => 1 ], $this->rest( 'DELETE', self::TRASH )->get_data() );
	}

	/**
	 * The list runs the same queries for 5 and for 50 rows, also when an add-on
	 * looks at the docs above to say who may edit one.
	 */
	public function test_the_list_does_not_run_a_query_per_row() {
		global $wpdb;

		$this->act_as( 'editor' );
		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) {
				if ( 'edit_post' === $cap ) {
					foreach ( get_post_ancestors( $args[0] ) as $above ) {
						get_post_meta( $above, 'rule', true );
					}
				}

				return $caps;
			},
			10,
			4
		);

		$queries = [];

		foreach ( [ 5, 50 ] as $rows ) {
			for ( $i = count( $queries ) * 5; $i < $rows; $i++ ) {
				$this->make_doc( "D$i" );
				$this->make_doc( "S$i", 'publish', $this->docs[ "D$i" ] );
				$this->make_doc( "A$i", 'publish', $this->docs[ "S$i" ] );
				$this->make_doc( "N$i", 'publish', $this->docs[ "A$i" ] );
				wp_trash_post( $this->docs[ "A$i" ] );
			}

			wp_cache_flush();
			wp_set_current_user( get_current_user_id() );
			$before = $wpdb->num_queries;

			$this->assertCount( $rows, $this->rows( [ 'per_page' => 100 ] ) );
			$queries[] = $wpdb->num_queries - $before;
		}

		$this->assertSame( $queries[0], $queries[1] );
	}
}
