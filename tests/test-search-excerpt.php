<?php
/**
 * The piece of a doc a search shows: around the words, as text, and never of a closed doc.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Services\SearchExcerpt;

/**
 * Tests of Services\SearchExcerpt, and of the route that gives it to readers.
 */
class WeDocs_Search_Excerpt_Test extends WeDocs_Security_TestCase {

	/**
	 * Search as the site does.
	 *
	 * @param string $words Words.
	 *
	 * @return string[] Excerpts by ID of the doc.
	 */
	private function search( $words ) {
		$request = new WP_REST_Request( 'GET', '/wedocs/v1/search/quick' );
		$request->set_query_params( [ 'query' => $words, 'excerpt' => true, 'per_page' => 50 ] );

		return wp_list_pluck( rest_do_request( $request )->get_data(), 'excerpt', 'id' );
	}

	public function test_it_shows_the_text_around_the_word() {
		$words = str_repeat( 'Lorem ipsum dolor. ', 30 );
		$doc   = $this->make_doc( 'LONG', 'publish', 0, [ 'post_content' => "<p>$words</p><p>Open the zebrafish menu.</p><p>$words</p>" ] );
		$text  = $this->search( 'Zebrafish' )[ $doc ];

		$this->assertStringContainsString( 'Open the zebrafish menu. Lorem', $text, 'The end of a line does not grow into the next.' );
		$this->assertStringStartsWith( '… ', $text );
		$this->assertStringEndsWith( '…', $text );
		$this->assertLessThan( 175, mb_strlen( $text ) );
	}

	public function test_a_closed_doc_shows_nothing_of_its_text() {
		$this->make_doc( 'OPEN', 'publish', 0, [ 'post_content' => 'zebrafish open' ] );
		$locked = $this->make_doc( 'LOCKED', 'publish', 0, [ 'post_title' => 'zebrafish locked', 'post_content' => 'zebrafish secret', 'post_password' => 'pw' ] );
		$this->make_doc( 'BELOW', 'publish', $locked, [ 'post_content' => 'zebrafish secret' ] );
		$draft = $this->make_doc( 'DRAFT', 'draft', 0, [ 'post_content' => 'zebrafish secret' ] );
		$this->make_doc( 'BELOW_DRAFT', 'publish', $draft, [ 'post_content' => 'zebrafish secret' ] );

		$found = $this->search( 'zebrafish' );

		$this->assertSame( 'zebrafish open', $found[ $this->docs['OPEN'] ] );
		$this->assertStringNotContainsString( 'secret', implode( ' ', $found ) );
		$this->assertArrayNotHasKey( $this->docs['BELOW_DRAFT'], $found );

		// An administrator reads what is below a draft. The text behind a password is in no answer, which a cache can keep.
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$found = $this->search( 'zebrafish' );

		$this->assertSame( [ '', '' ], [ $found[ $locked ], $found[ $this->docs['BELOW'] ] ] );
	}

	public function test_shortcodes_and_blocks_that_are_not_text_are_left_out() {
		add_shortcode( 'members', '__return_empty_string' );
		$doc = $this->make_doc( 'MIXED', 'publish', 0, [ 'post_content' => '<!-- wp:paragraph --><p>zebrafish [members]secret[/members] &amp; &lt;b&gt;</p><!-- /wp:paragraph --><!-- wp:shop/price --><p>secret</p><!-- /wp:shop/price -->' ] );

		$this->assertSame( 'zebrafish & <b>', $this->search( 'zebrafish' )[ $doc ] );
		remove_shortcode( 'members' );
	}

	public function test_a_site_can_switch_it_off() {
		$doc = $this->make_doc( 'OPEN', 'publish', 0, [ 'post_content' => 'zebrafish open' ] );
		add_filter( 'wedocs_search_excerpt', '__return_empty_string' );

		$this->assertSame( [ $doc => '' ], $this->search( 'zebrafish' ) );
	}

	public function test_marked_text_is_escaped() {
		$this->assertSame( '<mark class="wedocs-mark">Be</mark>fore &lt;i&gt; <mark class="wedocs-mark">be</mark>', SearchExcerpt::mark( 'Before <i> be', 'be' ) );
		$this->assertSame( '&lt;b&gt;', SearchExcerpt::mark( '<b>', '' ) );
		$this->assertSame( '<mark class="wedocs-mark">&lt;b&gt;</mark>', SearchExcerpt::mark( '<b>', '<b>' ) );
	}
}
