<?php

use WeDevs\WeDocs\Frontend\Templates\HelpDesk;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Stores\AnalyticsStore;

/**
 * The templates of the docs home and the single doc page.
 */
class WeDocs_Doc_Templates_Test extends WP_UnitTestCase {

	public function tear_down() {
		unset( $_GET['wedocs_preview'], $_GET['_wpnonce'] );

		parent::tear_down();
	}

	/**
	 * A doc with a section and an article.
	 *
	 * @param array $doc Values of the doc.
	 *
	 * @return int[] IDs of the three.
	 */
	private function tree( array $doc = [] ) {
		$ids = [ self::factory()->post->create( $doc + [ 'post_type' => 'docs', 'post_title' => 'Payments', 'post_excerpt' => 'About money.' ] ) ];

		foreach ( [ 'Start', 'Take a payment' ] as $title ) {
			$ids[] = self::factory()->post->create( [ 'post_type' => 'docs', 'post_title' => $title, 'post_parent' => end( $ids ) ] );
		}

		return $ids;
	}

	private function store( array $values ) {
		update_option( 'wedocs_settings', [ 'templates' => $values ] );
	}

	/**
	 * A fresh service: it reads a preview once for each page.
	 */
	private function templates() {
		return new DocTemplates( wedocs_get_container()->get( \WeDevs\WeDocs\Services\Settings::class ) );
	}

	private function try_out( array $values, $user, $nonce = null ) {
		wp_set_current_user( $user );
		$_GET['wedocs_preview'] = wp_slash( wp_json_encode( $values ) );
		$_GET['_wpnonce']       = $nonce ?? wp_create_nonce( 'wedocs_preview' );
	}

	public function test_a_site_that_chose_nothing_keeps_its_look() {
		$this->tree();

		$page = do_shortcode( '[wedocs]' );

		$this->assertStringContainsString( 'data-wedocs-part="docs-home"', $page );
		$this->assertStringContainsString( 'wedocs-fe-icon--doc" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3v5h5M9 13h6M9 17h4', $page, 'A doc without an icon has the page it always had.' );
		$this->assertStringNotContainsString( 'alignwide', $page );
		$this->assertSame( 'classic', $this->templates()->article()->id() );
	}

	public function test_the_shortcode_wins_over_the_settings() {
		$this->tree();
		$this->store( [ 'home' => 'help-desk' ] );

		$this->assertStringContainsString( 'docs-home-help-desk', do_shortcode( '[wedocs]' ) );
		$this->assertStringContainsString( 'data-wedocs-part="docs-home"', do_shortcode( '[wedocs template="cards"]' ) );
		$this->assertStringContainsString( '>For you</h2>', do_shortcode( '[wedocs heading="For you"]' ) );
	}

	/**
	 * @dataProvider unknown
	 */
	public function test_a_template_that_is_not_there_counts_as_no_choice( $stored ) {
		$this->tree();
		$this->store( [ 'home' => $stored, 'article' => $stored, 'columns' => 'x', 'heading' => [ 'x' ] ] );

		$this->assertSame( 'cards', $this->templates()->home()->id() );
		$this->assertSame( 'cards', $this->templates()->home( 'library' )->id() );
		$this->assertSame( 'classic', $this->templates()->article()->id() );
		$this->assertSame( [ '', 2 ], [ $this->templates()->options()['heading'], $this->templates()->options()['columns'] ] );
	}

	public function unknown() {
		return [ 'one of Pro' => [ 'panel' ], 'a list' => [ [ 'panel' ] ], 'nothing' => [ '' ], 'a path' => [ '../../x' ] ];
	}

	public function test_only_a_template_can_be_added() {
		add_filter( 'wedocs_docs_home_templates', static fn() => [ 'x', new stdClass(), new HelpDesk() ] );
		$this->assertSame( [ 'cards', 'help-desk' ], array_keys( DocTemplates::homes() ) );

		add_filter( 'wedocs_docs_home_templates', '__return_false', 20 );
		$this->assertSame( [ 'cards' ], array_keys( DocTemplates::homes() ) );
	}

	public function test_the_settings_refuse_a_template_of_pro_without_pro() {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$request = new WP_REST_Request( 'POST', '/wedocs/v1/settings' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( [ 'values' => [ 'templates.home' => 'library' ] ] ) );

		$this->assertSame( 400, rest_do_request( $request )->get_status() );

		$request->set_body( wp_json_encode( [ 'values' => [ 'templates.home' => 'help-desk', 'templates.columns' => 4 ] ] ) );

		$this->assertSame( 200, rest_do_request( $request )->get_status() );
		$this->assertSame( [ 'help-desk', 4 ], [ $this->templates()->home()->id(), $this->templates()->options()['columns'] ] );
	}

