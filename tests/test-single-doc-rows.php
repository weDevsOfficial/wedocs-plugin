<?php

/**
 * What is below a doc, as rows on its page: templates/doc-children.php.
 */
class WeDocs_Single_Doc_Rows_Test extends WP_UnitTestCase {

	private function make( $title, $parent = 0, array $more = [] ) {
		return self::factory()->post->create( $more + [ 'post_type' => 'docs', 'post_title' => $title, 'post_parent' => $parent, 'post_excerpt' => '', 'post_content' => "Text of $title" ] );
	}

	private function rows( $id ) {
		$this->go_to( get_permalink( $id ) );
		the_post();
		ob_start();
		wedocs_get_template_part( 'doc', 'children' );

		return ob_get_clean();
	}

	private function links( $html ) {
		preg_match_all( '/<a [^>]*href="([^"]+)"/', $html, $found );

		return $found[1];
	}

	/**
	 * Seven levels, with three docs on each: the links of the list there was before, in its order.
	 */
	public function test_every_link_of_the_old_list_is_there_at_any_depth() {
		$parent = $root = $this->make( 'Root' );

		for ( $level = 2; $level <= 7; $level++ ) {
			$last  = $this->make( "L$level last", $parent, [ 'menu_order' => 9 ] );
			$first = $this->make( "L$level first", $parent, [ 'menu_order' => 1 ] );
			$this->make( "L$level middle", $parent, [ 'menu_order' => 5 ] );
			$parent = $level % 2 ? $first : $last;
		}

		$old = $this->links( wp_list_pages( "title_li=&order=menu_order&child_of=$root&echo=0&post_type=docs" ) );

		$this->assertCount( 18, $old );
		$this->assertSame( $old, $this->links( $this->rows( $root ) ) );
		$this->assertStringContainsString( '>15 articles</summary>', $this->rows( $root ) );
		$this->assertSame( '', trim( $this->rows( $parent ) ), 'Nothing below it.' );
	}

	public function test_rows_give_away_nothing_that_is_closed() {
		$root = $this->make( 'Root' );
		$this->make( 'Locked', $root, [ 'post_password' => 'x' ] );
		$this->make( 'Below draft', $this->make( 'Draft', $root, [ 'post_status' => 'draft' ] ) );
		$this->make( 'Below private', $this->make( 'Private', $root, [ 'post_status' => 'private' ] ) );
		$this->make( 'Open', $root );

		$rows = $this->rows( $root );

		$this->assertStringContainsString( 'Text of Open', $rows );
		$this->assertStringContainsString( '>Locked</a>', $rows );

		foreach ( [ 'Text of Locked', 'Draft', 'Private', 'Below' ] as $kept ) {
			$this->assertStringNotContainsString( $kept, $rows );
		}
	}

	public function test_a_title_cannot_bring_a_script() {
		$root  = $this->make( 'Root' );
		$child = $this->make( 'Child', $root );
		$this->make( 'Grandchild', $child );
		$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, [ 'post_title' => 'A"><script>alert(1)</script><em>b</em>' ], [ 'ID' => $child ] );
		update_post_meta( $child, '_wedocs_icon', '"><script>alert(2)</script>' );
		clean_post_cache( $child );

		$rows = $this->rows( $root );

		$this->assertStringNotContainsString( '<script', $rows );
		$this->assertStringNotContainsString( 'alert(2)', $rows );
		$this->assertStringContainsString( '<em>b</em></a>', $rows, 'As WordPress shows a title.' );
	}

	/**
	 * The addresses of docs need the ones above them, which are read with the list.
	 */
	public function test_more_rows_are_not_more_queries() {
		global $wpdb;

		$count = function ( $rows ) use ( $wpdb ) {
			$root = $this->make( "Root $rows" );

			for ( $i = 0; $i < $rows; $i++ ) {
				$this->make( "Below $i", $this->make( "Row $i", $root ) );
			}

			wp_cache_flush();
			$this->go_to( get_permalink( $root ) );
			the_post();
			// WordPress looks up the folder of the theme once.
			wedocs_locate_template_part( 'doc', 'children' );
			$before = $wpdb->num_queries;
			ob_start();
			wedocs_get_template_part( 'doc', 'children' );
			ob_end_clean();

			return $wpdb->num_queries - $before;
		};

		$this->assertSame( $count( 3 ), $count( 15 ) );
	}
}
