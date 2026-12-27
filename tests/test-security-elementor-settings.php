<?php
/**
 * Security regression tests: no setting of an Elementor widget can carry a script to the site.
 *
 * A contributor writes the settings of a widget, and an administrator opens the
 * page. This was reported three times, for the Docs Grid, the Search Modal and
 * the Table of Contents, one setting at a time; this takes every control of every
 * widget in the folder, also of one that is added later.
 *
 * @package WeDocs
 */

/**
 * Each control of a widget gets something that would run.
 */
class WeDocs_Security_Elementor_Settings_Test extends WeDocs_Security_TestCase {

	use WeDocs_Security_Fixtures;

	/**
	 * Every widget in the folder.
	 *
	 * @return array[]
	 */
	public function data_widgets() {
		return array_map(
			static fn( $file ) => [ basename( $file, '.php' ) ],
			glob( dirname( __DIR__ ) . '/includes/Elementor/Widgets/*.php' )
		);
	}

	/**
	 * A setting with an attack in it, in the shape of its default.
	 *
	 * @param mixed  $default Default of the control.
	 * @param string $attack  Attack.
	 *
	 * @return mixed
	 */
	private function poisoned( $default, $attack ) {
		if ( ! is_array( $default ) ) {
			return $attack;
		}

		array_walk_recursive(
			$default,
			static function ( &$leaf ) use ( $attack ) {
				$leaf = $attack;
			}
		);

		// What Elementor stores for a link, an icon, a slider and a box of four sides.
		return $default + array_fill_keys( [ 'url', 'value', 'library', 'size', 'unit', 'top', 'right', 'bottom', 'left' ], $attack );
	}

	/**
	 * One control after the other gets each attack, on the site and in the editor.
	 *
	 * @dataProvider data_widgets
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 *
	 * @param string $name File of the widget, without `.php`.
	 */
	public function test_no_setting_of_a_widget_runs_what_somebody_wrote( $name ) {
		require_once __DIR__ . '/support/fake-elementor-widgets.php';
		require_once dirname( __DIR__ ) . "/includes/Elementor/Widgets/$name.php";

		$class  = "WeDevs\\WeDocs\\Elementor\\Widgets\\$name";
		$widget = new $class();

		$this->assertNotEmpty( $widget->controls, 'The stand-in for Elementor has to see the controls.' );

		// A doc with something before, after, above and below it, and headings.
		$doc     = $this->make_doc( 'DOC' );
		$section = $this->make_doc( 'SECTION', 'publish', $doc );
		$this->make_doc( 'BEFORE', 'publish', $section, [ 'menu_order' => 1 ] );
		$article = $this->make_doc( 'ARTICLE', 'publish', $section, [ 'menu_order' => 2, 'post_content' => '<h2>One</h2><p>Text</p><h3>Two</h3>' ] );
		$this->make_doc( 'AFTER', 'publish', $section, [ 'menu_order' => 3 ] );
		$this->make_doc( 'BELOW', 'publish', $article );

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$this->go_to( get_permalink( $article ) );
		the_post();

		$defaults = array_map( static fn( $control ) => $control['default'] ?? '', $widget->controls );
		$all_on   = array_map(
			static fn( $control ) => \Elementor\Controls_Manager::SWITCHER === ( $control['type'] ?? '' ) ? ( $control['return_value'] ?? 'yes' ) : ( $control['default'] ?? '' ),
			$widget->controls
		);
		$tags     = static fn( $html ) => preg_match_all( '/<(script|iframe|object|embed)\b/i', $html );
		$draw     = static function ( $settings, $editing ) use ( $widget, $article ) {
			\Elementor\Plugin::$instance->state = [ $editing, $editing ? $article : 0 ];
			$widget->settings                   = $settings;

			return $widget->draw();
		};

		foreach ( [ 'as it comes' => $defaults, 'everything on' => $all_on ] as $state => $base ) {
			foreach ( [ false, true ] as $editing ) {
				$plain = $tags( $draw( $base, $editing ) );

				foreach ( array_keys( $widget->controls ) as $id ) {
					foreach ( array_merge( $this->attacks, [ 'iframe', 'img src=x onerror=run(9)' ] ) as $attack ) {
						$html  = $draw( [ $id => $this->poisoned( $defaults[ $id ], $attack ) ] + $base, $editing );
						$where = "$name, $id, $state" . ( $editing ? ', in the editor' : '' ) . ": $attack";

						$this->assertSame( [], $this->running( $html ), $where );
						$this->assertLessThanOrEqual( $plain, $tags( $html ), $where );
						$this->assertDoesNotMatchRegularExpression( '/<img src=x/', $html, $where );
					}
				}
			}
		}
	}

	/**
	 * The stand-in must not hide a hole: a widget that prints a setting as it is fails.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_the_check_sees_a_widget_that_prints_a_setting_as_it_is() {
		require_once __DIR__ . '/support/fake-elementor-widgets.php';

		$widget = new class() extends \Elementor\Widget_Base {
			protected function register_controls() {
				$this->add_control( 'label', [ 'type' => 'text', 'default' => 'Help' ] );
			}

			protected function render() {
				echo '<a title="' . $this->get_settings_for_display()['label'] . '">x</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- on purpose.
			}
		};

		$widget->settings = [ 'label' => '" onmouseover="run(9)" x="' ];

		$this->assertNotSame( [], $this->running( $widget->draw() ) );
	}
}
