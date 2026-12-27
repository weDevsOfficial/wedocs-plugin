<?php
/**
 * A stand-in for Elementor that is enough to draw a widget: it keeps the
 * controls a widget registers and hands it the settings a test chose.
 *
 * Not together with fake-elementor.php in one process.
 *
 * @package WeDocs
 */

namespace Elementor {
	class Controls_Manager {
		const CHOOSE      = 'choose';
		const COLOR       = 'color';
		const DIMENSIONS  = 'dimensions';
		const HEADING     = 'heading';
		const ICONS       = 'icons';
		const NUMBER      = 'number';
		const SELECT      = 'select';
		const SELECT2     = 'select2';
		const SLIDER      = 'slider';
		const SWITCHER    = 'switcher';
		const TAB_CONTENT = 'content';
		const TAB_STYLE   = 'style';
		const TEXT        = 'text';
		const TEXTAREA    = 'textarea';
	}

	class Group_Control_Typography {
		public static function get_type() {
			return 'typography';
		}
	}

	class Group_Control_Border {
		public static function get_type() {
			return 'border';
		}
	}

	class Group_Control_Box_Shadow {
		public static function get_type() {
			return 'box-shadow';
		}
	}

	class Icons_Manager {
		// As Elementor: the class of an icon is escaped.
		public static function render_icon( $icon, $attributes = [], $tag = 'i' ) {
			$value = is_array( $icon ) && is_string( $icon['value'] ?? null ) ? $icon['value'] : '';

			if ( '' !== $value ) {
				echo '<i class="' . esc_attr( $value ) . '"></i>';
			}
		}
	}

	class Widget_Base {
		/**
		 * Controls by ID, as the widget registered them.
		 *
		 * @var array[]
		 */
		public $controls = [];

		/**
		 * Settings the widget draws with.
		 *
		 * @var array
		 */
		public $settings = [];

		public function __construct() {
			$this->register_controls();
		}

		public function add_control( $id, $args = [] ) {
			$this->controls[ $id ] = (array) $args;
		}

		public function add_responsive_control( $id, $args = [] ) {
			$this->controls[ $id ] = (array) $args;
		}

		public function get_settings_for_display() {
			return $this->settings;
		}

		public function get_id() {
			return 'abc1234';
		}

		public function draw() {
			ob_start();
			$this->render();

			return (string) ob_get_clean();
		}

		// Sections, tabs and group controls: they only make styles.
		public function __call( $name, $arguments ) {
			return null;
		}
	}

	class Plugin {
		public static $instance;

		public $editor;

		public $documents;

		/**
		 * Whether the editor is open, and the post it edits.
		 *
		 * @var array{0: bool, 1: int}
		 */
		public $state = [ false, 0 ];

		public function __construct() {
			$this->editor    = $this;
			$this->documents = $this;
		}

		public function is_edit_mode() {
			return $this->state[0];
		}

		public function get_current() {
			return $this->state[1] ? $this : null;
		}

		public function get( $post_id ) {
			return $this;
		}

		public function get_main_id() {
			return $this->state[1];
		}

		public function get_elements_data() {
			return [];
		}
	}

	Plugin::$instance = new Plugin();
}