	public function test_a_preview_shows_what_is_tried_out_and_stores_nothing() {
		$stored = get_option( 'wedocs_settings' );
		$this->try_out( [ 'templates.home' => 'help-desk', 'templates.article' => 'reader', 'templates.columns' => 99, 'general.email' => 'off' ], self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$templates = $this->templates();

		$this->assertSame( [ 'home' => 'help-desk', 'article' => 'reader' ], $templates->preview(), 'Only what fits, and only of this group.' );
		$this->assertSame( 'help-desk', $templates->home( 'cards' )->id(), 'Also on a page with a choice of its own.' );
		$this->assertSame( 'reader', $templates->article()->id() );
		$this->assertFalse( $templates->hide_admin_bar( true ) );
		$this->assertSame( $stored, get_option( 'wedocs_settings' ) );
	}

	/**
	 * weDocs Pro has these two in the panel. A theme's text column has no room for three cards beside each other.
	 */
	public function test_cards_get_a_wide_page_for_more_than_two_columns() {
		$this->tree();
		$this->tree();

		$this->assertStringNotContainsString( 'alignwide', do_shortcode( '[wedocs col="2"]' ) );

		foreach ( [ 3, 4 ] as $columns ) {
			$page = do_shortcode( "[wedocs col=\"$columns\"]" );

			$this->assertStringContainsString( 'alignwide', $page );
			$this->assertStringContainsString( "wedocs-fe-grid--$columns ", $page );
		}
	}

	/**
	 * @dataProvider not_allowed
	 */
	public function test_nobody_else_gets_a_preview( $role, $nonce ) {
		$this->try_out( [ 'templates.home' => 'help-desk' ], $role ? self::factory()->user->create( [ 'role' => $role ] ) : 0, $nonce );

		$this->assertSame( [], $this->templates()->preview() );
		$this->assertSame( [], $this->templates()->tried() );
		$this->assertSame( 'cards', $this->templates()->home()->id() );
		$this->assertTrue( $this->templates()->hide_admin_bar( true ) );
	}

	public function not_allowed() {
		return [
			'visitor'                       => [ '', null ],
			'subscriber'                    => [ 'subscriber', null ],
			'editor'                        => [ 'editor', null ],
			'administrator with a bad link' => [ 'administrator', 'x' ],
		];
	}

	public function test_a_visit_to_a_preview_address_counts_no_view() {
		$article = $this->tree()[2];

		$this->go_to( add_query_arg( 'wedocs_preview', '{}', get_permalink( $article ) ) );
		$_GET['wedocs_preview'] = '{}';
		do_action( 'template_redirect' );

		$this->assertSame( '', get_post_meta( $article, AnalyticsStore::VIEWS_META, true ) );
	}

	public function test_help_desk_gives_away_nothing_the_reader_may_not_read() {
		[ $open, , $article ] = $this->tree( [ 'post_excerpt' => '', 'post_content' => '<!-- wp:paragraph --><p>Open words</p><!-- /wp:paragraph -->' ] );
		[ $locked, , $below ] = $this->tree( [ 'post_title' => 'Locked', 'post_excerpt' => 'Locked excerpt', 'post_content' => 'Locked words', 'post_password' => 'x' ] );
		$hidden               = $this->tree( [ 'post_title' => 'Hidden', 'post_excerpt' => 'Hidden excerpt', 'post_status' => 'private' ] );

		wp_update_post( [ 'ID' => $hidden[2], 'post_title' => 'Hidden article', 'post_status' => 'private' ] );
		wp_update_post( [ 'ID' => $below, 'post_title' => 'Locked article', 'post_password' => 'x' ] );

		foreach ( [ $article => 1, $below => 8, $hidden[2] => 9 ] as $id => $views ) {
			update_post_meta( $id, AnalyticsStore::VIEWS_META, $views );
		}

		$page = do_shortcode( '[wedocs template="help-desk"]' );

		$this->assertStringContainsString( 'Open words', $page );
		$this->assertStringContainsString( "wedocs-home-popular-$article", $page );
		$this->assertStringNotContainsString( 'Locked excerpt', $page );
		$this->assertStringNotContainsString( 'Locked words', $page );
		$this->assertStringNotContainsString( 'Locked article', $page );
		$this->assertStringNotContainsString( 'Hidden', $page );
	}

	public function test_help_desk_follows_its_options() {
		[ $doc ] = $this->tree();
		update_post_meta( $doc, '_wedocs_icon', 'credit-card' );
		$this->store( [ 'home' => 'help-desk', 'heading' => 'A <b>& B', 'columns' => 4 ] );

		$page = do_shortcode( '[wedocs]' );

		$this->assertStringContainsString( 'A &lt;b&gt;&amp; B</h2>', str_replace( '&#038;', '&amp;', $page ) );
		$this->assertStringContainsString( '1 article', $page );
		$this->assertStringContainsString( 'About money.', $page );
		$this->assertStringContainsString( 'wedocs-fe-desk__topics--4', $page );
		$this->assertStringContainsString( '<rect width="20" height="14"', $page );

		$this->store( [ 'home' => 'help-desk', 'icons' => 'off', 'text' => 'off', 'count' => 'off', 'popular' => 'off' ] );
		$page = do_shortcode( '[wedocs]' );

		foreach ( [ '<rect', 'About money.', '1 article', 'wedocs-home-popular', 'wedocs-fe-desk__pattern' ] as $gone ) {
			$this->assertStringNotContainsString( $gone, $page );
		}
	}

	/**
	 * The titles in the order of the page, each with the letter it stands under.
	 *
	 * @param string $page HTML.
	 *
	 * @return array<string, string[]>
	 */
	private function directory( $page ) {
		$dom = new DOMDocument();
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $page, LIBXML_NOERROR );
		$path   = new DOMXPath( $dom );
		$groups = [];

		foreach ( $path->query( '//li[@class="wedocs-fe-directory__group"]' ) as $group ) {
			$titles = [];

			foreach ( $path->query( './/span[@class="wedocs-fe-directory__title"]', $group ) as $title ) {
				$titles[] = $title->textContent;
			}

			$groups[ $path->query( 'h3', $group )->item( 0 )->textContent ] = $titles;
			$this->assertSame( 1, $path->query( '//nav/a[@href="#' . $group->getAttribute( 'id' ) . '"]' )->length, 'Its letter in the bar leads there.' );
		}

		return $groups;
	}

