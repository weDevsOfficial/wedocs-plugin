<?php
/**
 * The font of a block: the picker of WordPress, and the class on the site.
 *
 * @package WeDocs
 */

/**
 * Every weDocs block with a text can have a font.
 */
class WeDocs_Block_Font_Test extends WeDocs_Security_TestCase {

	/**
	 * A block that is added later has to offer it too. The progress bar has no text.
	 */
	public function test_every_block_with_a_text_offers_the_fonts_of_wordpress() {
		$without = [];

		foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $block ) {
			if ( 0 === strpos( $name, 'wedocs/' ) && empty( $block->supports['typography']['__experimentalFontFamily'] ) ) {
				$without[] = $name;
			}
		}

		$this->assertSame( [ 'wedocs/reading-progress' ], $without );
	}

	/**
	 * Blocks that print the wrapper of WordPress, and blocks that draw their frame by hand.
	 *
	 * @return array[]
	 */
	public function frames() {
		return [
			'the wrapper of WordPress'      => [ 'wedocs/wedocs-docs-grid', '{"template":"cards","fontFamily":"myFont"}' ],
			'a frame by hand'               => [ 'wedocs/quick-search', '{"fontFamily":"myFont"}' ],
			'a frame after its own styles'  => [ 'wedocs/print-button', '{"fontFamily":"myFont"}' ],
		];
	}

	/**
	 * @dataProvider frames
	 *
	 * @param string $name       Block.
	 * @param string $attributes Attributes as JSON.
	 */
	public function test_the_chosen_font_is_on_the_frame_of_the_block( $name, $attributes ) {
		// Some blocks draw only on a doc.
		$GLOBALS['post'] = get_post( $this->make_doc( 'Fonts', 'publish' ) );

		$html = do_blocks( "<!-- wp:$name $attributes /-->" );
		$tags = new WP_HTML_Tag_Processor( $html );

		$this->assertTrue( $tags->next_tag( 'div' ), $html );
		$this->assertTrue( $tags->has_class( 'has-my-font-font-family' ), $html );
		$this->assertSame( 1, substr_count( $html, 'has-my-font-font-family' ) );
		$this->assertTrue( wp_style_is( 'wedocs-block-font' ) );
	}

	public function test_a_block_without_a_font_stays_as_it_is() {
		wp_dequeue_style( 'wedocs-block-font' );

		$this->assertStringNotContainsString( 'wedocs-has-font', do_blocks( '<!-- wp:wedocs/quick-search /-->' ) );
		$this->assertFalse( wp_style_is( 'wedocs-block-font' ) );
	}

	public function test_a_block_of_somebody_else_is_left_alone() {
		$html = do_blocks( '<!-- wp:paragraph {"fontFamily":"my-font"} --><p class="has-my-font-font-family">Text</p><!-- /wp:paragraph -->' );

		$this->assertStringNotContainsString( 'wedocs-has-font', $html );
	}

	public function test_a_font_that_is_no_name_cannot_leave_the_class() {
		$html = do_blocks( '<!-- wp:wedocs/quick-search {"fontFamily":"a\u0022 data-out=\u0022x"} /-->' ) . do_blocks( '<!-- wp:wedocs/quick-search {"fontFamily":["a"]} /-->' );

		$this->assertStringNotContainsString( 'data-out=', $html );
	}
}
