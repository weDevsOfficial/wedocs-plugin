<?php
/**
 * GET /wedocs/v1/docs/board: every doc with its sections and articles.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-docs-api-testcase.php';

/**
 * What the board of the admin app reads, and who gets how much of it.
 */
class WeDocs_Docs_Rest_Board_Test extends WeDocs_Docs_Api_TestCase {

	/**
	 * Ask for the board.
	 *
	 * @param array $params Parameters.
	 *
	 * @return array{status:int, code:string, data:mixed, text:string}
	 */
	private function board( $params = [] ) {
		return $this->rest_result( $this->rest( 'GET', '/wedocs/v1/docs/board', $params ) );
	}

	/**
	 * Sections by position and nested articles in reading order.
	 */
	public function test_sections_and_articles_come_in_reading_order() {
		$this->act_as( 'editor' );
		$root = $this->make_doc( 'ROOT', 'publish', 0, [ 'post_title' => 'Tom &amp; <b>Ann</b>' ] );
		$late = $this->make_doc( 'LATE', 'draft', $root, [ 'menu_order' => 2 ] );
		$soon = $this->make_doc( 'SOON', 'publish', $root, [ 'menu_order' => 1 ] );
		$b    = $this->make_doc( 'B', 'publish', $soon, [ 'menu_order' => 2 ] );
		$a    = $this->make_doc( 'A', 'private', $soon, [ 'menu_order' => 1 ] );
		$a1   = $this->make_doc( 'A1', 'publish', $a );
		$gone = $this->make_doc( 'GONE', 'trash', $soon );

		$board = $this->board();
		$doc   = $board['data'][0];

		$this->assertSame( 200, $board['status'] );
		$this->assertSame( [ $root ], array_column( $board['data'], 'id' ) );
		$this->assertSame( 'Tom & Ann', $doc['title'] );
		$this->assertSame( [ $soon, $late ], array_column( $doc['sections'], 'id' ) );
		$this->assertSame( [ $a, $a1, $b ], array_column( $doc['sections'][0]['articles'], 'id' ) );
		$this->assertSame( 'draft', $doc['sections'][1]['status'] );
		$this->assertSame( [], $doc['sections'][1]['articles'] );
		$this->assertSame( admin_url( "post.php?post=$soon&action=edit" ), $doc['sections'][0]['edit_url'] );
		$this->assertSame( get_post( $soon )->post_modified_gmt, gmdate( 'Y-m-d H:i:s', strtotime( $doc['sections'][0]['modified'] ) ) );
		$this->assertStringEndsWith( 'Z', $doc['sections'][0]['modified'] );
		$this->assertStringNotContainsString( "\"id\":$gone,", $board['text'] );
	}

	/**
	 * Every role, on a doc of somebody else.
	 *
	 * @return array[] Role, status, whether the sections come too.
	 */
	public function data_roles() {
		return [
			'visitor'       => [ 'guest', 401, false ],
			'subscriber'    => [ 'subscriber', 403, false ],
			'author'        => [ 'author', 403, false ],
			'editor'        => [ 'editor', 200, true ],
			'administrator' => [ 'administrator', 200, true ],
		];
	}

	/**
	 * A role sees inside the docs it may edit, and only those.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role     Role.
	 * @param int    $status   Expected status.
	 * @param bool   $sections Whether the sections come too.
	 */
	public function test_who_sees_the_board( $role, $status, $sections ) {
		$this->act_as( 'editor' );
		$this->make_doc( 'ROOT' );
		$this->make_doc( 'SECRET', 'private', $this->docs['ROOT'], [ 'post_title' => 'Secret section' ] );
		$this->act_as( $role );

		$list  = $this->rest_result( $this->rest( 'GET', '/wedocs/v1/docs' ) );
		$board = $this->board();

		$this->assertSame( $status, $board['status'] );
		$this->assertSame( $list['status'], $board['status'], 'The list and the board have the same door.' );
		$this->assertSame( $sections, false !== strpos( $board['text'], 'Secret section' ) );

	}

	/**
	 * Somebody who may list the docs but not edit this one.
	 */
	public function test_a_doc_the_caller_cannot_edit_comes_closed() {
		$this->act_as( 'editor' );
		$this->make_doc( 'OPEN' );
		$this->make_doc( 'OPEN_S', 'publish', $this->docs['OPEN'] );
		$this->make_doc( 'SHUT', 'publish', 0, [ 'menu_order' => 1 ] );
		$this->make_doc( 'SHUT_S', 'private', $this->docs['SHUT'], [ 'post_title' => 'Secret section' ] );
		$this->forbid_editing( 'SHUT', 'OPEN_S' );

		$board = $this->board();

		$this->assertSame( [ $this->docs['OPEN_S'] ], array_column( $board['data'][0]['sections'], 'id' ) );
		$this->assertNull( $board['data'][0]['sections'][0]['edit_url'] );
		$this->assertSame( [], $board['data'][1]['sections'] );
		$this->assertNull( $board['data'][1]['edit_url'] );
		$this->assertStringNotContainsString( 'Secret section', $board['text'] );
	}