	public function test_directory_has_every_doc_from_a_to_z() {
		foreach ( [ 'zebra', 'Éclair', 'eagle', '“Quoted”', '3D models', 'Apple 10', 'apple 9', 'সাহায্য', '?!' ] as $title ) {
			$this->tree( [ 'post_title' => $title ] );
		}

		$this->assertSame(
			[
				'#'  => [ '?!', '3D models' ],
				'A'  => [ 'apple 9', 'Apple 10' ],
				'E'  => [ 'eagle', 'Éclair' ],
				'Q'  => [ '“Quoted”' ],
				'Z'  => [ 'zebra' ],
				'স' => [ 'সাহায্য' ],
			],
			$this->directory( do_shortcode( '[wedocs template="directory"]' ) )
		);
	}

	public function test_directory_gives_away_nothing_the_reader_may_not_read() {
		$this->tree( [ 'post_title' => 'Open' ] );
		$this->tree( [ 'post_title' => 'Hidden', 'post_status' => 'private' ] );
		$this->tree( [ 'post_title' => 'Later', 'post_status' => 'draft' ] );
		$locked = $this->tree( [ 'post_title' => 'Locked', 'post_excerpt' => 'Locked excerpt', 'post_content' => 'Locked words', 'post_password' => 'x' ] );

		$page = do_shortcode( '[wedocs template="directory"]' );

		foreach ( [ 'Hidden', 'Later', 'Locked excerpt', 'Locked words', 'Take a payment' ] as $kept ) {
			$this->assertStringNotContainsString( $kept, $page );
		}

		$this->assertStringContainsString( "wedocs-home-doc-$locked[0]", $page, 'As in Cards: its page asks for the password.' );
	}

	public function test_directory_follows_its_options() {
		$this->tree();
		$this->store( [ 'home' => 'directory', 'heading' => 'Our <docs>', 'columns' => 4 ] );

		$page = do_shortcode( '[wedocs]' );

		$this->assertStringContainsString( 'Our &lt;docs&gt;</h2>', $page );
		$this->assertStringContainsString( 'wedocs-fe-directory__list--4', $page );
		$this->assertStringContainsString( '1 article', $page );
		$this->assertStringNotContainsString( 'wedocs-home-letters', $page, 'One letter needs no bar.' );

		$this->store( [ 'home' => 'directory', 'icons' => 'off', 'count' => 'off' ] );
		$page = do_shortcode( '[wedocs]' );

		$this->assertStringNotContainsString( '1 article', $page );
		$this->assertStringNotContainsString( '<svg class="wedocs-fe-icon" ', $page );
	}

	public function test_an_icon_that_is_not_ours_draws_nothing() {
		[ $doc ] = $this->tree();
		update_post_meta( $doc, '_wedocs_icon', '"><script>alert(1)</script>' );

		foreach ( [ 'cards', 'help-desk', 'directory' ] as $template ) {
			$this->assertStringNotContainsString( 'alert(1)', do_shortcode( "[wedocs template=\"$template\"]" ) );
		}
	}

	public function test_help_desk_asks_the_database_little_more_than_cards() {
		global $wpdb;

		$count = static function ( $template ) use ( $wpdb ) {
			wp_cache_flush();
			$before = $wpdb->num_queries;
			do_shortcode( "[wedocs template=\"$template\"]" );

			return $wpdb->num_queries - $before;
		};

		for ( $i = 0; $i < 12; $i++ ) {
			$this->tree();
		}

		// Each doc's sections are a query of their own, as in Cards; nothing else is.
		$this->assertLessThanOrEqual( $count( 'cards' ) + 4, $count( 'help-desk' ) );
		$this->assertLessThanOrEqual( $count( 'cards' ) + 4, $count( 'directory' ) );
	}
}
