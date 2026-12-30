<?php
/**
 * Security regression tests: what a visitor writes into an address is never run as a shortcode.
 *
 * @package WeDocs
 */

/**
 * The links to the other pages of a list repeat the arguments of the request,
 * and WordPress looks for shortcodes in the content after the blocks are
 * drawn. A page builder does it once more with the output of a shortcode,
 * and decodes entities on the way.
 */
class WeDocs_Security_Request_In_Content_Test extends WeDocs_Security_TestCase {

	/**
	 * Attributes each run of the probe shortcode got.
	 *
	 * @var array[]
	 */
	private $runs = [];

	/**
	 * Three docs, and a shortcode that tells when it runs.
	 */
	public function set_up() {
		parent::set_up();

		foreach ( [ 'A', 'B', 'C' ] as $name ) {
			$this->make_doc( $name );
		}

		add_shortcode(
			'probe',
			function ( $atts ) {
				$this->runs[] = $atts;

				return 'PROBE';
			}
		);
	}

	/**
	 * Remove the shortcode.
	 */
	public function tear_down() {
		remove_shortcode( 'probe' );
		parent::tear_down();
	}

	/**
	 * Content that lists docs a few at a time.
	 *
	 * @return array[]
	 */
	public function data_lists() {
		return [
			'Docs Grid block' => [ '<!-- wp:wedocs/wedocs-docs-grid {"docsPerPage":"2"} /-->', 'wedocs_paged' ],
			'[wedocs]'        => [ '[wedocs items="2" paginate="2"]', 'wedocs_page' ],
		];
	}

	/**
	 * The address holds the origin of the site before the shortcode: esc_url() keeps the brackets then.
	 *
	 * @dataProvider data_lists
	 *
	 * @param string $content Content of the page.
	 * @param string $arg     Argument with the page number.
	 */
	public function test_a_shortcode_in_the_address_does_not_run( $content, $arg ) {
		$page = self::factory()->post->create(
			[
				'post_type'    => 'page',
				'post_content' => $content,
			]
		);
		$key  = rawurlencode( 'q[' . home_url( '/x' ) . "[probe%3D\u{A0}src%3Dhttps://example.net\u{A0}]" );

		$this->go_to( "/?page_id=$page&$key=1&" . rawurlencode( ']' ) . '=1' );
		$this->assertTrue( have_posts() );
		the_post();

		$html = apply_filters( 'the_content', get_the_content() );
		$html = do_shortcode( html_entity_decode( $html ) );

		$this->assertStringContainsString( $arg . '=2', $html, 'The list has a second page.' );
		$this->assertSame( [], $this->runs );
		$this->assertStringNotContainsString( '[probe', $html );
	}

	/**
	 * A browser can send a cookie as a list. A block that takes it for text ended the page with an error.
	 */
	public function test_no_block_breaks_on_a_cookie_that_is_a_list() {
		$names = [];

		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( WEDOCS_PATH . '/includes' ) ) as $file ) {
			if ( 'php' === $file->getExtension() ) {
				$names[] = $file->getPathname();
			}
		}

		$code = implode( '', array_map( 'file_get_contents', array_merge( $names, glob( WEDOCS_PATH . '/src/blocks/*/render.php' ), glob( WEDOCS_PATH . '/templates/*.php' ) ) ) );
		preg_match_all( '/\$_COOKIE\[\s*[\'"]([\w-]+)[\'"]/', $code, $found );
		$cookies = array_unique( array_merge( $found[1], [ \WeDevs\WeDocs\Stores\FeedbackStore::VOTED_DOCS ] ) );

		$this->assertContains( 'wedocs_response', $cookies );

		$doc = $this->make_doc( 'ARTICLE', 'publish', $this->make_doc( 'SECTION', 'publish', $this->make_doc( 'DOC' ) ) );
		$this->go_to( get_permalink( $doc ) );
		the_post();

		foreach ( [ [ '5' ], [ 'a' => [ 'b' => '5' ] ] ] as $list ) {
			$_COOKIE = array_fill_keys( $cookies, $list );

			foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $block ) {
				if ( 0 === strpos( $name, 'wedocs/' ) ) {
					$this->assertIsString( render_block( [ 'blockName' => $name, 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [] ] ), $name );
				}
			}

			$this->assertIsString( do_shortcode( '[wedocs]' ) );
			$this->assertFalse( wedocs_get_container()->get( \WeDevs\WeDocs\Stores\FeedbackStore::class )->has_voted( $doc, 0, '' ) );
		}

		$_COOKIE = [];
	}

	/**
	 * Elementor gives the ID of an element as it was stored, and a contributor can store one.
	 */
	public function test_no_widget_prints_the_id_of_its_element_unescaped() {
		foreach ( glob( WEDOCS_PATH . '/includes/Elementor/Widgets/*.php' ) as $file ) {
			$this->assertDoesNotMatchRegularExpression( '/echo\s+\$(this->get_id\(\)|widget_id)/', file_get_contents( $file ), basename( $file ) );
		}
	}
}
