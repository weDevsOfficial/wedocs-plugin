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

	public function test_docs_open_in_the_same_tab_unless_a_new_one_is_asked_for() {
		$doc = self::factory()->post->create( [ 'post_type' => 'docs', 'post_title' => 'Handbook' ] );
		self::factory()->post->create( [ 'post_type' => 'docs', 'post_parent' => $doc ] );

		foreach ( [ 'cards', 'help-desk', 'tiles', 'directory' ] as $template ) {
			$this->assertStringNotContainsString( '_blank', do_shortcode( "[wedocs template=\"$template\"]" ), $template );
			$this->assertStringContainsString( 'target="_blank"', do_shortcode( "[wedocs template=\"$template\" new_tab=\"yes\"]" ), $template );
			$this->assertStringNotContainsString( '_blank', do_blocks( "<!-- wp:wedocs/wedocs-docs-grid {\"template\":\"$template\"} /-->" ), $template );
		}

		// The settings decide for the shortcodes and blocks that say nothing.
		update_option( 'wedocs_settings', [ 'templates' => [ 'new_tab' => 'on' ] ] );
		$this->assertStringContainsString( 'target="_blank"', do_shortcode( '[wedocs]' ) );
		$this->assertStringContainsString( 'target="_blank"', do_blocks( '<!-- wp:wedocs/wedocs-docs-grid {"template":"tiles"} /-->' ) );
		$this->assertStringNotContainsString( '_blank', do_shortcode( '[wedocs new_tab="no"]' ) );

		update_option( 'wedocs_settings', [ 'templates' => [ 'new_tab' => 'off' ] ] );
		$this->assertStringNotContainsString( '_blank', do_shortcode( '[wedocs]' ) );
		add_filter( 'wedocs_docs_home_open_in_new_tab', '__return_true' );
		$this->assertStringContainsString( 'target="_blank"', do_shortcode( '[wedocs]' ) );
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
		$this->use_theme( 'twentytwentyone' );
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
	 * Astra, Hello Elementor and most classic themes give a page its full width: "wide" goes over its edge there.
	 */
	public function test_no_template_goes_over_the_page_of_a_classic_theme() {
		$this->tree();
		$this->use_theme( 'astra' );

		foreach ( [ 'cards" col="3', 'help-desk', 'tiles', 'directory' ] as $template ) {
			$page = do_shortcode( "[wedocs template=\"$template\"]" );

			$this->assertStringContainsString( 'wedocs-shortcode-wrap', $page );
			$this->assertFalse( strpos( $page, 'alignwide' ), $template );
		}
	}

	/**
	 * Say that the site has another theme. None of its files are needed.
	 *
	 * @param string $theme Folder of the theme.
	 *
	 * @return void
	 */
	private function use_theme( $theme ) {
		add_filter( 'template', static fn() => $theme );
		add_filter( 'stylesheet', static fn() => $theme );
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

		foreach ( [ '<rect', 'About money.', '1 article', 'wedocs-home-popular', 'wedocs-fe-desk__pattern', 'wedocs-home-trending', 'wedocs-home-recent', 'wedocs-home-categories', 'topics--dark', 'Browse by product' ] as $gone ) {
			$this->assertStringNotContainsString( $gone, $page );
		}
	}

	public function test_help_desk_shows_the_most_read_articles_as_cards_the_reader_may_read() {
		[ , , $article ] = $this->tree();
		[ , , $locked ]  = $this->tree();
		[ , , $hidden ]  = $this->tree();

		wp_update_post( [ 'ID' => $article, 'post_title' => 'A <i>& B' ] );
		wp_update_post( [ 'ID' => $locked, 'post_password' => 'x' ] );
		wp_update_post( [ 'ID' => $hidden, 'post_status' => 'private' ] );

		foreach ( [ $article, $locked, $hidden ] as $id ) {
			update_post_meta( $id, AnalyticsStore::VIEWS_META, 5 );
		}

		$this->store( [ 'home' => 'help-desk', 'trending' => 'on', 'dark_topics' => 'on' ] );
		$page = do_shortcode( '[wedocs]' );

		$this->assertStringContainsString( "data-testid=\"wedocs-home-trending-$article\"", $page );
		$this->assertStringNotContainsString( '<i>', $page );
		$this->assertStringNotContainsString( "wedocs-home-trending-$locked", $page );
		$this->assertStringNotContainsString( "wedocs-home-trending-$hidden", $page );
		$this->assertStringNotContainsString( 'data-testid="wedocs-home-popular"', $page, 'The cards stand in for the links.' );
		$this->assertStringContainsString( 'wedocs-fe-desk__topics--dark', $page );

		delete_post_meta( $article, AnalyticsStore::VIEWS_META );
		$this->assertStringNotContainsString( 'wedocs-home-trending', do_shortcode( '[wedocs]' ), 'Nothing without a view.' );
	}

	public function test_help_desk_shows_the_parts_that_are_on() {
		[ $doc, $section, $article ]    = $this->tree();
		[ , $hidden_section, $hidden ]  = $this->tree( [ 'post_title' => 'Second' ] );
		wp_update_post( [ 'ID' => $hidden_section, 'post_status' => 'private' ] );
		wp_update_post( [ 'ID' => $hidden, 'post_status' => 'private' ] );

		$this->store( [ 'home' => 'help-desk', 'recent' => 'on', 'categories' => 'on' ] );
		$page = do_shortcode( '[wedocs]' );

		$this->assertStringContainsString( "data-testid=\"wedocs-home-recent-$article\"", $page );
		$this->assertStringContainsString( "data-testid=\"wedocs-home-categories-$section\"", $page );
		$this->assertStringContainsString( 'wedocs-fe-desk__note">Payments</span>', $page, 'Two docs can have a section of the same name.' );
		$this->assertStringContainsString( 'Browse by product</h3>', $page );
		$this->assertStringContainsString( "wedocs-home-doc-$doc\"", $page );
		$this->assertStringNotContainsString( "wedocs-home-recent-$hidden\"", $page );
		$this->assertStringNotContainsString( "wedocs-home-categories-$hidden_section\"", $page );

		$this->store( [ 'home' => 'help-desk', 'products' => 'off' ] );
		$this->assertStringNotContainsString( 'data-testid="wedocs-home-list"', do_shortcode( '[wedocs]' ) );
	}

	public function test_the_cards_of_help_desk_are_the_same_queries_for_few_and_many_articles() {
		global $wpdb;

		$this->store( [ 'home' => 'help-desk', 'trending' => 'on', 'recent' => 'on', 'categories' => 'on' ] );

		$add   = function () {
			update_post_meta( $this->tree()[2], AnalyticsStore::VIEWS_META, 5 );
		};
		$count = static function ( $list = '' ) use ( $wpdb ) {
			wp_cache_flush();
			$before = $wpdb->num_queries;
			$page   = do_shortcode( "[wedocs $list]" );

			return [ $wpdb->num_queries - $before, preg_match_all( '/data-testid="wedocs-home-trending-\d/', $page ) ];
		};

		$other = $this->tree()[0];
		$add();
		$few     = $count();
		$few_out = $count( "exclude=\"$other\"" );
		array_map( $add, range( 1, 14 ) );
		$many = $count();

		$this->assertSame( [ 1, 10 ], [ $few[1], $many[1] ] );
		$this->assertLessThanOrEqual( $few[0] + 2, $many[0] );
		// The docs above the articles are not on this page of the list, so nothing else has loaded them.
		$this->assertLessThanOrEqual( $few[0] + 4, $count( 'paginate="1"' )[0] );
		$this->assertLessThanOrEqual( $few_out[0] + 4, $count( "exclude=\"$other\" paginate=\"1\"" )[0] );
	}

	public function test_help_desk_takes_articles_from_the_docs_of_its_list_only() {
		[ $doc, $section, $article ] = $this->tree();
		[ $other, , $outside ]       = $this->tree();
		$empty                       = self::factory()->post->create( [ 'post_type' => 'docs' ] );
		// More than are asked for, all read more often than the one of the list.
		$busy = self::factory()->post->create_many( 51, [ 'post_type' => 'docs', 'post_parent' => $other ] );

		foreach ( [ $article => 1, $outside => 99 ] + array_fill_keys( $busy, 50 ) as $id => $views ) {
			update_post_meta( $id, AnalyticsStore::VIEWS_META, $views );
		}

		foreach ( [ 'trending="on" recent="on"' => [ 'trending', 'recent' ], '' => [ 'popular' ] ] as $parts => $names ) {
			$page = fn( $list ) => do_shortcode( "[wedocs template=\"help-desk\" $parts $list]" );

			foreach ( [ "include=\"$doc\"", "exclude=\"$other\"", "include=\"$doc\" exclude=\"$doc\"" ] as $list ) {
				foreach ( $names as $name ) {
					preg_match_all( "/data-testid=\"wedocs-home-$name-(\d+)\"/", $page( $list ), $found );
					// The section was changed too, but nobody has read it.
					$this->assertEqualsCanonicalizing( 'recent' === $name ? [ $section, $article ] : [ $article ], $found[1], "$name, $list" );
				}
			}

			foreach ( $names as $name ) {
				// The article that was read most is not among the last ones that were changed.
				$first = 'recent' === $name ? max( $busy ) : $outside;
				$this->assertStringContainsString( "wedocs-home-$name-$first\"", $page( '' ) );
				$this->assertStringContainsString( "wedocs-home-$name-$first\"", $page( "include=\"$other\"" ) );
				$this->assertStringNotContainsString( "wedocs-home-$name", $page( "include=\"$empty\"" ), 'Nothing below it.' );
			}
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

	public function test_tiles_has_every_section_of_every_doc_and_nothing_closed() {
		[ $doc, $section, $article ] = $this->tree();
		$locked                      = $this->tree( [ 'post_title' => 'Locked', 'post_excerpt' => 'Locked excerpt', 'post_content' => 'Locked words', 'post_password' => 'x' ] );
		$this->tree( [ 'post_title' => 'Hidden', 'post_status' => 'private' ] );
		self::factory()->post->create( [ 'post_type' => 'docs', 'post_title' => 'Later', 'post_parent' => $doc, 'post_status' => 'draft' ] );
		$bare = self::factory()->post->create( [ 'post_type' => 'docs', 'post_title' => 'Bare <b>', 'post_parent' => $doc ] );
		update_post_meta( $section, '_wedocs_icon', 'credit-card' );

		$page = do_shortcode( '[wedocs template="tiles"]' );

		foreach ( [ "wedocs-home-doc-$doc", "wedocs-home-section-$section", "wedocs-home-section-$bare", "wedocs-home-doc-$locked[0]", '<rect width="20" height="14"', 'About money.', '>1 article<', 'Bare &lt;b&gt;' ] as $there ) {
			$this->assertStringContainsString( $there, $page, $there );
		}

		foreach ( [ 'Hidden', 'Later', 'Locked excerpt', 'Locked words', 'Take a payment', '0 articles' ] as $kept ) {
			$this->assertStringNotContainsString( $kept, $page, $kept );
		}

		$this->store( [ 'home' => 'tiles', 'icons' => 'off', 'text' => 'off', 'count' => 'off', 'columns' => 4, 'heading' => 'All of it' ] );
		$page = do_shortcode( '[wedocs]' );

		$this->assertStringContainsString( 'wedocs-fe-tiles__list--4', $page );
		$this->assertStringContainsString( 'All of it</h2>', $page );

		foreach ( [ 'wedocs-fe-tiles__icon', 'About money.', '1 article' ] as $gone ) {
			$this->assertStringNotContainsString( $gone, $page );
		}
	}

	/**
	 * @dataProvider texts
	 */
	public function test_the_short_text_of_a_doc_reads_as_a_sentence( $content, $text ) {
		$home = wedocs_get_container()->get( \WeDevs\WeDocs\Services\DocsHome::class );

		$this->assertSame( $text, $home->summary( self::factory()->post->create_and_get( [ 'post_type' => 'docs', 'post_excerpt' => '', 'post_content' => $content ] ) ) );
	}

	public function texts() {
		return [
			'headings are left out' => [ '<h2 class="x">Before</h2><p>You need a key.</p><h3>Steps</h3><ul><li>Open it.</li><li>Paste.</li></ul>', 'You need a key. Open it. Paste.' ],
			'one word stays one'    => [ '<p>Un<b>do</b> it<br>now</p>', 'Undo it now' ],
			'only a heading'        => [ '<h2>Before</h2>', '' ],
		];
	}

	/**
	 * A doc stores the name of its icon, and before it the set when it is not Lucide.
	 */
	public function test_every_icon_is_in_both_sets() {
		$all  = \WeDevs\WeDocs\Frontend\Icons::all();
		$huge = array_filter( $all, static fn( $name ) => str_starts_with( $name, 'hugeicons:' ), ARRAY_FILTER_USE_KEY );

		$this->assertCount( count( $all ) / 2, $huge );

		foreach ( $huge as $name => [ $words, $shapes ] ) {
			$other = $all[ substr( $name, 10 ) ];

			$this->assertSame( $other[0], $words, $name );
			$this->assertNotEmpty( $shapes, $name );
			$this->assertNotSame( $other[1], $shapes, $name );
			$this->assertSame( [], array_diff( array_column( $shapes, 0 ), [ 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon' ] ), $name );
		}

		[ $doc ] = $this->tree();
		$drawn   = [];

		foreach ( [ 'credit-card', 'hugeicons:credit-card' ] as $name ) {
			update_post_meta( $doc, '_wedocs_icon', $name );
			preg_match( '#<h3 class="wedocs-fe-tiles__title">(<svg.+?</svg>)#s', do_shortcode( '[wedocs template="tiles"]' ), $found );
			$drawn[] = $found[1];
		}

		$this->assertNotSame( $drawn[0], $drawn[1] );
	}

	/**
	 * @dataProvider themes
	 */
	public function test_the_docs_take_the_colour_of_the_theme_when_told_to( $button, array $palette, $color, $text = '#ffffff' ) {
		$theme = static function ( $data ) use ( $button, $palette ) {
			$json = [ 'version' => 2 ];

			if ( $button ) {
				$json['styles']['elements']['button']['color']['background'] = $button;
			}

			foreach ( $palette as $slug => $value ) {
				$json['settings']['color']['palette'][] = [ 'slug' => $slug, 'name' => $slug, 'color' => $value ];
			}

			return $data->update_with( $json );
		};
		add_filter( 'wp_theme_json_data_theme', $theme );
		wp_clean_theme_json_cache();

		$this->store( [] );
		$this->assertSame( '#3B82F6', wedocs_get_search_modal_active_colors()['active_primary_color'], 'Off until someone chooses it.' );

		$this->store( [ 'theme_color' => 'on' ] );
		// The service reads the theme once for each page.
		remove_all_filters( 'wedocs_search_modal_active_colors' );
		$this->templates()->register_hooks();
		$picked = wedocs_get_search_modal_active_colors();
		$css    = \WeDevs\WeDocs\Frontend\Colors::css();

		remove_filter( 'wp_theme_json_data_theme', $theme );
		wp_clean_theme_json_cache();

		$this->assertSame( $color ? $color : '#3B82F6', $picked['active_primary_color'] );
		$this->assertStringContainsString( $color ? "--wedocs-fe-primary:$color;--wedocs-fe-primary-text:$text;" : '', $css );
		$this->assertSame( ! $color, '' === $css );
	}

	public function themes() {
		return [
			'colour of its buttons'       => [ '#7A00DF', [ 'primary' => '#111111' ], '#7a00df' ],
			'by the name in its palette'  => [ 'var(--wp--preset--color--mine)', [ 'mine' => '#0a7d33' ], '#0a7d33' ],
			'a light one has black on it' => [ '#ffd700', [], '#ffd700', '#000000' ],
			'see-through, as it looks'    => [ '#000000bf', [], '#404040' ],
			'white buttons'               => [ '#ffffff', [ 'accent' => '#b3261e' ], '#b3261e' ],
			'no colour for its buttons'   => [ '', [ 'other' => '#123456', 'primary' => '#b3261e' ], '#b3261e' ],
			'none that can be read'       => [ 'color-mix(in srgb, red, blue)', [ 'primary' => 'var(--x)' ], '' ],
		];
	}

	public function test_a_colour_for_the_theme_from_a_filter_must_be_a_colour() {
		$this->store( [ 'theme_color' => 'on' ] );

		foreach ( [ '#0a7d33' => '#0a7d33', '#000;}body{display:none' => '', 'red' => '' ] as $given => $taken ) {
			$give = static fn() => $given;
			add_filter( 'wedocs_theme_color', $give );
			$this->assertSame( $taken, $this->templates()->theme_color() );
			remove_filter( 'wedocs_theme_color', $give );
		}
	}

	public function test_an_icon_that_is_not_ours_draws_nothing() {
		[ $doc ] = $this->tree();
		update_post_meta( $doc, '_wedocs_icon', '"><script>alert(1)</script>' );

		foreach ( [ 'cards', 'help-desk', 'tiles', 'directory' ] as $template ) {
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

		$this->tree();
		$few = $count( 'cards' );

		for ( $i = 0; $i < 12; $i++ ) {
			$this->tree();
		}

		// Twelve more docs with 24 below them are more rows, not more queries.
		$this->assertLessThanOrEqual( $few + 2, $count( 'cards' ) );
		$this->assertLessThanOrEqual( $count( 'cards' ) + 4, $count( 'help-desk' ) );
		$this->assertLessThanOrEqual( $count( 'cards' ) + 4, $count( 'directory' ) );
		$this->assertLessThanOrEqual( $count( 'cards' ) + 4, $count( 'tiles' ) );
	}
}
