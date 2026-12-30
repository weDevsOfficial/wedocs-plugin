<?php
/**
 * Pages of docs without the header, footer and title of the theme.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Frontend\PageFrame;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Services\Settings;

/**
 * What the settings hide, and where.
 */
class WeDocs_Page_Frame_Test extends WeDocs_Security_TestCase {

	/**
	 * Open a page with some settings and start what a request starts.
	 *
	 * @param string $url    Address.
	 * @param array  $values Settings of the group.
	 *
	 * @return PageFrame
	 */
	private function open( $url, array $values ) {
		update_option( 'wedocs_settings', [ 'templates' => $values ] );
		$this->go_to( $url );

		$frame = new PageFrame( new DocTemplates( wedocs_get_container()->get( Settings::class ) ) );
		$frame->start();

		return $frame;
	}

	private function drops( PageFrame $frame, $slug ) {
		$this->assertNull( $frame->drop_part( null, [ 'blockName' => 'core/group', 'attrs' => [ 'slug' => $slug ] ] ), 'Only a part of the template.' );

		return '' === $frame->drop_part( null, [ 'blockName' => 'core/template-part', 'attrs' => [ 'slug' => $slug ] ] );
	}

	/**
	 * WooCommerce prints its cart into the footer as soon as the block for it is built.
	 */
	public function test_a_header_that_is_left_out_is_not_built() {
		$built = 0;
		$count = static function ( $html ) use ( &$built ) {
			$built++;

			return $html;
		};
		$page  = '<!-- wp:group --><div><!-- wp:template-part {"slug":"header"} /--></div><!-- /wp:group -->';
		add_filter( 'render_block_core/site-title', $count );

		do_blocks( $page );
		$this->assertSame( 1, $built, 'The header of the theme has the title of the site.' );

		$this->open( get_permalink( $this->make_doc( 'Doc' ) ), [ 'site_header' => 'off' ] );
		$this->assertStringNotContainsString( '<header', do_blocks( $page ) );
		$this->assertSame( 1, $built );
	}

	private function style( PageFrame $frame ) {
		return get_echo( [ $frame, 'print_style' ] );
	}

	public function test_nothing_is_hidden_until_somebody_says_so() {
		$doc = $this->make_doc( 'Doc' );

		foreach ( [ [], [ 'site_header' => 'on' ], [ 'site_header' => '1' ] ] as $values ) {
			$this->open( get_permalink( $doc ), $values );
			$this->assertFalse( has_filter( 'render_block_core/post-title' ) );
		}
	}

	public function test_header_and_footer_go_from_docs_and_the_docs_home_and_stay_on_other_pages() {
		$off   = [ 'site_header' => 'off', 'site_footer' => 'on' ];
		$doc   = $this->make_doc( 'Doc' );
		$short = self::factory()->post->create( [ 'post_type' => 'page', 'post_content' => 'Hi [wedocs]' ] );
		$block = self::factory()->post->create( [ 'post_type' => 'page', 'post_content' => '<!-- wp:wedocs/wedocs-docs-grid /-->' ] );
		$other = self::factory()->post->create( [ 'post_type' => 'page', 'post_content' => 'About' ] );

		foreach ( [ $doc, $short, $block ] as $id ) {
			$frame = $this->open( get_permalink( $id ), $off );

			$this->assertTrue( $this->drops( $frame, 'header' ) );
			$this->assertFalse( $this->drops( $frame, 'footer' ) );
			$this->assertNull( $frame->drop_template( new WP_Block_Template(), get_stylesheet() . '//header' ) );
			$this->assertNotNull( $frame->drop_template( new WP_Block_Template(), get_stylesheet() . '//footer' ) );
		}

		$this->assertFalse( $this->drops( $this->open( get_permalink( $other ), $off ), 'header' ) );
		$this->assertFalse( $this->drops( $this->open( home_url( '/' ), $off ), 'header' ) );
	}

	public function test_the_title_goes_from_the_docs_home_and_never_from_a_doc() {
		$off  = [ 'page_title' => 'off' ];
		$home = self::factory()->post->create( [ 'post_type' => 'page', 'post_content' => '[wedocs]' ] );
		$doc  = $this->make_doc( 'Doc' );
		$of   = static fn( $id ) => (object) [ 'context' => [ 'postId' => $id ] ];

		$frame = $this->open( get_permalink( $home ), $off );
		$this->assertSame( '', $frame->drop_title( 'x', [], $of( $home ) ) );
		$this->assertSame( 'x', $frame->drop_title( 'x', [], $of( $doc ) ), 'That of a post in a list.' );
		$this->assertSame( wp_is_block_theme(), '' === $this->style( $frame ) );

		$this->assertSame( 'x', $this->open( get_permalink( $doc ), $off )->drop_title( 'x', [], $of( $doc ) ) );
	}

