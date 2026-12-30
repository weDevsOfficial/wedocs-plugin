<?php
/**
 * What the docs routes of wedocs/v1 accept, change and answer.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-docs-api-testcase.php';

/**
 * The roles are in test-docs-rest-roles.php; here the caller is an editor
 * unless a test says otherwise.
 */
class WeDocs_Docs_Rest_Routes_Test extends WeDocs_Docs_Api_TestCase {

	/**
	 * Start as an editor with one branch of docs.
	 */
	public function set_up() {
		parent::set_up();

		$this->act_as( 'editor' );
		$this->make_branch( 'DOC' );
	}

	/**
	 * Send a request to /wedocs/v1/docs, %d in the path being the id of DOC.
	 *
	 * @param string $method Method.
	 * @param string $path   Path below the base.
	 * @param array  $params Parameters.
	 *
	 * @return array{status:int, code:string, data:mixed, text:string}
	 */
	private function docs( $method, $path = '', $params = [] ) {
		return $this->rest_result( $this->rest( $method, '/wedocs/v1/docs' . str_replace( '%d', (string) $this->docs['DOC'], $path ), $params ) );
	}

	/**
	 * Requests that are wrong by themselves, whoever sends them.
	 *
	 * @return array[]
	 */
	public function data_bad_input() {
		$cases = [
			'list: page 0'                     => [ 'GET', '', [ 'page' => 0 ] ],
			'list: page -1'                    => [ 'GET', '', [ 'page' => -1 ] ],
			'list: page no number'             => [ 'GET', '', [ 'page' => 'x' ] ],
			'list: page a list'                => [ 'GET', '', [ 'page' => [ 1 ] ] ],
			'list: page beyond any site'       => [ 'GET', '', [ 'page' => '99999999999999999999' ] ],
			'list: per_page 0'                 => [ 'GET', '', [ 'per_page' => 0 ] ],
			'list: per_page 101'               => [ 'GET', '', [ 'per_page' => 101 ] ],
			'list: per_page -1'                => [ 'GET', '', [ 'per_page' => -1 ] ],
			'list: per_page a list'            => [ 'GET', '', [ 'per_page' => [ 10 ] ] ],
			'list: search a list'              => [ 'GET', '', [ 'search' => [ 'x' ] ] ],
			'list: search too long'            => [ 'GET', '', [ 'search' => str_repeat( 'x', 201 ) ] ],
			'list: unknown status'             => [ 'GET', '', [ 'status' => 'inherit' ] ],
			'list: any status'                 => [ 'GET', '', [ 'status' => 'any' ] ],
			'list: status a list'              => [ 'GET', '', [ 'status' => [ 'draft' ] ] ],
			'create: no title'                 => [ 'POST', '', [] ],
			'create: null title'               => [ 'POST', '', [ 'title' => null ] ],
			'create: empty title'              => [ 'POST', '', [ 'title' => '' ] ],
			'create: blank title'              => [ 'POST', '', [ 'title' => " \t" ] ],
			'create: title a list'             => [ 'POST', '', [ 'title' => [ 'raw' => 'x' ] ] ],
			'create: title too long'           => [ 'POST', '', [ 'title' => str_repeat( 'x', 65536 ) ] ],
			'create: slug too long'            => [ 'POST', '', [ 'title' => 'x', 'slug' => str_repeat( 'x', 201 ) ] ],
			'create: slug a list'              => [ 'POST', '', [ 'title' => 'x', 'slug' => [ 'x' ] ] ],
			'create: unknown status'           => [ 'POST', '', [ 'title' => 'x', 'status' => 'live' ] ],
			'create: in Trash'                 => [ 'POST', '', [ 'title' => 'x', 'status' => 'trash' ] ],
			'create: parent -1'                => [ 'POST', '', [ 'title' => 'x', 'parent' => -1 ] ],
			'create: parent no number'         => [ 'POST', '', [ 'title' => 'x', 'parent' => 'x' ] ],
			'create: parent a list'            => [ 'POST', '', [ 'title' => 'x', 'parent' => [ 1 ] ] ],
			'create: parent does not exist'    => [ 'POST', '', [ 'title' => 'x', 'parent' => 99999999 ] ],
			'create: order -1'                 => [ 'POST', '', [ 'title' => 'x', 'menu_order' => -1 ] ],
			'create: order above its column'   => [ 'POST', '', [ 'title' => 'x', 'menu_order' => 2147483648 ] ],
			'create: unknown icon'             => [ 'POST', '', [ 'title' => 'x', 'icon' => '<svg>' ] ],
			'create: meta no object'           => [ 'POST', '', [ 'title' => 'x', 'meta' => 'x' ] ],
			'create: another meta key'         => [ 'POST', '', [ 'title' => 'x', 'meta' => [ '_edit_lock' => '1' ] ] ],
			'create: unknown vendor flag'      => [ 'POST', '', [ 'title' => 'x', 'meta' => [ '_is_vendor_doc' => '2' ] ] ],
			'edit: empty title'                => [ 'POST', '/%d', [ 'title' => '' ] ],
			'edit: title too long'             => [ 'POST', '/%d', [ 'title' => str_repeat( 'x', 65536 ) ] ],
			'edit: title a list'               => [ 'POST', '/%d', [ 'title' => [ 'x' ] ] ],
			'edit: null slug'                  => [ 'POST', '/%d', [ 'slug' => null ] ],
			'edit: slug too long'              => [ 'POST', '/%d', [ 'slug' => str_repeat( 'x', 201 ) ] ],
			'edit: status trash'               => [ 'POST', '/%d', [ 'status' => 'trash' ] ],
			'edit: parent -1'                  => [ 'POST', '/%d', [ 'parent' => -1 ] ],
			'edit: order no number'            => [ 'POST', '/%d', [ 'menu_order' => 'x' ] ],
			'edit: unknown icon'               => [ 'POST', '/%d', [ 'icon' => 'no-such-icon' ] ],
			'edit: icon a list'                => [ 'POST', '/%d', [ 'icon' => [ 'rocket' ] ] ],
			'edit: null icon'                  => [ 'POST', '/%d', [ 'icon' => null ] ],
			'delete: force no boolean'         => [ 'DELETE', '/%d', [ 'force' => 'maybe' ] ],
			'delete: force a list'             => [ 'DELETE', '/%d', [ 'force' => [ 1 ] ] ],
			'reorder: no ids'                  => [ 'POST', '/order', [] ],
			'reorder: empty ids'               => [ 'POST', '/order', [ 'ids' => [] ] ],
			'reorder: ids no list'             => [ 'POST', '/order', [ 'ids' => [ 'a' => [ 'b' => 1 ] ] ] ],
			'reorder: id 0'                    => [ 'POST', '/order', [ 'ids' => [ 0 ] ] ],
			'reorder: id -1'                   => [ 'POST', '/order', [ 'ids' => [ -1 ] ] ],
			'reorder: an id twice'             => [ 'POST', '/order', [ 'ids' => [ 5, 5 ] ] ],
			'reorder: an id that is a list'    => [ 'POST', '/order', [ 'ids' => [ [ 'id' => 5 ] ] ] ],
			'reorder: offset -1'               => [ 'POST', '/order', [ 'ids' => [ 5 ], 'offset' => -1 ] ],
			'reorder: seen no list'            => [ 'POST', '/order', [ 'ids' => [ 5 ], 'seen' => 'x' ] ],
			'reorder: seen without ids'        => [ 'POST', '/order', [ 'ids' => [ 5 ], 'seen' => [ [ 'parent' => 5 ] ] ] ],
			'reorder: seen without a parent'   => [ 'POST', '/order', [ 'ids' => [ 5 ], 'seen' => [ [ 'ids' => [ 5 ] ] ] ] ],
			'edit: seen below no doc'          => [ 'POST', '/%d', [ 'title' => 'x', 'seen' => [ [ 'parent' => 0, 'ids' => [ 5 ] ] ] ] ],
			'edit: seen an id that is a word'  => [ 'POST', '/%d', [ 'title' => 'x', 'seen' => [ [ 'parent' => 5, 'ids' => [ 'x' ] ] ] ] ],
			'edit: seen in three places'       => [ 'POST', '/%d', [ 'title' => 'x', 'seen' => array_fill( 0, 3, [ 'parent' => 5, 'ids' => [] ] ) ] ],
			'change status: no ids'            => [ 'POST', '/status', [ 'status' => 'private' ] ],
			'change status: no status'         => [ 'POST', '/status', [ 'ids' => [ 5 ] ] ],
			'change status: to draft'          => [ 'POST', '/status', [ 'ids' => [ 5 ], 'status' => 'draft' ] ],
			'change status: to trash'          => [ 'POST', '/status', [ 'ids' => [ 5 ], 'status' => 'trash' ] ],
			'change status: status a list'     => [ 'POST', '/status', [ 'ids' => [ 5 ], 'status' => [ 'private' ] ] ],
			'change status: id 0'              => [ 'POST', '/status', [ 'ids' => [ 0 ], 'status' => 'private' ] ],
			'change status: id -1'             => [ 'POST', '/status', [ 'ids' => [ -1 ], 'status' => 'private' ] ],
		];

		foreach ( [ 0, -1 ] as $id ) {
			$cases[ "read: id $id" ]         = [ 'GET', "/$id", [] ];
			$cases[ "read tree: id $id" ]    = [ 'GET', "/$id/tree", [] ];
			$cases[ "edit: id $id" ]         = [ 'POST', "/$id", [ 'title' => 'x' ] ];
			$cases[ "delete: id $id" ]       = [ 'DELETE', "/$id", [] ];
			$cases[ "delete all: id $id" ]   = [ 'DELETE', "/$id", [ 'force' => true ] ];
		}

		return $cases;
	}

