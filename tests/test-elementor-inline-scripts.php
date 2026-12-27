<?php
/**
 * On a block theme WordPress writes every bare `&` of a page as `&#038;`, also
 * inside a script: a widget whose script has one does nothing there.
 *
 * @package WeDocs
 */

/**
 * Test of the scripts that the Elementor widgets print into the page.
 */
class WeDocs_Elementor_Inline_Scripts_Test extends WP_UnitTestCase {

	public function test_no_widget_prints_a_script_with_an_ampersand() {
		$scripts = 0;

		foreach ( glob( WEDOCS_PATH . '/includes/Elementor/Widgets/*.php' ) as $file ) {
			preg_match_all( '#<script[^>]*>(.*?)</script>#s', file_get_contents( $file ), $found ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

			foreach ( $found[1] as $script ) {
				++$scripts;
				$this->assertStringNotContainsString( '&', preg_replace( '/<\?php.*?\?>/s', '', $script ), basename( $file ) );
			}
		}

		$this->assertGreaterThan( 5, $scripts );
	}
}