	public function test_the_heading_of_a_template_can_be_off_for_all_or_for_one_page() {
		$this->make_doc( 'Doc' );

		$heading = static fn( $html ) => preg_match( '/<h2[^>]*__heading"[^>]*>([^<]*)</', $html, $found ) ? $found[1] : null;
		$draw    = static function ( $more, $values = [] ) {
			update_option( 'wedocs_settings', [ 'templates' => $values ] );

			return do_shortcode( "[wedocs template=\"directory\" $more]" );
		};

		$this->assertSame( 'All docs from A to Z', $heading( $draw( '' ) ) );
		$this->assertSame( '', $heading( $draw( 'show_heading="off"' ) ) );
		$this->assertSame( '', $heading( $draw( '', [ 'show_heading' => 'off' ] ) ) );
		$this->assertSame( 'Mine', $heading( $draw( 'show_heading="on" heading="Mine"', [ 'show_heading' => 'off' ] ) ) );
		$this->assertSame( 'All docs from A to Z', $heading( $draw( 'show_heading="<b>"' ) ) );

		$block = static fn( $show ) => do_blocks( '<!-- wp:wedocs/wedocs-docs-grid {"template":"directory","showHeading":' . $show . '} /-->' );
		update_option( 'wedocs_settings', [] );
		$this->assertSame( '', $heading( $block( 'false' ) ) );
		$this->assertSame( 'All docs from A to Z', $heading( $block( 'true' ) ) );
	}

	/**
	 * The width of the docs: all of the window unless the settings say something else.
	 *
	 * @testWith [ null, "max-width:none" ]
	 *           [ { "width": "nonsense" }, "max-width:none" ]
	 *           [ { "width": "custom" }, "max-width:1440px" ]
	 *           [ { "width": "custom", "max_width": 1000 }, "max-width:1000px" ]
	 *           [ { "width": "custom", "max_width": 5 }, "max-width:600px" ]
	 *           [ { "width": "theme" }, "" ]
	 *
	 * @param array|null $saved Saved settings.
	 * @param string     $rule  What a doc page gets, '' for nothing.
	 */
	public function test_the_docs_have_the_width_of_the_settings( $saved, $rule ) {
		update_option( 'wedocs_settings', $saved ? [ 'templates' => $saved ] : [] );
		$head = function ( $post ) {
			$this->go_to( get_permalink( $post ) );
			remove_all_actions( 'wp_head' );
			wedocs_get_container()->get( \WeDevs\WeDocs\Frontend\PageFrame::class )->start();
			ob_start();
			do_action( 'wp_head' );

			return ob_get_clean();
		};
		$home = self::factory()->post->create( [ 'post_type' => 'page', 'post_content' => '[wedocs]' ] );

		foreach ( [ $home, self::factory()->post->create( [ 'post_type' => 'docs' ] ) ] as $post ) {
			$rule
				? $this->assertStringContainsString( ".wedocs-docpage:has(>.wedocs-sidebar){{$rule}!important", $head( $post ) )
				: $this->assertStringNotContainsString( 'wedocs-width', $head( $post ) );
		}

		// Only at full width the docs lose the frame that some templates have.
		$this->assertSame( 'max-width:none' === $rule, str_contains( $head( $home ), 'margin-block:0!important;border-radius:0!important' ) );

		$this->assertSame( '' !== $rule, str_contains( $head( $home ), ')){width:100%!important;padding-inline:0!important;margin-inline:0!important}' ), 'Whatever width and room the theme gives its wrapper.' );

		// Every other page keeps the width of the theme.
		$this->assertStringNotContainsString( 'wedocs-width', $head( self::factory()->post->create( [ 'post_type' => 'page', 'post_content' => 'About us' ] ) ) );
	}