	/**
	 * Eval 9: a 400 with a code, and nothing changed.
	 *
	 * @dataProvider data_bad_input
	 *
	 * @param string $method Method.
	 * @param string $path   Path below the base.
	 * @param array  $params Parameters.
	 */
	public function test_bad_input_is_answered_with_a_400_and_changes_nothing( $method, $path, $params ) {
		$before = $this->stored();
		$result = $this->docs( $method, $path, $params );

		$this->assertSame( 400, $result['status'], $result['text'] );
		$this->assertNotSame( '', $result['code'] );
		$this->assertSame( $before, $this->stored() );
	}

	/**
	 * An id larger than the column answers like any id that does not exist.
	 */
	public function test_an_id_that_does_not_exist_answers_404() {
		foreach ( [ '99999999', '99999999999999999999' ] as $id ) {
			foreach ( [ [ 'GET', "/$id" ], [ 'GET', "/$id/tree" ], [ 'POST', "/$id" ], [ 'DELETE', "/$id" ] ] as $request ) {
				$result = $this->docs( $request[0], $request[1] );

				$this->assertSame( [ 404, 'rest_doc_invalid_id' ], [ $result['status'], $result['code'] ], implode( ' ', $request ) );
			}
		}
	}

	/**
	 * One row, field by field.
	 */
	public function test_a_doc_is_answered_with_these_fields_and_no_others() {
		$id = $this->make_doc( 'ROW', 'private', $this->docs['DOC'], [ 'post_title' => 'Q&A', 'post_name' => 'q-a', 'menu_order' => 7, 'comment_count' => 0 ] );

		$this->assertSame(
			[
				'id'            => $id,
				'parent'        => $this->docs['DOC'],
				'menu_order'    => 7,
				'title'         => [
					'rendered' => 'Private: Q&#038;A',
					'raw'      => 'Q&A',
				],
				'status'        => 'private',
				'slug'          => 'q-a',
				'modified'      => mysql_to_rfc3339( get_post( $id )->post_modified ),
				'comment_count' => 0,
				'link'          => get_permalink( $id ),
				'meta'          => [ '_is_vendor_doc' => '0' ],
			],
			$this->docs( 'GET', "/$id" )['data']
		);
	}

