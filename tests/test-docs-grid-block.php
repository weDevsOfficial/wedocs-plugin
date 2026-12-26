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
}
