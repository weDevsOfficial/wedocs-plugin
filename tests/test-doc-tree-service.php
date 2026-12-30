<?php
/**
 * The doc store and the tree service, without REST in between.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-docs-api-testcase.php';

use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Services\DocTree;
use WeDevs\WeDocs\Stores\DocStore;

/**
 * Reading the tree, and the functions of includes/functions.php that answer from it.
 */
class WeDocs_Doc_Tree_Service_Test extends WeDocs_Docs_Api_TestCase {

	/**
	 * Doc store.
	 *
	 * @var DocStore
	 */
	private $store;

	/**
	 * Tree service.
	 *
	 * @var DocTree
	 */
	private $tree;

	/**
	 * Two branches of docs.
	 */
	public function set_up() {
		parent::set_up();

		$this->store = wedocs_get_container()->get( DocStore::class );
		$this->tree  = wedocs_get_container()->get( DocTree::class );

		$this->make_branch( 'ONE' );
		$this->make_branch( 'TWO' );
	}

	/**
	 * Make two docs each other's parent, as an import or a direct database write can.
	 *
	 * @return int[]
	 */
	private function make_loop() {
		global $wpdb;

		$a = $this->make_doc( 'LOOP_A' );
		$b = $this->make_doc( 'LOOP_B', 'publish', $a );

		$wpdb->update( $wpdb->posts, [ 'post_parent' => $b ], [ 'ID' => $a ] );
		clean_post_cache( $a );

		return [ $a, $b ];
	}

	public function test_find_answers_docs_only() {
		$GLOBALS['post'] = get_post( $this->docs['ONE'] );

		$this->assertSame( $this->docs['ONE'], $this->store->find( $this->docs['ONE'] )->get_id() );
		$this->assertNull( $this->store->find( self::factory()->post->create() ) );
		$this->assertNull( $this->store->find( 99999999 ) );
		$this->assertNull( $this->store->find( 0 ), 'Not the global post.' );
		$this->assertNull( $this->store->find( -1 ) );
	}

	public function test_a_model_carries_no_content() {
		$doc = $this->store->find( $this->docs['ONE'] );

		$this->assertStringNotContainsString( 'ONE_BODY', wp_json_encode( $doc->get_data() ) );
		$this->assertSame( 'ONE title', $doc->get_title() );
		$this->assertNull( $doc->get_prop( 'content' ) );
	}

	public function test_descendants_are_the_ones_of_the_old_helper() {
		$this->make_doc( 'ONE_GONE', 'trash', $this->docs['ONE'] );

		foreach ( [ 'ONE', 'ONE_S1', 'ONE_N' ] as $name ) {
			$this->assertEqualsCanonicalizing( wedocs_get_doc_descendant_ids( $this->docs[ $name ] ), $this->store->descendant_ids( [ $this->docs[ $name ] ] ), $name );
		}

		$this->assertSame( [], $this->store->descendant_ids( [] ) );
		$this->assertCount( 8, $this->store->descendant_ids( [ $this->docs['ONE'], $this->docs['TWO'] ] ) );
	}

	public function test_a_loop_in_the_data_does_not_hang_a_walk() {
		list( $a, $b ) = $this->make_loop();

		$this->assertEqualsCanonicalizing( [ $a, $b ], $this->store->descendant_ids( [ $a ] ) );
		$this->assertSame( [ $a => [ 'sections' => 1, 'articles' => 0 ] ], $this->store->descendant_counts( [ $a ], [ 'publish' ] ) );
		$this->assertSame( 0, $this->tree->root_id( $a ) );
		$this->assertSame( [ 'next' => null, 'prev' => null ], $this->tree->neighbours( $a ) );
	}

	public function test_counts() {
		$counts = $this->store->descendant_counts( [ $this->docs['ONE'], $this->docs['TWO_S1'], $this->docs['TWO_N'] ], Doc::LISTED_STATUSES );

		$this->assertSame( [ 'sections' => 2, 'articles' => 2 ], $counts[ $this->docs['ONE'] ] );
		$this->assertSame( [ 'sections' => 1, 'articles' => 1 ], $counts[ $this->docs['TWO_S1'] ] );
		$this->assertSame( [ 'sections' => 0, 'articles' => 0 ], $counts[ $this->docs['TWO_N'] ] );
		$this->assertSame( [ 'sections' => 1, 'articles' => 1 ], $this->store->descendant_counts( [ $this->docs['ONE'] ], [ 'publish' ] )[ $this->docs['ONE'] ] );
		$this->assertSame( [], $this->store->descendant_counts( [], [ 'publish' ] ) );
	}

