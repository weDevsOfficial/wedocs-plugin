<?php
/**
 * Which pages show which shortcode, for the settings screen.
 */
class WeDocs_Shortcode_Pages_Test extends WP_UnitTestCase {

	private function page( $title, $content, $more = [] ) {
		return self::factory()->post->create( $more + [ 'post_type' => 'page', 'post_title' => $title, 'post_content' => $content ] );
	}

	private function read() {
		return rest_do_request( new WP_REST_Request( 'GET', '/wedocs/v1/shortcode-pages' ) );
	}

	public function test_an_administrator_sees_the_pages_of_each_shortcode() {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$docs  = $this->page( 'A docs', 'Hi [wedocs template="tiles"]' );
		$block = $this->page( 'B block', '<!-- wp:group --><div class="wp-block-group"><!-- wp:wedocs/wedocs-docs-grid {"template":"cards"} /--></div><!-- /wp:group -->' );
		$both  = $this->page( 'C both', '[wedocs][wedocs_faq]', [ 'post_status' => 'draft' ] );
		$this->page( 'D shown as text', '[[wedocs]] and [wedocs_nothing]' );
		$this->page( 'E in Trash', '[wedocs]', [ 'post_status' => 'trash' ] );
		$this->page( 'F none', 'wedocs' );

		$pages = $this->read()->get_data()['pages'];

		$this->assertSame( [ $docs, $block, $both ], wp_list_pluck( $pages['wedocs'], 'id' ) );
		$this->assertSame( [ $both ], wp_list_pluck( $pages['wedocs_faq'], 'id' ) );
		$this->assertSame( get_permalink( $docs ), $pages['wedocs'][0]['view'] );
		$this->assertSame( '', $pages['wedocs'][2]['view'], 'Nobody can see a draft yet.' );
		$this->assertStringContainsString( "post=$docs&action=edit", $pages['wedocs'][0]['edit'] );
		$this->assertArrayNotHasKey( 'wedocs_changelog', $pages, 'It comes with weDocs Pro.' );
	}

	public function test_nobody_else_sees_them() {
		$this->page( 'Docs', '[wedocs]' );

		foreach ( [ '', 'subscriber', 'author', 'editor' ] as $role ) {
			wp_set_current_user( $role ? self::factory()->user->create( [ 'role' => $role ] ) : 0 );
			$this->assertSame( $role ? 403 : 401, $this->read()->get_status(), $role );
		}
	}

	public function test_more_pages_need_no_more_queries() {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$count = function () {
			wp_cache_flush();
			$before = get_num_queries();
			$this->read();

			return get_num_queries() - $before;
		};

		array_map( fn( $n ) => $this->page( "P$n", '[wedocs]' ), range( 1, 2 ) );
		$few = $count();
		array_map( fn( $n ) => $this->page( "Q$n", '[wedocs]' ), range( 1, 20 ) );
		$this->assertLessThanOrEqual( $few + 1, $count() );
	}

	/**
	 * The buttons are saved with their icons, so the marks are put in when a page is drawn.
	 */
	public function test_a_block_that_is_saved_already_gets_the_marks_of_chatgpt_and_claude() {
		add_filter( 'wedocs_is_pro_exists', '__return_true' );
		$button = static fn( $action ) => "<button class=\"doc-action-button\" data-action=\"$action\"><svg class=\"old\"><circle r=\"3\"/></svg><span>$action</span></button>";
		$saved  = '<div class="wp-block-wedocs-doc-actions"><div class="doc-actions-container">' . $button( 'copy-markdown' ) . $button( 'open-chatgpt' ) . $button( 'open-claude' ) . '</div></div>';
		$drawn  = render_block( [ 'blockName' => 'wedocs/doc-actions', 'attrs' => [ 'showGemini' => true ], 'innerBlocks' => [], 'innerHTML' => $saved, 'innerContent' => [ $saved ] ] );

		if ( '' === $drawn ) {
			$this->assertFalse( wedocs_is_pro_active() );
			ob_start();
			$content    = $saved;
			$attributes = [ 'showGemini' => true ];
			require WEDOCS_PATH . '/src/blocks/DocActions/render.php';
			$drawn = ob_get_clean();
		}

		$this->assertSame( 1, substr_count( $drawn, 'class="old"' ), 'Only the one for copying stays.' );
		$this->assertSame( 1, substr_count( $drawn, '#D97757' ) );
		$this->assertSame( 4, substr_count( $drawn, '</svg><span>' ) );
		$this->assertSame( 1, substr_count( $drawn, 'data-action="open-gemini"' ) );
		$this->assertStringEndsWith( '</button></div></div>', trim( $drawn ) );
	}
}
