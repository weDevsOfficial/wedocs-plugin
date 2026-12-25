<?php

use WeDevs\WeDocs\Frontend\Markdown;
use WeDevs\WeDocs\Frontend\MarkdownPages;

/**
 * The docs as Markdown: Frontend\MarkdownPages and Frontend\Markdown.
 */
class WeDocs_Markdown_Pages_Test extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();

		$this->set_permalink_structure( '/%postname%/' );
		// The change drops the addresses of post types.
		( new ReflectionClass( \WeDevs\WeDocs\Post_Types::class ) )->newInstanceWithoutConstructor()->register_post_type();
		flush_rewrite_rules();
	}

	public function tear_down() {
		unset( $_SERVER['HTTP_ACCEPT'] );

		parent::tear_down();
	}

	private function pages() {
		return wedocs_get_container()->get( MarkdownPages::class );
	}

	private function make( $title, $parent = 0, array $more = [] ) {
		return self::factory()->post->create( $more + [ 'post_type' => 'docs', 'post_title' => $title, 'post_parent' => $parent, 'post_content' => "<p>Text of $title</p>", 'post_excerpt' => '' ] );
	}

	private function md( $id ) {
		return untrailingslashit( get_permalink( $id ) ) . '.md';
	}

	/**
	 * Whether a request gets Markdown, once everything that may refuse the page has run.
	 */
	private function is_answered( $url ) {
		$this->go_to( $url );
		do_action( 'template_redirect' );

		return $this->pages()->is_asked();
	}

	/**
	 * @dataProvider html
	 */
	public function test_html_becomes_markdown( $html, $markdown ) {
		$this->assertSame( $markdown, Markdown::from_html( $html, 'https://example.org/docs/a/' ) );
	}

	public function html() {
		return [
			'nothing'          => [ " \n", '' ],
			'words'            => [ 'Größe & 日本', 'Größe & 日本' ],
			'text'             => [ "<h2 id=x>Set  up</h2>\n<p>Some <strong>bold </strong>and <em>soft</em> <code>a &lt; b</code>.<br>Next</p>", "## Set up\n\nSome **bold** and *soft* `a < b`.\nNext" ],
			'links'            => [ '<p><a href="/b/#c">B</a> <a href="mailto:a@b.co">mail</a> <a href="javascript:alert(1)">bad</a> <img src="/i.png" alt="An [i]"></p>', '[B](https://example.org/b/#c) [mail](mailto:a@b.co) bad ![An \[i\]](https://example.org/i.png)' ],
			'lists'            => [ '<ul><li>One<ol start="3"><li>Deep</li><li>Er</li></ol></li><li><p>Two</p></li></ul>', "- One\n  3. Deep\n  4. Er\n- Two" ],
			'code as it is'    => [ "<pre><code>if (a) {\n    b &amp;&amp; c;\n}\n</code></pre>", "```\nif (a) {\n    b && c;\n}\n```" ],
			'table'            => [ '<figure><table><thead><tr><th>A</th><th>B</th></tr></thead><tbody><tr><td>1|2</td><td>x<br>y</td></tr></tbody></table></figure>', "| A | B |\n| --- | --- |\n| 1\\|2 | x y |" ],
			'quote'            => [ '<blockquote><p>One</p><p>Two</p></blockquote>', "> One\n>\n> Two" ],
			'not the controls' => [ '<p>Keep</p><script>x()</script><style>p{}</style><div class="article-child well"><p>List</p></div><form><p>F</p></form><p hidden>H</p>', 'Keep' ],
		];
	}

	public function test_a_doc_answers_at_its_address_with_md() {
		$doc     = $this->make( 'Pay [now] &amp; later' );
		$section = $this->make( 'Start', $doc, [ 'post_excerpt' => 'How to start.' ] );
		$this->make( 'Draft', $doc, [ 'post_status' => 'draft' ] );
		$this->make( 'Hidden', $doc, [ 'post_status' => 'private' ] );

		$this->assertTrue( $this->is_answered( $this->md( $section ) ) );
		$this->assertSame( $section, get_queried_object_id() );
		$this->assertFalse( $this->pages()->keep_address( get_permalink( $section ) ) );
		$this->assertTrue( $this->is_answered( $this->md( $doc ) . '?utm=1' ) );
		$this->assertSame(
			"# Pay [now] & later\n\nText of Pay [now] &amp; later\n\n## Articles\n\n- [Start](" . $this->md( $section ) . '): How to start.',
			str_replace( 'Text of Pay [now] & later', 'Text of Pay [now] &amp; later', $this->pages()->doc( get_post( $doc ) ) )
		);
		$this->assertFalse( $this->is_answered( get_permalink( $doc ) ), 'Its page stays a page.' );
	}

	public function test_only_a_doc_has_such_an_address() {
		$page = self::factory()->post->create( [ 'post_type' => 'page', 'post_title' => 'About' ] );

		foreach ( [ $this->md( $page ), home_url( '/docs/nothing.md' ), home_url( '/.md' ) ] as $url ) {
			$this->assertFalse( $this->is_answered( $url ), $url );
			$this->assertStringContainsString( '.md', $_SERVER['REQUEST_URI'], 'The address is left alone.' );
			$this->assertTrue( is_404(), $url );
		}
	}

	public function test_a_request_can_ask_for_it_at_the_address_of_the_page() {
		$doc                    = $this->make( 'Pay' );
		$_SERVER['HTTP_ACCEPT'] = 'text/markdown, text/html;q=0.9, */*';

		$this->assertTrue( $this->is_answered( get_permalink( $doc ) ) );
		$this->assertFalse( $this->is_answered( home_url( '/' ) ) );

		$_SERVER['HTTP_ACCEPT'] = 'text/html, */*';
		$this->assertFalse( $this->is_answered( get_permalink( $doc ) ) );
	}

	public function test_nobody_gets_a_doc_they_may_not_read() {
		$draft   = $this->make( 'Draft', 0, [ 'post_status' => 'draft', 'post_name' => 'draft' ] );
		$private = $this->make( 'Private', 0, [ 'post_status' => 'private' ] );
		$below   = $this->make( 'Below', $private );
		$under   = $this->make( 'Under', $draft );
		$urls    = [ home_url( '/docs/draft.md' ), home_url( '/docs/private.md' ), home_url( '/docs/private/below.md' ), home_url( '/docs/draft/under.md' ) ];

		foreach ( $urls as $url ) {
			$this->assertFalse( $this->is_answered( $url ), $url );
		}

		$_SERVER['HTTP_ACCEPT'] = 'text/markdown';
		foreach ( [ $private, $below, $under ] as $id ) {
			$this->assertFalse( $this->is_answered( get_permalink( $id ) ) );
		}
		unset( $_SERVER['HTTP_ACCEPT'] );

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$this->assertTrue( $this->is_answered( $urls[1] ), 'Who may read it gets it.' );
	}

	public function test_the_list_has_what_a_visitor_can_read_whoever_asks() {
		update_option( 'blogname', 'Shop &amp; Co' );
		$doc     = $this->make( 'Payments' );
		$section = $this->make( 'Start', $doc, [ 'menu_order' => 2 ] );
		$first   = $this->make( 'First', $doc, [ 'menu_order' => 1 ] );
		$deep    = $this->make( 'Deep', $section );
		$draft   = $this->make( 'Draft', 0, [ 'post_status' => 'draft' ] );
		$private = $this->make( 'Private', 0, [ 'post_status' => 'private' ] );
		$locked  = $this->make( 'Locked', 0, [ 'post_password' => 'x' ] );
		$vendor  = $this->make( 'Vendor' );
		update_post_meta( $vendor, \WeDevs\WeDocs\Stores\DocStore::VENDOR_META, '1' );

		foreach ( [ $draft, $private, $locked, $vendor ] as $closed ) {
			$this->make( "Below $closed", $closed );
		}

		$lines = [ "# Shop & Co", '## Payments' ];

		foreach ( [ $doc, $first, $section, $deep ] as $id ) {
			$title   = get_the_title( $id );
			$lines[] = "- [$title](" . $this->md( $id ) . "): Text of $title";
		}

		foreach ( [ 0, self::factory()->user->create( [ 'role' => 'administrator' ] ) ] as $user ) {
			wp_set_current_user( $user );
			$list = array_values( array_filter( explode( "\n", $this->pages()->all() ), static fn( $line ) => '' !== $line && '>' !== $line[0] ) );
			$this->assertSame( $lines, $list );
		}
	}

	public function test_the_list_asks_the_database_the_same_for_any_number_of_docs() {
		$count = function () {
			wp_cache_flush();
			$this->pages()->all();
			$before = get_num_queries();
			wp_cache_flush();
			$this->pages()->all();

			return get_num_queries() - $before;
		};
		$add   = function () {
			$section = $this->make( 'Section', $this->make( 'Doc' ) );
			$this->make( 'Article', $section );
		};

		$add();
		$few = $count();
		$add();
		$add();
		$add();

		$this->assertSame( $few, $count() );
	}

	public function test_reading_the_markdown_counts_no_view() {
		$doc  = $this->make( 'Pay' );
		$view = [ wedocs_get_container()->get( \WeDevs\WeDocs\Services\Analytics::class ), 'maybe_count_view' ];

		$this->go_to( get_permalink( $doc ) );
		$this->pages()->skip_count();
		$this->assertSame( 10, has_action( 'template_redirect', $view ) );

		$this->go_to( $this->md( $doc ) );
		$this->pages()->skip_count();
		$this->assertFalse( has_action( 'template_redirect', $view ) );
	}

	public function test_it_can_be_turned_off() {
		$doc = $this->make( 'Pay' );
		$this->go_to( get_permalink( $doc ) );
		$this->assertStringContainsString( 'type="text/markdown" href="' . $this->md( $doc ) . '"', get_echo( [ $this->pages(), 'print_link' ] ) );

		update_option( 'wedocs_settings', [ 'general' => [ 'markdown' => 'off' ] ] );
		$_SERVER['HTTP_ACCEPT'] = 'text/markdown';

		$this->assertFalse( $this->is_answered( $this->md( $doc ) ) );
		$this->assertFalse( $this->is_answered( get_permalink( $doc ) ) );
		$this->assertSame( '', get_echo( [ $this->pages(), 'print_link' ] ) );
	}
}
