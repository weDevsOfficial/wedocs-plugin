<?php
/**
 * Security regression tests: no setting of a block can carry a script to the site.
 *
 * A contributor writes the settings of a block, and an administrator opens the
 * preview. Reported before for Quick Search, Sidebar, Table of Contents,
 * Helpful Modal, Helpful Feedback and Docs Grid, one setting at a time; this
 * tries every setting of every block, also of those that come later
 * (inventory items 44 to 50).
 *
 * @package WeDocs
 */

/**
 * Each text in the settings of a block is replaced with something that would run.
 */
class WeDocs_Security_Block_Settings_Test extends WeDocs_Security_TestCase {

	/**
	 * Ways out of HTML, an attribute, a stylesheet, a string and a template literal.
	 *
	 * @var string[]
	 */
	private $attacks = [
		'"><img src=x onerror=run(9)>',
		'" onmouseover="run(9)" x="',
		"' onmouseover='run(9)' x='",
		'</style></script><script>run(9)</script>',
		'";run(9);//',
		"';run(9);//",
		'`;run(9);//',
		'${run(9)}',
		'script',
		'javascript:run(9)',
	];

	/**
	 * Every block with a template in PHP.
	 *
	 * @return array[]
	 */
	public function data_blocks() {
		$blocks = [];

		foreach ( glob( dirname( __DIR__ ) . '/src/blocks/*/block.json' ) as $file ) {
			if ( is_readable( dirname( $file ) . '/render.php' ) ) {
				$block                    = json_decode( file_get_contents( $file ), true );
				$blocks[ $block['name'] ] = [ $block['name'] ];
			}
		}

		return $blocks;
	}

	/**
	 * Values that put an attack into a setting, or into each text inside it.
	 *
	 * @param array  $schema Schema of the attribute.
	 * @param string $attack Attack.
	 *
	 * @return array Values to try.
	 */
	private function values( $schema, $attack ) {
		$fallback = $schema['default'] ?? null;
		$types    = (array) ( $schema['type'] ?? 'string' );

		if ( array_intersect( [ 'object', 'array' ], $types ) ) {
			$filled = is_array( $fallback ) && $fallback ? $fallback : [ 'top' => '', 'color' => '', 'name' => '' ];

			array_walk_recursive(
				$filled,
				static function ( &$value ) use ( $attack ) {
					$value = is_bool( $value ) ? $value : $attack;
				}
			);

			return [ $filled, [ [ 'name' => $attack, 'value' => $attack ] ], [ $attack => $attack ], [ $attack ] ];
		}

		// WordPress drops a value of another type before the template sees it.
		return in_array( 'string', $types, true ) ? [ $attack ] : [];
	}

	/**
	 * What of the HTML would run the attack.
	 *
	 * @param string $html HTML of a block.
	 *
	 * @return string[]
	 */
	private function running( $html ) {
		$page = new DOMDocument();

		libxml_use_internal_errors( true );
		$page->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>' );
		libxml_clear_errors();

		$found = [];
		$xpath = new DOMXPath( $page );

		foreach ( $xpath->query( '//@*' ) as $attribute ) {
			$name = strtolower( $attribute->nodeName );

			if ( false !== strpos( $attribute->nodeValue, 'run(9)' ) && ( 0 === strpos( $name, 'on' ) || ( in_array( $name, [ 'href', 'src', 'action', 'formaction', 'xlink:href' ], true ) && preg_match( '/^\s*javascript:/i', $attribute->nodeValue ) ) ) ) {
				$found[] = "$name of <{$attribute->ownerElement->nodeName}>";
			}
		}

		foreach ( $xpath->query( '//script[not(@type) or not(contains(@type, "json"))]' ) as $script ) {
			// What is left once every whole string is gone got out of its string.
			$code = preg_replace( '/"(?:[^"\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\n]|\\\\.)*\'/', '', $script->nodeValue );

			if ( false !== strpos( $code, 'run(9)' ) ) {
				$found[] = 'a script';
			}
		}

		return $found;
	}