	/**
	 * @testWith [ { "width": "full" }, true, "index.php" ]
	 *           [ { "width": "custom" }, false, "index.php" ]
	 *           [ { "width": "theme" }, false, "index.php" ]
	 *           [ { "width": "full" }, true, "templates/index.html" ]
	 *           [ { "width": "custom" }, false, "templates/index.html" ]
	 *           [ { "width": "theme" }, false, "templates/index.html" ]
	 *
	 * @param array  $saved   Saved settings.
	 * @param bool   $is_full Whether the docs home reaches the edges of the window.
	 * @param string $file    What makes the theme a classic one, or one of blocks.
	 */
	public function test_only_at_full_width_the_docs_home_goes_to_the_edges_of_the_window( $saved, $is_full, $file ) {
		$dir   = get_theme_root() . '/wedocs-test-theme';
		$theme = static fn() => 'wedocs-test-theme';
		wp_mkdir_p( dirname( "$dir/$file" ) );
		file_put_contents( "$dir/$file", '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( "$dir/style.css", '/* Theme Name: Test */' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		add_filter( 'pre_option_template', $theme );
		add_filter( 'pre_option_stylesheet', $theme );
		wp_clean_themes_cache();

		try {
			$is_blocks = 'index.php' !== $file;
			$this->assertSame( $is_blocks, wp_is_block_theme() );
			$this->make_doc( 'Doc' );
			$frame = $this->open( get_permalink( self::factory()->post->create( [ 'post_type' => 'page', 'post_content' => '[wedocs]' ] ) ), $saved );
			ob_start();
			$frame->print_width();
			$css   = ob_get_clean();
			$block = '<!-- wp:wedocs/wedocs-docs-grid {"template":"tiles"%s} /-->';

			$this->assertSame( $is_full, str_contains( $css, '--wedocs-fe-beside:' ) );
			$this->assertSame( $is_full && ! $is_blocks, str_contains( $css, 'body:has(' . PageFrame::SIDEBARS . ') .wedocs-shortcode-wrap{margin-inline:auto!important;max-width:' . PageFrame::BESIDE_HOME ), 'Not next to a sidebar.' );
			// A classic theme has no such width.
			$this->assertSame( $is_full && $is_blocks, str_contains( do_shortcode( '[wedocs]' ), 'class="wedocs-frontend alignfull wedocs-shortcode-wrap' ) );
			$this->assertSame( $is_full && $is_blocks, str_contains( do_blocks( sprintf( $block, '' ) ), 'wp-block-wedocs-wedocs-docs-grid alignfull' ) );
			$this->assertStringNotContainsString( 'alignfull', do_blocks( sprintf( $block, ',"align":"wide"' ) ), 'Its owner chose.' );
		} finally {
			wp_delete_file( "$dir/$file" );
			wp_delete_file( "$dir/style.css" );
			array_map( 'rmdir', array_unique( [ dirname( "$dir/$file" ), $dir ] ) );
			remove_filter( 'pre_option_template', $theme );
			remove_filter( 'pre_option_stylesheet', $theme );
			wp_clean_themes_cache();
		}
	}

	/**
	 * With no header and no title the docs home starts at the top of the window, as a shortcode and as a block.
	 *
	 * @testWith [ "[wedocs]", true ]
	 *           [ "<!-- wp:shortcode -->\n[wedocs template=\"tiles\"]\n<!-- /wp:shortcode -->", true ]
	 *           [ "<!-- wp:paragraph {\"align\":\"center\"} -->\n<p>[wedocs]</p>\n<!-- /wp:paragraph -->", true ]
	 *           [ "<!-- wp:wedocs/wedocs-docs-grid {\"template\":\"tiles\"} /-->", true ]
	 *           [ "<!-- wp:paragraph --><p>Welcome</p><!-- /wp:paragraph --><!-- wp:wedocs/wedocs-docs-grid /-->", false ]
	 *           [ "Welcome [wedocs]", false ]
	 *           [ "<!-- wp:group --><div class=\"wp-block-group\"><!-- wp:wedocs/wedocs-docs-grid /--></div><!-- /wp:group -->", false ]
	 *
	 * @param string $content  Content of the page.
	 * @param bool   $is_first Whether the docs are the first thing in it.
	 */
	public function test_the_room_of_the_theme_goes_only_where_nothing_stands_above_the_docs( $content, $is_first ) {
		$page = self::factory()->post->create( [ 'post_type' => 'page', 'post_content' => $content ] );
		$off  = [ 'site_header' => 'off', 'page_title' => 'off' ];
		$cut  = function ( $settings ) use ( $page ) {
			$frame = $this->open( get_permalink( $page ), $settings );
			ob_start();
			$frame->print_width();
			$css  = ob_get_clean();
			$room = str_contains( $css, 'margin-top:0!important;padding-top:0!important' );

			$this->assertSame( $room, str_contains( $css, '--wedocs-fe-top:' ), 'The docs bring their own room.' );

			return $room;
		};

		$this->assertSame( $is_first, $cut( $off ) );
		$this->assertFalse( $cut( [ 'site_header' => 'off' ] ), 'Below the title.' );
		$this->assertFalse( $cut( [ 'page_title' => 'off' ] ), 'Below the header.' );
		$this->assertFalse( $cut( $off + [ 'width' => 'custom' ] ), 'Not at the edges of the window.' );
	}
}