	/**
	 * The last editor is a name and a picture, nothing else about the person.
	 */
	public function test_the_last_editor_shows_no_login_and_no_address() {
		$editor = self::factory()->user->create_and_get( [ 'role' => 'editor', 'user_login' => 'login_of_e', 'user_email' => 'e@example.test', 'display_name' => 'Name of E' ] );
		$root   = $this->make_doc( 'ROOT' );
		$byline = $this->make_doc( 'S1', 'publish', $root, [ 'post_author' => $editor->ID ] );
		$edited = $this->make_doc( 'S2', 'publish', $root, [ 'menu_order' => 1 ] );
		$nobody = $this->make_doc( 'S3', 'publish', $root, [ 'menu_order' => 2, 'post_author' => 0 ] );

		update_post_meta( $edited, '_edit_last', $editor->ID );
		delete_post_meta( $byline, '_edit_last' );
		delete_post_meta( $nobody, '_edit_last' );
		wp_update_post( [ 'ID' => $nobody, 'post_author' => 0 ] );
		$this->act_as( 'editor' );

		$board    = $this->board();
		$sections = $board['data'][0]['sections'];

		$this->assertSame( 'Name of E', $sections[0]['editor']['name'] );
		$this->assertSame( 'Name of E', $sections[1]['editor']['name'] );
		$this->assertSame( [ 'name', 'avatar_url' ], array_keys( $sections[1]['editor'] ) );
		$this->assertStringNotContainsString( 'login_of_e', $board['text'] );
		$this->assertStringNotContainsString( 'e@example.test', $board['text'] );

		update_option( 'show_avatars', 0 );
		$this->assertSame( '', $this->board()['data'][0]['sections'][0]['editor']['avatar_url'] );
	}

	/**
	 * Pages hold whole docs, and wrong numbers are refused.
	 */
	public function test_pages() {
		$this->act_as( 'editor' );

		foreach ( [ 'R0', 'R1', 'R2' ] as $order => $name ) {
			$this->make_doc( $name, 'publish', 0, [ 'menu_order' => $order ] );
		}

		$response = $this->rest( 'GET', '/wedocs/v1/docs/board', [ 'per_page' => 2, 'page' => 2 ] );

		$this->assertSame( [ $this->docs['R2'] ], array_column( $response->get_data(), 'id' ) );
		$this->assertSame( '3', $response->get_headers()['X-WP-Total'] );

		foreach ( [ [ 'per_page' => 0 ], [ 'per_page' => 101 ], [ 'page' => 0 ], [ 'page' => [ 1 ] ] ] as $params ) {
			$this->assertSame( 400, $this->board( $params )['status'], wp_json_encode( $params ) );
		}
	}

	/**
	 * A draft section can be closed to who may edit the doc it is in, as weDocs
	 * Pro does for one that is kept for administrators.
	 */
	public function test_a_section_the_user_may_not_read_is_left_out_with_what_is_in_it() {
		$this->act_as( 'editor' );
		$root   = $this->make_doc( 'ROOT' );
		$open   = $this->make_doc( 'OPEN', 'draft', $root );
		$closed = $this->make_doc( 'CLOSED', 'draft', $root, [ 'post_author' => $this->user_id( 'administrator' ) ] );
		$this->make_doc( 'BELOW', 'publish', $closed );
		// Everybody reads a published one on the site.
		$public = $this->make_doc( 'PUBLIC', 'publish', $root );
		$this->forbid_editing( 'CLOSED', 'PUBLIC' );

		$board = $this->board();
		$tree  = $this->rest_result( $this->rest( 'GET', "/wedocs/v1/docs/$root/tree" ) );

		$this->assertSame( [ $open, $public ], array_column( $board['data'][0]['sections'], 'id' ) );
		$this->assertSame( [ $open, $public ], array_column( $tree['data'], 'id' ) );

		foreach ( [ 'CLOSED', 'BELOW' ] as $name ) {
			$this->assertStringNotContainsString( "$name title", $board['text'] . $tree['text'] );
		}
	}
}