	/**
	 * The list: order, counts, search, status and pages.
	 */
	public function test_the_list_holds_root_docs_in_order_with_their_counts() {
		$this->make_doc( 'LATER', 'publish', 0, [ 'menu_order' => 3 ] );
		$this->make_doc( 'FIRST', 'draft', 0, [ 'menu_order' => 0, 'post_title' => '100% first' ] );
		$this->make_doc( 'SECOND', 'publish', 0, [ 'menu_order' => 1, 'post_content' => 'LATER title' ] );

		$response = $this->rest( 'GET', '/wedocs/v1/docs' );
		$rows     = $response->get_data();

		$this->assertSame(
			[ $this->docs['DOC'], $this->docs['FIRST'], $this->docs['SECOND'], $this->docs['LATER'] ],
			wp_list_pluck( $rows, 'id' )
		);
		$this->assertSame( [ 2, 2 ], [ $rows[0]['sections_count'], $rows[0]['articles_count'] ] );
		$this->assertSame( [ 0, 0 ], [ $rows[1]['sections_count'], $rows[1]['articles_count'] ] );
		$this->assertSame( [ '4', '1' ], [ $response->get_headers()['X-WP-Total'], $response->get_headers()['X-WP-TotalPages'] ] );

		// Titles only, and % is a letter like any other.
		$this->assertSame( $this->ids_of( 'LATER' ), $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/docs', [ 'search' => 'later title' ] ) ) );
		$this->assertSame( $this->ids_of( 'FIRST' ), $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/docs', [ 'search' => '0%' ] ) ) );
		$this->assertSame( [], $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/docs', [ 'search' => 'f%st' ] ) ) );

		$this->assertSame( $this->ids_of( 'FIRST' ), $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/docs', [ 'status' => 'draft' ] ) ) );

		// A list narrowed to one status still counts all of a doc's content.
		$published = $this->rest( 'GET', '/wedocs/v1/docs', [ 'status' => 'publish' ] )->get_data();
		$this->assertSame( [ 2, 2 ], [ $published[0]['sections_count'], $published[0]['articles_count'] ] );
	}

	/**
	 * Pages, and the page after the last one.
	 */
	public function test_the_list_is_paged() {
		$this->make_doc( 'B', 'publish', 0, [ 'menu_order' => 1 ] );
		$this->make_doc( 'C', 'publish', 0, [ 'menu_order' => 2 ] );

		$expected = [
			1 => $this->ids_of( 'DOC', 'B' ),
			2 => $this->ids_of( 'C' ),
			3 => [],
		];

		foreach ( $expected as $page => $ids ) {
			$response = $this->rest( 'GET', '/wedocs/v1/docs', [ 'page' => $page, 'per_page' => 2 ] );

			$this->assertSame( $ids, $this->rest_ids( $response ), "page $page" );
			$this->assertSame( [ '3', '2' ], [ $response->get_headers()['X-WP-Total'], $response->get_headers()['X-WP-TotalPages'] ], "page $page" );
		}
	}

	/**
	 * The title filter belongs to one query and must not reach the next.
	 */
	public function test_a_search_does_not_change_later_queries() {
		$this->rest( 'GET', '/wedocs/v1/docs', [ 'search' => 'no such title' ] );

		$this->assertCount( 5, get_posts( [ 'post_type' => 'docs', 'post_status' => 'any', 'numberposts' => -1, 'suppress_filters' => false ] ) );
	}

	/**
	 * The tree: every level, siblings in their order, nothing from Trash.
	 */
	public function test_the_tree_holds_everything_below_a_doc() {
		$this->make_branch( 'NEIGHBOUR' );
		$this->make_doc( 'GONE', 'publish', $this->docs['DOC'] );
		wp_trash_post( $this->docs['GONE'] );

		$tree = $this->docs( 'GET', '/%d/tree' )['data'];

		$this->assertSame(
			[ $this->docs['DOC_S2'], $this->docs['DOC_S1'], $this->docs['DOC_A'], $this->docs['DOC_N'] ],
			wp_list_pluck( $tree, 'id' )
		);
		$this->assertSame(
			[ $this->docs['DOC'], $this->docs['DOC'], $this->docs['DOC_S1'], $this->docs['DOC_A'] ],
			wp_list_pluck( $tree, 'parent' )
		);

		$section = $this->docs( 'GET', '/' . $this->docs['DOC_S1'] . '/tree' )['data'];
		$this->assertSame( [ $this->docs['DOC_A'], $this->docs['DOC_N'] ], wp_list_pluck( $section, 'id' ) );
	}

	/**
	 * A caller with edit rights who cannot read the doc above gets nothing of what is below.
	 */
	public function test_a_doc_under_an_unreadable_doc_is_refused_to_whoever_may_edit_it() {
		$this->make_visibility_tree();
		$this->act_with_caps( [ 'edit_docs', 'edit_others_docs', 'edit_published_docs' ] );

		foreach ( [ 'S_hidden', 'A_hidden' ] as $name ) {
			$this->assertTrue( current_user_can( 'edit_post', $this->docs[ $name ] ) );

			foreach ( [ '', '/tree' ] as $path ) {
				$result = $this->docs( 'GET', '/' . $this->docs[ $name ] . $path );

				$this->assertSame( [ 403, 'rest_forbidden' ], [ $result['status'], $result['code'] ] );
			}
		}

		$this->assertSame( 200, $this->docs( 'GET', '/' . $this->docs['PUB_S'] )['status'] );
	}

	/**
	 * The raw title is for whoever may edit the doc.
	 */
	public function test_the_raw_title_is_left_out_for_a_caller_who_lists_but_cannot_edit() {
		$this->act_with_caps( [ 'manage_categories' ] );

		$rows = $this->rest( 'GET', '/wedocs/v1/docs' )->get_data();

		$this->assertSame( [ $this->docs['DOC'] ], wp_list_pluck( $rows, 'id' ) );
		$this->assertSame( [ 'rendered' => 'DOC title' ], $rows[0]['title'] );
	}

	/**
	 * Create: the values given, a draft when no status is given.
	 */
	public function test_create_stores_what_was_sent() {
		$title  = 'A "quoted" \\backslash & <em>title</em>';
		$result = $this->docs(
			'POST',
			'',
			[
				'title'      => $title,
				'status'     => 'publish',
				'slug'       => 'My Slug',
				'parent'     => $this->docs['DOC_S1'],
				'menu_order' => 4,
			]
		);
		$post   = get_post( $result['data']['id'] );

		$this->assertSame( 201, $result['status'] );
		$this->assertSame( $title, $post->post_title );
		$this->assertSame( $title, $result['data']['title']['raw'] );
		$this->assertSame( [ 'docs', 'publish', 'my-slug', $this->docs['DOC_S1'], 4 ], [ $post->post_type, $post->post_status, $post->post_name, $post->post_parent, $post->menu_order ] );
		$this->assertSame( get_current_user_id(), (int) $post->post_author );

		$this->assertSame( 'draft', $this->docs( 'POST', '', [ 'title' => 'Only a title' ] )['data']['status'] );
	}

	/**
	 * Quick edit: the values sent change, the others stay.
	 */
	public function test_quick_edit_changes_only_what_was_sent() {
		$id = $this->docs['DOC_A'];

		foreach (
			[
				[ [ 'title' => 'New \\ title' ], 'post_title', 'New \\ title' ],
				[ [ 'slug' => 'new-slug' ], 'post_name', 'new-slug' ],
				[ [ 'status' => 'draft' ], 'post_status', 'draft' ],
				[ [ 'parent' => $this->docs['DOC_S2'] ], 'post_parent', $this->docs['DOC_S2'] ],
				[ [ 'parent' => 0 ], 'post_parent', 0 ],
				[ [ 'menu_order' => 9 ], 'menu_order', 9 ],
			] as $case
		) {
			list( $sent, $field, $value ) = $case;

			$before = get_post( $id, ARRAY_A );
			$result = $this->docs( 'POST', "/$id", $sent );
			$after  = get_post( $id, ARRAY_A );

			$this->assertSame( 200, $result['status'], $result['text'] );
			$this->assertSame( $value, $after[ $field ] );

			foreach ( [ $field, 'post_modified', 'post_modified_gmt', 'ancestors' ] as $changed ) {
				unset( $before[ $changed ], $after[ $changed ] );
			}

			$this->assertSame( $before, $after, $field );
		}
	}

	/**
	 * The admin app, the editor of WordPress and add-ons that send what it sends.
	 */
	public function test_a_doc_has_seven_levels_and_no_more() {
		$id = $this->docs['DOC'];

		for ( $level = 1; $level <= 7; $level++ ) {
			$result = $this->docs( 'POST', '', [ 'title' => "Level $level", 'parent' => $id ] );
			$this->assertSame( 201, $result['status'], "level $level: " . $result['text'] );
			$id = $result['data']['id'];
		}

		$refused = [ 400, 'wedocs_too_deep' ];
		$new     = [ 'title' => 'Level 8', 'parent' => $id ];

		$result = $this->docs( 'POST', '', $new );
		$this->assertSame( $refused, [ $result['status'], $result['code'] ] );
		$result = $this->rest_result( $this->rest( 'POST', '/wp/v2/docs', $new ) );
		$this->assertSame( $refused, [ $result['status'], $result['code'] ] );

		// What is in it counts: DOC_A has DOC_N below it, and fits under level 5, but not under level 6.
		$sixth = wp_get_post_parent_id( $id );
		$moved = $this->docs['DOC_A'];

		foreach ( [ '/wedocs/v1/docs', '/wp/v2/docs' ] as $route ) {
			$result = $this->rest_result( $this->rest( 'POST', "$route/$moved", [ 'parent' => $sixth ] ) );
			$this->assertSame( $refused, [ $result['status'], $result['code'] ], $route );
		}

		$this->assertSame( $this->docs['DOC_S1'], get_post( $moved )->post_parent );
		$this->assertSame( 200, $this->docs( 'POST', "/$moved", [ 'parent' => wp_get_post_parent_id( $sixth ) ] )['status'] );
	}

	/**
	 * One from before this rule, or from an import.
	 */
	public function test_a_doc_that_is_too_deep_can_be_edited_and_moved_up() {
		$ids = [ $this->docs['DOC'] ];

		for ( $level = 1; $level <= 9; $level++ ) {
			$ids[] = self::factory()->post->create(
				[
					'post_type'   => 'docs',
					'post_parent' => end( $ids ),
				]
			);
		}

		foreach ( [ '/wedocs/v1/docs', '/wp/v2/docs' ] as $route ) {
			$result = $this->rest_result( $this->rest( 'POST', "$route/{$ids[9]}", [ 'title' => 'Changed', 'parent' => $ids[8] ] ) );
			$this->assertSame( 200, $result['status'], $result['text'] );
		}

		$this->assertSame( 200, $this->docs( 'POST', "/{$ids[9]}", [ 'parent' => $ids[7] ] )['status'] );
	}

	/**
	 * WordPress would answer a loop by moving the doc to the top.
	 */
	public function test_a_doc_cannot_be_moved_under_itself_or_its_own_content() {
		foreach ( [ 'DOC', 'DOC_S1', 'DOC_N' ] as $name ) {
			$result = $this->docs( 'POST', '/%d', [ 'parent' => $this->docs[ $name ] ] );

			$this->assertSame( [ 400, 'wedocs_invalid_parent' ], [ $result['status'], $result['code'] ], $name );
		}

		$this->assertSame( 0, get_post( $this->docs['DOC'] )->post_parent );
	}

	/**
	 * A parent the caller may not edit is no place to put a doc.
	 */
	public function test_a_doc_cannot_be_put_under_a_doc_the_caller_cannot_edit() {
		$this->make_doc( 'LOCKED' );
		$this->make_doc( 'INSIDE', 'publish', $this->docs['LOCKED'] );
		$this->forbid_editing( 'LOCKED' );

		$this->assertSame( 403, $this->docs( 'POST', '', [ 'title' => 'x', 'parent' => $this->docs['LOCKED'] ] )['status'] );
		$this->assertSame( 403, $this->docs( 'POST', '/%d', [ 'parent' => $this->docs['LOCKED'] ] )['status'] );

		// It is there already: a form that sends the parent back is no move.
		$this->assertSame( 200, $this->docs( 'POST', '/' . $this->docs['INSIDE'], [ 'title' => 'x', 'parent' => $this->docs['LOCKED'] ] )['status'] );
	}

	/**
	 * Publishing and making private need the publish capability of docs.
	 */
	public function test_a_caller_without_the_publish_capability_cannot_publish() {
		$this->make_doc( 'MINE', 'draft' );
		$this->act_with_caps( [ 'edit_docs', 'edit_others_docs', 'edit_published_docs' ] );

		foreach ( [ 'publish', 'private' ] as $status ) {
			$this->assertSame( 403, $this->docs( 'POST', '', [ 'title' => 'x', 'status' => $status ] )['status'], $status );
			$this->assertSame( 403, $this->docs( 'POST', '/' . $this->docs['MINE'], [ 'status' => $status ] )['status'], $status );
			$this->assertSame( 403, $this->docs( 'POST', '/status', [ 'ids' => [ $this->docs['DOC'] ], 'status' => $status ] )['status'], $status );
		}

		$this->assertSame( [ 'draft', 'publish' ], $this->statuses( [ $this->docs['MINE'], $this->docs['DOC'] ] ) );

		// The status it has already is no change.
		$this->assertSame( 200, $this->docs( 'POST', '/%d', [ 'title' => 'x', 'status' => 'publish' ] )['status'] );
		$this->assertSame( 201, $this->docs( 'POST', '', [ 'title' => 'x', 'status' => 'pending' ] )['status'] );
	}

	/**
	 * Content from before the vendor flag has none stored. On the board it is
	 * one drag away from a vendor doc, and must not stay public there.
	 */
	public function test_a_section_moved_into_a_vendor_doc_takes_all_its_content_along() {
		$vendor = $this->docs( 'POST', '', [ 'title' => 'Vendor', 'meta' => [ '_is_vendor_doc' => '1' ] ] )['data']['id'];
		$below  = [
			$this->docs['DOC_A'],
			$this->make_doc( 'V_DRAFT', 'draft', $this->docs['DOC_S1'] ),
			$this->make_doc( 'V_TRASH', 'trash', $this->docs['DOC_S1'] ),
			$this->make_doc( 'V_DEEP', 'publish', $this->docs['DOC_A'] ),
		];

		foreach ( [ $this->docs['DOC_S1'], ...$below ] as $id ) {
			delete_post_meta( $id, '_is_vendor_doc' );
		}

		foreach ( [ [ $vendor, '1' ], [ $this->docs['DOC'], '0' ] ] as list( $parent, $flag ) ) {
			$this->assertSame( 200, $this->docs( 'POST', '/' . $this->docs['DOC_S1'], [ 'parent' => $parent ] )['status'] );

			foreach ( $below as $id ) {
				$this->assertSame( $flag, get_post_meta( $id, '_is_vendor_doc', true ), get_the_title( $id ) );
			}
		}
	}

	/**
	 * Invariant 23: the vendor flag needs edit_docs and follows the root doc.
	 */
	public function test_the_vendor_flag_follows_the_root_doc() {
		update_post_meta( $this->docs['DOC'], '_is_vendor_doc', '0' );
		update_post_meta( $this->docs['DOC_S1'], '_is_vendor_doc', '0' );

		$vendor = $this->docs( 'POST', '', [ 'title' => 'Vendor', 'meta' => [ '_is_vendor_doc' => '1' ] ] )['data'];
		$this->assertSame( '1', $vendor['meta']['_is_vendor_doc'] );

		// A new section takes the flag of its doc, whatever was sent.
		$section = $this->docs( 'POST', '', [ 'title' => 'S', 'parent' => $vendor['id'], 'meta' => [ '_is_vendor_doc' => '0' ] ] )['data'];
		$this->assertSame( '1', $section['meta']['_is_vendor_doc'] );

		// A section that moves takes what is below it along.
		$moved = $this->docs( 'POST', '/' . $this->docs['DOC_S1'], [ 'parent' => $section['id'] ] )['data'];
		$this->assertSame( '1', $moved['meta']['_is_vendor_doc'] );
		$this->assertSame( '1', get_post_meta( $this->docs['DOC_A'], '_is_vendor_doc', true ) );

		$back = $this->docs( 'POST', '/' . $this->docs['DOC_S1'], [ 'parent' => $this->docs['DOC'] ] )['data'];
		$this->assertSame( '0', $back['meta']['_is_vendor_doc'] );

		// And the switch of the row menu.
		$this->assertSame( '1', $this->docs( 'POST', '/%d', [ 'meta' => [ '_is_vendor_doc' => '1' ] ] )['data']['meta']['_is_vendor_doc'] );
		$this->assertSame( '1', get_post_meta( $this->docs['DOC_A'], '_is_vendor_doc', true ) );
	}

	/**
	 * Without edit_docs the flag stays, also for whoever may edit this one doc.
	 */
	public function test_the_vendor_flag_needs_edit_docs() {
		$id = $this->docs['DOC'];
		$this->act_as( 'subscriber' );

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) use ( $id ) {
				return 'edit_post' === $cap && (int) $args[0] === $id ? [ 'read' ] : $caps;
			},
			10,
			4
		);

		$this->assertSame( 200, $this->docs( 'POST', '/%d', [ 'title' => 'x' ] )['status'] );
		$this->assertSame( 403, $this->docs( 'POST', '/%d', [ 'meta' => [ '_is_vendor_doc' => '1' ] ] )['status'] );
		$this->assertSame( '0', get_post_meta( $id, '_is_vendor_doc', true ) );
	}

	/**
	 * A move sends every doc of the site: one that keeps its place was not changed today.
	 */
	public function test_reorder_saves_only_what_changes_its_place() {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$ids = [];

		foreach ( [ 0, 1, 2 ] as $place ) {
			$ids[] = self::factory()->post->create( [ 'post_type' => 'docs', 'menu_order' => $place ] );
		}

		$saved = [];
		add_action(
			'save_post_docs',
			static function ( $id ) use ( &$saved ) {
				$saved[] = $id;
			}
		);

		$request = new WP_REST_Request( 'POST', '/wedocs/v1/docs/order' );
		$request->set_body_params( [ 'ids' => [ $ids[0], $ids[2], $ids[1] ] ] );
		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [ $ids[0], $ids[2], $ids[1] ], $response->get_data()['updated'] );
		$this->assertSame( [ $ids[2], $ids[1] ], $saved );
		$this->assertSame( [ 0, 2, 1 ], array_map( static fn( $id ) => get_post( $id )->menu_order, $ids ) );
	}

	/**
	 * Reorder: the place in the list, from the offset of the page.
	 */
	public function test_reorder_writes_the_place_in_the_list() {
		$ids = [ $this->docs['DOC_S1'], $this->docs['DOC_S2'] ];

		$this->assertSame( [ 'updated' => $ids ], $this->docs( 'POST', '/order', [ 'ids' => $ids ] )['data'] );
		$this->assertSame( [ 0, 1 ], [ get_post( $ids[0] )->menu_order, get_post( $ids[1] )->menu_order ] );

		$this->docs( 'POST', '/order', [ 'ids' => array_reverse( $ids ), 'offset' => 20 ] );
		$this->assertSame( [ 21, 20 ], [ get_post( $ids[0] )->menu_order, get_post( $ids[1] )->menu_order ] );
	}

	/**
	 * What another window has done since the docs were loaded here.
	 *
	 * @return array[] What was done, the status both routes answer.
	 */
	public function data_changes_since() {
		return [
			'nothing'                 => [ '', 200 ],
			'the order was changed'   => [ 'order', 409 ],
			'a section was moved out' => [ 'move', 409 ],
			'a section was trashed'   => [ 'trash', 409 ],
			'a section was added'     => [ 'add', 200 ],
		];
	}

	/**
	 * A window that is out of date moves nothing, on either route.
	 *
	 * @dataProvider data_changes_since
	 *
	 * @param string $change What was done.
	 * @param int    $status Status.
	 */
	public function test_a_move_in_a_list_that_is_out_of_date_is_refused( $change, $status ) {
		$this->make_branch( 'TO' );

		$doc  = $this->docs['DOC'];
		$to   = $this->docs['TO'];
		$one  = $this->docs['DOC_S1'];
		$two  = $this->docs['DOC_S2'];
		$seen = [
			'parent' => $doc,
			'ids'    => [ $two, $one ],
		];

		switch ( $change ) {
			case 'order':
				$this->docs( 'POST', '/order', [ 'ids' => [ $one, $two ] ] );
				break;
			case 'move':
				$this->docs( 'POST', "/$two", [ 'parent' => $to ] );
				break;
			case 'trash':
				$this->docs( 'DELETE', "/$two" );
				break;
			case 'add':
				$this->make_doc( 'NEW', 'publish', $doc, [ 'menu_order' => 1 ] );
				break;
		}

		$moves = [
			[ '/order', [ 'ids' => [ $one, $two ], 'seen' => [ $seen ] ] ],
			[
				"/$one",
				[
					'parent' => $to,
					// Out of date in the second place counts as well.
					'seen'   => [
						[
							'parent' => $to,
							'ids'    => [ $this->docs['TO_S2'], $this->docs['TO_S1'] ],
						],
						$seen,
					],
				],
			],
		];

		foreach ( $moves as list( $path, $params ) ) {
			// Each from the same start.
			if ( 200 === $status ) {
				wp_update_post( [ 'ID' => $one, 'menu_order' => 2 ] );
				wp_update_post( [ 'ID' => $two, 'menu_order' => 1 ] );
			}

			$before = $this->stored();
			$result = $this->docs( 'POST', $path, $params );

			$this->assertSame( $status, $result['status'], $path . $result['text'] );

			if ( 409 === $status ) {
				$this->assertSame( 'wedocs_docs_changed', $result['code'] );
				$this->assertSame( $before, $this->stored(), $path );
			} else {
				$this->assertNotSame( $before, $this->stored(), $path );
			}
		}
	}

	/**
	 * Invariant 26: a page and a locked doc in the list keep their order, the others get theirs.
	 */
	public function test_reorder_skips_what_the_caller_cannot_edit() {
		$page = self::factory()->post->create( [ 'post_type' => 'page', 'menu_order' => 7 ] );
		$this->make_doc( 'LOCKED', 'publish', 0, [ 'menu_order' => 8 ] );
		$this->forbid_editing( 'LOCKED' );

		$result = $this->docs( 'POST', '/order', [ 'ids' => [ $page, $this->docs['LOCKED'], $this->docs['DOC'] ] ] );

		$this->assertSame( [ 'updated' => [ $this->docs['DOC'] ] ], $result['data'] );
		$this->assertSame( [ 'page', 7, 8, 2 ], [ get_post_type( $page ), get_post( $page )->menu_order, get_post( $this->docs['LOCKED'] )->menu_order, get_post( $this->docs['DOC'] )->menu_order ] );
	}

	/**
	 * Invariants 26 and 27: a user who may edit these docs, and even publish,
	 * still needs edit_docs. weDocs Pro lets a role into one doc that way.
	 */
	public function test_order_and_status_need_edit_docs() {
		$this->act_with_caps( [ 'edit_others_docs', 'edit_published_docs', 'publish_docs' ] );
		$this->assertTrue( current_user_can( 'edit_post', $this->docs['DOC'] ) );

		$before = $this->stored();

		foreach ( [ [ '/order', [ 'offset' => 5 ] ], [ '/status', [ 'status' => 'private' ] ] ] as list( $path, $params ) ) {
			$result = $this->docs( 'POST', $path, $params + [ 'ids' => [ $this->docs['DOC'] ] ] );

			$this->assertSame( [ 403, 'wedocs_permission_failure' ], [ $result['status'], $result['code'] ], $path );
		}

		$this->assertSame( $before, $this->stored() );
	}

	/**
	 * Invariant 27: everything below follows; drafts and locked articles do not.
	 */
	public function test_a_status_change_reaches_everything_below() {
		$ids = [ $this->docs['DOC'], $this->docs['DOC_S1'], $this->docs['DOC_S2'], $this->docs['DOC_A'], $this->docs['DOC_N'] ];

		$result = $this->docs( 'POST', '/status', [ 'ids' => [ $this->docs['DOC'] ], 'status' => 'private' ] );

		$this->assertSame( [ $ids[0], $ids[1], $ids[3], $ids[4] ], $result['data']['updated'] );
		$this->assertSame( [ 'private', 'private', 'draft', 'private', 'private' ], $this->statuses( $ids ) );

		$this->forbid_editing( 'DOC_A' );
		$this->docs( 'POST', '/status', [ 'ids' => [ $this->docs['DOC'] ], 'status' => 'publish' ] );

		$this->assertSame( [ 'publish', 'publish', 'draft', 'private', 'publish' ], $this->statuses( $ids ) );
	}

	/**
	 * A locked doc named in the request does not open what is below it.
	 */
	public function test_a_status_change_does_not_start_from_a_doc_the_caller_cannot_edit() {
		$this->make_doc( 'OPEN' );
		$this->forbid_editing( 'DOC' );

		$result = $this->docs( 'POST', '/status', [ 'ids' => [ $this->docs['DOC'], $this->docs['OPEN'] ], 'status' => 'private' ] );

		$this->assertSame( [ 'updated' => [ $this->docs['OPEN'] ] ], $result['data'] );
		$this->assertSame( 'publish', get_post_status( $this->docs['DOC_S1'] ) );
	}

	/**
	 * Trash, restore and delete, with the content below and nothing else.
	 */
	public function test_trash_restore_and_delete_take_the_docs_below_along() {
		$ids   = [ $this->docs['DOC'], $this->docs['DOC_S1'], $this->docs['DOC_S2'], $this->docs['DOC_A'], $this->docs['DOC_N'] ];
		$was   = $this->statuses( $ids );
		$page  = self::factory()->post->create( [ 'post_type' => 'page', 'post_parent' => $this->docs['DOC'] ] );
		$image = self::factory()->attachment->create( [ 'post_parent' => $this->docs['DOC_S1'] ] );

		$trashed = $this->docs( 'DELETE', '/%d' );
		$this->assertSame( [ 200, $this->docs['DOC'], 'trash' ], [ $trashed['status'], $trashed['data']['id'], $trashed['data']['status'] ] );
		$this->assertSame( array_fill( 0, 5, 'trash' ), $this->statuses( $ids ) );

		// The Trash list shows the doc once, not its sections, and counts them.
		$list = $this->docs( 'GET', '', [ 'status' => 'trash' ] )['data'];
		$this->assertSame( [ $this->docs['DOC'] ], wp_list_pluck( $list, 'id' ) );
		$this->assertSame( [ 2, 2 ], [ $list[0]['sections_count'], $list[0]['articles_count'] ] );

		wp_untrash_post( $this->docs['DOC'] );
		$restored = $this->docs( 'GET', '/%d' );
		$this->assertSame( [ 200, 'publish', 'doc-title' ], [ $restored['status'], $restored['data']['status'], $restored['data']['slug'] ] );
		$this->assertSame( $was, $this->statuses( $ids ) );
		$this->assertSame( [], $this->docs( 'GET', '', [ 'status' => 'trash' ] )['data'] );

		$this->assertSame( [ 'deleted' => true, 'id' => $this->docs['DOC'] ], $this->docs( 'DELETE', '/%d', [ 'force' => true ] )['data'] );
		$this->assertSame( array_fill( 0, 5, false ), $this->statuses( $ids ) );
		$this->assertSame( [ 'publish', 'inherit' ], [ get_post( $page )->post_status, get_post( $image )->post_status ] );
	}

	/**
	 * A doc in Trash is deleted with what went there with it.
	 */
	public function test_a_trashed_doc_can_be_deleted_for_good() {
		$ids = $this->make_branch( 'OLD' );
		wp_trash_post( $ids[0] );

		$this->assertSame( 200, $this->docs( 'DELETE', "/$ids[0]", [ 'force' => true ] )['status'] );
		$this->assertSame( array_fill( 0, 5, false ), $this->statuses( $ids ) );
	}

	/**
	 * A section trashed by itself is in the Trash list, and does not come back with its doc.
	 */
	public function test_a_section_trashed_by_itself_is_restored_by_itself() {
		$section = $this->docs['DOC_S1'];

		$this->docs( 'DELETE', "/$section" );
		$this->docs( 'DELETE', '/%d' );

		$this->assertSame( $this->ids_of( 'DOC', 'DOC_S1' ), $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/docs', [ 'status' => 'trash' ] ) ) );

		wp_untrash_post( $this->docs['DOC'] );
		$this->assertSame( 'trash', get_post_status( $section ) );
		wp_untrash_post( $section );
		$this->assertSame( [ 'publish', 'publish' ], $this->statuses( [ $section, $this->docs['DOC_A'] ] ) );
	}

	/**
	 * Invariant 24: one locked article below keeps the whole branch where it is, in Trash too.
	 */
	public function test_a_doc_with_an_article_the_caller_cannot_edit_is_not_trashed_or_deleted() {
		$this->forbid_editing( 'DOC_N' );

		$requests = [
			[ 'DELETE', '/%d', [] ],
			[ 'DELETE', '/%d', [ 'force' => true ] ],
		];

		foreach ( [ 'live', 'in Trash' ] as $place ) {
			if ( 'in Trash' === $place ) {
				wp_trash_post( $this->docs['DOC'] );
			}

			$before = $this->stored();

			foreach ( $requests as $request ) {
				$result = $this->docs( ...$request );

				$this->assertSame( [ 403, 'wedocs_permission_failure' ], [ $result['status'], $result['code'] ], $place );
				$this->assertSame( $before, $this->stored(), $place );
			}
		}
	}

	/**
	 * A database failure is answered without what the database said.
	 */
	public function test_a_failed_save_is_a_500_without_the_database_message() {
		add_filter( 'wp_insert_post_empty_content', '__return_true' );

		foreach ( [ '', '/%d' ] as $path ) {
			$result = $this->docs( 'POST', $path, [ 'title' => 'x' ] );

			$this->assertSame( [ 500, 'wedocs_doc_not_saved' ], [ $result['status'], $result['code'] ] );
		}
	}

	/**
	 * Something else on the site refuses to trash or delete.
	 */
	public function test_a_refused_trash_or_delete_is_an_error() {
		add_filter( 'pre_trash_post', '__return_false' );
		add_filter( 'pre_delete_post', '__return_false' );

		$this->assertSame( [ 500, 'wedocs_doc_not_trashed' ], array_slice( array_values( $this->docs( 'DELETE', '/%d' ) ), 0, 2 ) );
		$this->assertSame( [ 500, 'wedocs_doc_not_deleted' ], array_slice( array_values( $this->docs( 'DELETE', '/%d', [ 'force' => true ] ) ), 0, 2 ) );
	}
}
