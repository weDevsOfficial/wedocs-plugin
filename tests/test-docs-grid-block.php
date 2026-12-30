<?php
/**
 * The block "weDocs Docs Grid": its own grid, and the templates of the docs home.
 *
 * @package WeDocs
 */

/**
 * What the block draws on the site.
 */
class WeDocs_Docs_Grid_Block_Test extends WeDocs_Security_TestCase {

	/**
	 * Three docs whose order, number and name differ.
	 */
	public function set_up() {
		parent::set_up();

		foreach ( [ 'Bravo', 'Charlie', 'Alpha' ] as $position => $title ) {
			$this->make_doc( $title, 'publish', 0, [ 'post_title' => $title, 'menu_order' => $position ] );
		}
	}

	/**
	 * Draw the block.
	 *
	 * @param array $attributes Attributes.
	 *
	 * @return string
	 */
	private function draw( $attributes = [] ) {
		return do_blocks( '<!-- wp:wedocs/wedocs-docs-grid ' . wp_json_encode( (object) $attributes ) . ' /-->' );
	}

	/**
	 * Titles of the docs in the order they are drawn in.
	 *
	 * @param string $html HTML of the block.
	 *
	 * @return string
	 */
	private function order( $html ) {
		// Without the data for React, which has the titles again.
		preg_match_all( '/>\s*(Alpha|Bravo|Charlie)\s*</', preg_replace( '#<script.*?</script>#s', '', $html ), $found );

		return implode( ' ', array_values( array_unique( $found[1] ) ) );
	}

	/**
	 * Pages from before there was a choice have no template stored.
	 */
	public function test_a_block_without_a_template_keeps_its_own_grid() {
		$html = $this->draw();

		$this->assertStringContainsString( 'wedocs-docs-grid__item', $html );
		$this->assertStringNotContainsString( 'data-wedocs-part', $html );
		$this->assertSame( $html, $this->draw( [ 'template' => '' ] ) );
	}

	/**
	 * A template draws what the shortcode with its name draws.
	 */
	public function test_a_template_draws_the_same_as_the_shortcode() {
		foreach ( \WeDevs\WeDocs\Services\DocTemplates::homes() as $template => $home ) {
			$block     = $this->draw( [ 'template' => $template, 'heading' => 'Our manuals' ] );
			$shortcode = do_shortcode( "[wedocs template=\"$template\" heading=\"Our manuals\" items=\"-1\"]" );
			// A second part on one page has a number of its own.
			$plain = static fn( $html ) => preg_replace( '/(id="wedocs-docs-home[a-z-]*-)\d+/', '$1', $html );

			$this->assertStringContainsString( 'data-wedocs-part="' . $home->part() . '"', $block );
			$this->assertStringContainsString( $plain( $shortcode ), $plain( $block ), $template );
			$this->assertStringNotContainsString( 'wedocs-docs-grid__item', $block );
		}
	}

	/**
	 * The docs the block names, in the order it names.
	 */
	public function test_order_and_choice_of_docs_apply_to_a_template() {
		$tiles = [ 'template' => 'tiles' ];

		$this->assertSame( 'Bravo Charlie Alpha', $this->order( $this->draw( $tiles ) ) );
		$this->assertSame( 'Alpha Bravo Charlie', $this->order( $this->draw( $tiles + [ 'orderBy' => 'title' ] ) ) );
		$this->assertSame( 'Charlie Bravo Alpha', $this->order( $this->draw( $tiles + [ 'orderBy' => 'title', 'order' => 'desc' ] ) ) );
		$this->assertSame( 'Bravo Alpha', $this->order( $this->draw( $tiles + [ 'excludeDocs' => [ (string) $this->docs['Charlie'] ] ] ) ) );
		$this->assertSame( 'Bravo Charlie', $this->order( $this->draw( $tiles + [ 'docsPerPage' => '2' ] ) ) );
		// The order was for the block alone.
		$this->assertSame( 'Bravo Charlie Alpha', $this->order( do_shortcode( '[wedocs template="tiles"]' ) ) );
	}

	/**
	 * A template of weDocs Pro while that is off: the one of the settings, as for the shortcode.
	 */
	public function test_a_template_that_is_not_there_falls_back_to_the_settings() {
		$this->assertStringContainsString( 'data-wedocs-part="docs-home"', $this->draw( [ 'template' => 'gone' ] ) );
	}

