<?php
/**
 * What a search window shows before the first word and when nothing was found.
 *
 * @package WeDocs
 */

/**
 * The empty state of the search windows.
 */
class WeDocs_Search_Note_Test extends WP_UnitTestCase {

	public function test_it_escapes_both_texts_and_leaves_an_empty_hint_out() {
		$html = wedocs_get_search_note( '<b>Title</b>', '"><img src=x>' );

		$this->assertStringContainsString( '&lt;b&gt;Title&lt;/b&gt;', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( '__hint', wedocs_get_search_note( 'Title' ) );
	}

	public function test_the_search_window_of_a_doc_invites_and_does_not_complain() {
		ob_start();
		wedocs_get_template_part( 'modals/search', 'modal' );
		$window = ob_get_clean();

		$this->assertStringContainsString( 'wedocs-search-note__title', $window );
		$this->assertStringNotContainsString( 'cannot be blank', $window );
	}

	public function test_its_stylesheet_comes_with_the_one_of_the_window() {
		// Another test can have emptied the list of styles.
		wedocs_get_container()->get( \WeDevs\WeDocs\Frontend::class )->register_scripts();

		$this->assertContains( 'wedocs-search-note', wp_styles()->registered['wedocs-styles']->deps );
	}
}