	/**
	 * One setting after the other gets each attack.
	 *
	 * @dataProvider data_blocks
	 *
	 * @param string $name Name of the block.
	 */
	public function test_no_setting_of_a_block_runs_what_somebody_wrote( $name ) {
		$block = WP_Block_Type_Registry::get_instance()->get_registered( $name );

		if ( ! $block ) {
			// Nobody can use it, and WordPress draws nothing for it.
			$this->assertSame( '', $this->draw( $name, [] ) );

			return;
		}

		$root    = $this->make_doc( 'DOC', 'publish', 0, [ 'post_content' => '<h2>One</h2><p>Text</p><h2>Two</h2>' ] );
		$section = $this->make_doc( 'SECTION', 'publish', $root );
		$this->make_doc( 'ARTICLE', 'publish', $section );
		$this->make_doc( 'NEXT' );
		$this->go_to( get_permalink( $section ) );
		the_post();

		$tried  = 0;
		$scheme = $block->attributes + [ 'className' => [ 'type' => 'string' ], 'style' => [ 'type' => 'object' ] ];

		foreach ( $scheme as $setting => $schema ) {
			foreach ( $this->attacks as $attack ) {
				foreach ( $this->values( $schema, $attack ) as $value ) {
					$html = $this->draw( $name, [ $setting => $value ] );

					$this->assertSame( [], $this->running( $html ), "$name, $setting: $attack" );
					++$tried;
				}
			}
		}

		$this->assertGreaterThan( 0, $tried );
	}

	/**
	 * The blocks that draw nothing without weDocs Pro.
	 *
	 * @return array[]
	 */
	public function data_pro_blocks() {
		return [
			[ 'wedocs/contributors' ],
			[ 'wedocs/social-share' ],
			[ 'wedocs/table-of-contents' ],
		];
	}

	/**
	 * The same for those, in a process of its own: a constant says that Pro is there.
	 *
	 * @dataProvider data_pro_blocks
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 *
	 * @param string $name Name of the block.
	 */
	public function test_no_setting_of_a_block_of_pro_runs_what_somebody_wrote( $name ) {
		define( 'WEDOCS_PRO_VERSION', WEDOCS_VERSION );

		$this->make_doc( 'PAGE', 'publish', 0, [ 'post_content' => '<h2>One</h2>' ] );
		$this->go_to( get_permalink( $this->docs['PAGE'] ) );
		the_post();
		$this->assertStringContainsString( '<div', $this->draw( $name, [] ), 'The block draws something.' );

		$this->test_no_setting_of_a_block_runs_what_somebody_wrote( $name );
	}

	/**
	 * The names of tags come from a list: what somebody wrote never becomes one.
	 *
	 * @dataProvider data_blocks
	 *
	 * @param string $name Name of the block.
	 */
	public function test_no_setting_of_a_block_names_a_tag_that_runs( $name ) {
		$block = WP_Block_Type_Registry::get_instance()->get_registered( $name );

		if ( ! $block ) {
			// Nobody can use it, and WordPress draws nothing for it.
			$this->assertSame( '', $this->draw( $name, [] ) );

			return;
		}

		$this->make_doc( 'SECTION', 'publish', $this->make_doc( 'DOC' ) );
		$this->go_to( get_permalink( $this->docs['DOC'] ) );
		the_post();

		$scripts = static fn( $html ) => preg_match_all( '/<(script|iframe|object|embed)\b/i', $html );
		$plain   = $scripts( $this->draw( $name, [] ) );

		foreach ( array_keys( $block->attributes ) as $setting ) {
			foreach ( [ 'script', 'iframe', 'img src=x onerror=run(9)' ] as $tag ) {
				$html = $this->draw( $name, [ $setting => $tag ] );

				$this->assertLessThanOrEqual( $plain, $scripts( $html ), "$name, $setting: $tag" );
				$this->assertDoesNotMatchRegularExpression( '/<img src=x/', $html, "$name, $setting" );
			}
		}
	}

	/**
	 * Draw a block as the site does.
	 *
	 * @param string $name       Name.
	 * @param array  $attributes Attributes.
	 *
	 * @return string
	 */
	private function draw( $name, $attributes ) {
		return (string) render_block(
			[
				'blockName'    => $name,
				'attrs'        => $attributes,
				'innerBlocks'  => [],
				'innerHTML'    => '',
				'innerContent' => [],
			]
		);
	}
}
