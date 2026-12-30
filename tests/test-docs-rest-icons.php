<?php
/**
 * The icon of a doc or a section on wedocs/v1, and the list to choose from.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-docs-api-testcase.php';

/**
 * Who may give a doc which icon, and where it shows. An unknown name is a case of
 * WeDocs_Docs_Rest_Routes_Test::data_bad_input().
 */
class WeDocs_Docs_Rest_Icons_Test extends WeDocs_Docs_Api_TestCase {

	/**
	 * One branch of docs.
	 */
	public function set_up() {
		parent::set_up();

		$this->act_as( 'editor' );
		$this->make_branch( 'DOC' );
	}

	/**
	 * Save values of a doc.
	 *
	 * @param string $name   Fixture name.
	 * @param array  $values Values.
	 *
	 * @return int Status.
	 */
	private function save( $name, $values ) {
		return $this->rest_result( $this->rest( 'POST', '/wedocs/v1/docs/' . $this->docs[ $name ], $values ) )['status'];
	}

	/**
	 * The icons of DOC and its first section, as the board answers them.
	 *
	 * @return string[]
	 */
	private function on_the_board() {
		$doc = $this->rest_result( $this->rest( 'GET', '/wedocs/v1/docs/board' ) )['data'][0];

		return [ $doc['icon'], $doc['sections'][0]['icon'] ];
	}

	/**
	 * Saved, kept by another edit, and removed.
	 */
	public function test_an_icon_is_saved_and_removed() {
		$this->assertSame( [ '', '' ], $this->on_the_board() );

		$this->assertSame( 200, $this->save( 'DOC', [ 'icon' => 'rocket' ] ) );
		$this->assertSame( 200, $this->save( 'DOC_S2', [ 'icon' => 'credit-card' ] ) );
		$this->assertSame( 200, $this->save( 'DOC', [ 'title' => 'New title' ] ) );
		$this->assertSame( [ 'rocket', 'credit-card' ], $this->on_the_board() );

		$this->assertSame( 200, $this->save( 'DOC', [ 'icon' => '' ] ) );
		$this->assertSame( [ '', 'credit-card' ], $this->on_the_board() );
	}

	/**
	 * Whoever may not edit the doc changes no icon.
	 */
	public function test_who_may_not_edit_the_doc_is_refused() {
		$this->save( 'DOC', [ 'icon' => 'rocket' ] );
		$before = $this->stored();

		foreach ( [ 'guest' => 401, 'subscriber' => 403, 'author' => 403 ] as $role => $status ) {
			$this->act_as( $role );
			$this->assertSame( $status, $this->save( 'DOC', [ 'icon' => 'map' ] ), $role );
		}

		// Somebody who edits docs, but not this one.
		$this->act_as( 'editor' );
		$this->forbid_editing( 'DOC' );
		$this->assertSame( 403, $this->save( 'DOC', [ 'icon' => 'map' ] ) );
		$this->assertSame( $before, $this->stored() );
	}

	/**
	 * The list is for whoever sees the docs in the admin app.
	 */
	public function test_who_gets_the_list() {
		foreach ( [ 'guest' => 401, 'subscriber' => 403, 'editor' => 200 ] as $role => $status ) {
			$this->act_as( $role );
			$answer = $this->rest_result( $this->rest( 'GET', '/wedocs/v1/icons' ) );
			$this->assertSame( $status, $answer['status'], $role );
		}

		$this->assertSame( [ 'name', 'words', 'shapes' ], array_keys( $answer['data'][0] ) );
		// Whom an add-on lets into the list of docs sees its icons too.
		add_filter( 'wedocs_user_can_list_docs', '__return_true' );
		$this->act_as( 'subscriber' );
		$this->assertSame( 200, $this->rest_result( $this->rest( 'GET', '/wedocs/v1/icons' ) )['status'] );
		$this->assertContains( 'rocket', array_column( $answer['data'], 'name' ) );
		// The admin app draws no other tag.
		$tags = array_unique( array_merge( ...array_map( static fn( $icon ) => array_column( $icon['shapes'], 0 ), $answer['data'] ) ) );
		$this->assertSame( [], array_diff( $tags, [ 'path', 'circle', 'rect', 'line', 'polyline', 'ellipse' ] ) );
	}
}