	/**
	 * What somebody who may write posts puts into the block is text.
	 */
	public function test_the_heading_is_escaped() {
		$html = $this->draw( [ 'template' => 'tiles', 'heading' => '<img src=x onerror=alert(1)>Docs' ] );

		$this->assertStringNotContainsString( '<img src=x', $html );
	}

	/**
	 * What a block or a shortcode says goes for it alone, whatever the settings say.
	 */
	public function test_a_block_and_a_shortcode_choose_their_own_parts_of_help_desk() {
		self::factory()->post->create( [ 'post_type' => 'docs', 'post_title' => 'Section', 'post_parent' => $this->docs['Alpha'] ] );

		$parts = static function ( $html ) {
			return array_keys( array_filter( [
				'recent'      => str_contains( $html, 'data-testid="wedocs-home-recent"' ),
				'products'    => str_contains( $html, 'data-testid="wedocs-home-list"' ),
				'dark_topics' => str_contains( $html, 'topics--dark' ),
				'categories'  => str_contains( $html, 'data-testid="wedocs-home-categories"' ),
			] ) );
		};

		$desk = [ 'template' => 'help-desk' ];
		$this->assertSame( [ 'products' ], $parts( $this->draw( $desk ) ) );
		$this->assertSame( [ 'recent', 'products', 'dark_topics', 'categories' ], $parts( $this->draw( $desk + [ 'recent' => 'on', 'darkTopics' => 'on', 'categories' => 'on' ] ) ) );
		$this->assertSame( [ 'categories' ], $parts( do_shortcode( '[wedocs template="help-desk" products="off" categories="on"]' ) ) );

		update_option( 'wedocs_settings', [ 'templates' => [ 'recent' => 'on', 'categories' => 'on' ] ] );
		$this->assertSame( [ 'recent', 'products', 'categories' ], $parts( $this->draw( $desk + [ 'recent' => '"><b>' ] ) ), 'Anything else is as in the settings.' );
		$this->assertSame( [ 'products' ], $parts( $this->draw( $desk + [ 'recent' => 'off', 'categories' => 'off' ] ) ) );
	}

	/**
	 * Fonts of a theme have quotes in their name, and the font is written into a stylesheet.
	 */
	public function test_the_font_of_the_page_numbers_reaches_the_site() {
		$grid = [ 'docsPerPage' => '2' ];

		$this->assertStringContainsString( '--wedocs-pagination-font-family: "Besley", serif;', $this->draw( $grid + [ 'paginationFontFamily' => '"Besley", serif' ] ) );
		$this->assertStringNotContainsString( '<script>alert', $this->draw( $grid + [ 'paginationFontFamily' => 'x;}</style><script>alert(1)</script>' ] ) );
	}

	/**
	 * What the panels of WordPress set on the block for votes shows on the site as in the editor.
	 */
	public function test_the_vote_block_takes_the_font_colour_and_class_of_the_editor() {
		$this->go_to( get_permalink( $this->docs['Alpha'] ) );
		the_post();

		$html = do_blocks( '<!-- wp:wedocs/helpful-feedback {"fontFamily":"besley","className":"mine","anchor":"votes","style":{"color":{"text":"#123456"}}} /-->' );

		$this->assertStringContainsString( 'has-besley-font-family', $html );
		$this->assertMatchesRegularExpression( '/<div[^>]+class="[^"]*\bmine\b/', $html );
		$this->assertMatchesRegularExpression( '/<div[^>]+id="votes"/', $html );
		$this->assertStringContainsString( 'color:#123456', $html );
		$this->assertStringContainsString( '#votes .wedocs-feedback-yes:hover', $html );
	}

	/**
	 * A new site: the block goes in before the first doc does.
	 */
	public function test_without_docs_the_owner_reads_why_it_is_empty_and_a_reader_does_not() {
		array_map( 'wp_trash_post', $this->docs );

		foreach ( [ 'administrator' => 1, 'subscriber' => 0 ] as $role => $notes ) {
			wp_set_current_user( self::factory()->user->create( [ 'role' => $role ] ) );

			foreach ( [ '', 'cards', 'help-desk', 'tiles', 'directory' ] as $template ) {
				$this->assertSame( $notes, substr_count( $this->draw( [ 'template' => $template ] ), 'wedocs-grid-empty' ), "$role $template" );
			}
		}
	}
}