	public function test_a_partial_model_changes_only_what_it_carries() {
		$before = get_post( $this->docs['ONE_A'] );

		$this->store->update( new Doc( $this->docs['ONE_A'], [ 'menu_order' => 5 ] ) );

		$after = get_post( $this->docs['ONE_A'] );

		$this->assertSame( 5, $after->menu_order );
		$this->assertSame(
			[ $before->post_title, $before->post_content, $before->post_status, $before->post_parent, $before->post_name ],
			[ $after->post_title, $after->post_content, $after->post_status, $after->post_parent, $after->post_name ]
		);
	}

	/**
	 * The functions are for themes and other plugins; the service answers.
	 */
	public function test_root_ids() {
		$orphan = $this->make_doc( 'ORPHAN', 'publish', 99999999 );
		$roots  = [
			$this->docs['ONE']    => $this->docs['ONE'],
			$this->docs['ONE_S1'] => $this->docs['ONE'],
			$this->docs['ONE_N']  => $this->docs['ONE'],
			$orphan               => $this->tree->root_id( $orphan ),
		];

		foreach ( $roots as $id => $root ) {
			$this->assertSame( $root, $this->tree->root_id( $id ) );
			$this->assertSame( $root, wedocs_get_doc_root_id( (string) $id ) );
		}

		$GLOBALS['post'] = get_post( $this->docs['ONE_S1'] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertSame( 0, wedocs_get_doc_root_id( 0 ), 'Not that of the global post.' );
	}

	/**
	 * As in the sidebar: by position, equal ones by title, and what is below a doc right after it.
	 */
	public function test_the_reading_order_is_the_one_of_the_sidebar() {
		$this->make_doc( 'ONE_Z', 'publish', $this->docs['ONE'], [ 'post_title' => 'aaa' ] );
		$this->make_doc( 'ONE_Y', 'publish', $this->docs['ONE'], [ 'post_title' => 'AAB' ] );
		$this->make_doc( 'ONE_B', 'publish', $this->docs['ONE_S1'], [ 'menu_order' => 3 ] );

		$ids = static fn( $posts ) => array_map( 'intval', wp_list_pluck( $posts, 'ID' ) );

		foreach ( [
			'ONE'    => [ 'ONE', 'ONE_Z', 'ONE_Y', 'ONE_S1', 'ONE_A', 'ONE_B' ],
			'ONE_S1' => [ 'ONE_S1', 'ONE_A', 'ONE_B' ],
		] as $root => $names ) {
			$order    = wedocs_get_doc_tree_order( $this->docs[ $root ] );
			$expected = array_map( fn( $name ) => $this->docs[ $name ], $names );

			$this->assertSame( $expected, $ids( $order ), $root );
			$this->assertSame( get_post( $expected[1] )->post_title, $order[1]->post_title );
		}

		$this->assertSame( [], wedocs_get_doc_tree_order( 0 ) );
		$this->assertSame( [], wedocs_get_doc_tree_order( 99999999 ) );
	}

	public function test_the_doc_before_and_after_another_one() {
		$this->make_doc( 'ONE_B', 'publish', $this->docs['ONE_S1'], [ 'menu_order' => 3 ] );
		$this->docs['PAGE'] = self::factory()->post->create( [ 'post_type' => 'page' ] );

		foreach ( [
			'ONE'    => [ 'ONE_S1', null ],
			'ONE_S1' => [ 'ONE_A', 'ONE' ],
			'ONE_A'  => [ 'ONE_B', 'ONE_S1' ],
			'ONE_B'  => [ null, 'ONE_A' ],
			'PAGE'   => [ null, null ],
		] as $name => $around ) {
			$found = wedocs_get_doc_navigation_posts( get_post( $this->docs[ $name ] ) );

			$this->assertSame( [ 'next', 'prev' ], array_keys( $found ) );
			$this->assertSame( array_map( fn( $next ) => $next ? $this->docs[ $next ] : null, $around ), array_map( static fn( $post ) => $post ? (int) $post->ID : null, array_values( $found ) ), $name );
		}

		$this->assertSame( [ 'next' => null, 'prev' => null ], wedocs_get_doc_navigation_posts( null ) );
	}

	/**
	 * Who may delete a doc must be asked about everything in it, vendor docs too.
	 */
	public function test_what_is_below_a_doc_holds_vendor_docs_for_everybody() {
		update_post_meta( $this->docs['ONE_S1'], '_is_vendor_doc', '1' );
		$this->act_as( 'subscriber' );

		$below = wedocs_get_doc_descendant_ids( $this->docs['ONE'] );

		$this->assertContains( $this->docs['ONE_S1'], $below );
		$this->assertContains( $this->docs['ONE_A'], $below );
	}
}
