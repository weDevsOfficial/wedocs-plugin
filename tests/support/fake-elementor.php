<?php
/**
 * As much of Elementor and Elementor Pro as the weDocs services touch: the
 * document that holds the settings of a widget, the class every widget extends
 * and the table of sent forms.
 *
 * Load it only in a test that runs in a process of its own: weDocs asks
 * class_exists() to know whether Elementor is there.
 *
 * @package WeDocs
 */

namespace Elementor {
	class Widget_Base {}

	class Plugin {
		public static $instance;

		public $documents;

		/**
		 * Elements by post ID.
		 *
		 * @var array
		 */
		public $elements = [];

		public function __construct() {
			$this->documents = $this;
		}

		public function get( $post_id ) {
			if ( ! isset( $this->elements[ $post_id ] ) ) {
				return false;
			}

			return new class( $this->elements[ $post_id ] ) {
				private $elements;

				public function __construct( $elements ) {
					$this->elements = $elements;
				}

				public function get_elements_data() {
					return $this->elements;
				}
			};
		}
	}

	Plugin::$instance = new Plugin();

	do_action( 'elementor/loaded' );
}

namespace ElementorPro\Modules\Forms\Submissions\Database {
	class Query {
		/**
		 * Arguments of every add_submission() call.
		 *
		 * @var array[]
		 */
		public static $added = [];

		public static function get_instance() {
			return new self();
		}

		public function add_submission( $data, $fields ) {
			self::$added[] = [ $data, $fields ];
		}
	}
}
