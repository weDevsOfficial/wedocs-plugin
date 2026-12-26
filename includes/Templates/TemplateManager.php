<?php
// DESCRIPTION: Template Manager class for registering weDocs block templates
// DESCRIPTION: Handles initialization of all template classes and integrates with WordPress

namespace WeDevs\WeDocs\Templates;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Stores\TemplateStore;

/**
 * TemplateManager class.
 *
 * Manages the registration and initialization of all weDocs block templates.
 * This class serves as the central point for template system integration.
 * Follows WooCommerce's template registry pattern.
 */
class TemplateManager implements Hookable {

	/**
	 * The array of registered templates.
	 *
	 * @var \WeDevs\WeDocs\Templates\AbstractTemplate[]
	 */
	private $templates = [];

	/**
	 * Directory name for block templates.
	 *
	 * @var string
	 */
	const TEMPLATES_DIR_NAME = 'block-templates';

	/**
	 * weDocs plugin slug for template registration.
	 *
	 * @var string
	 */
	const PLUGIN_SLUG = 'wedocs';

	/**
	 * Template store.
	 *
	 * @var TemplateStore
	 */
	private $store;

	/**
	 * Constructor.
	 *
	 * @since WEDOCS_SINCE Takes the store.
	 *
	 * @param TemplateStore $store Template store.
	 */
	public function __construct( TemplateStore $store ) {
		$this->store = $store;
	}

	/**
	 * Add the service's actions and filters.
	 *
	 * @since WEDOCS_SINCE
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'init', [ $this, 'init' ], 10 );
	}

	/**
	 * Required wedocs blocks that must be present in the template.
	 * If a DB-stored template is missing any of these, it will be reset.
	 *
	 * @var string[]
	 */
	private $required_blocks = [
		'wedocs/sidebar',
		'wedocs/quick-search',
	];

	/**
	 * Initialization method.
	 * Registers all templates and their corresponding block template files.
	 *
	 * @return void
	 */
	public function init() {
		// Only proceed if block templates are supported
		if ( ! $this->supports_block_templates() ) {
			return;
		}

		// Define templates to register
		$templates = [
			SingleDocTemplate::SLUG => new SingleDocTemplate(),
		];

		// Initialize each template and register the block template
		foreach ( $templates as $slug => $template ) {
			// Call init() to set up hooks (template_redirect, get_block_templates, etc.)
			$template->init();

			// Register the block template with WordPress
			$template_file_path = $this->get_templates_directory() . '/' . $template::SLUG . '.html';

			if ( file_exists( $template_file_path ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$plugin_content     = file_get_contents( $template_file_path );
				$template_full_name = self::PLUGIN_SLUG . '//' . $template::SLUG;

				// Remove outdated DB template if it's missing required blocks
				$this->maybe_reset_db_template( $template::SLUG, $plugin_content );

				register_block_template(
					$template_full_name,
					[
						'title'       => $template->get_template_title(),
						'description' => $template->get_template_description(),
						'content'     => $plugin_content,
					]
				);
			}
		}

		$this->templates = $templates;
	}

	/**
	 * Check if a DB-stored template is missing required wedocs blocks
	 * and delete it so the plugin's version takes over.
	 *
	 * Only runs once per plugin version to avoid unnecessary DB queries.
	 *
	 * @param string $slug           Template slug.
	 * @param string $plugin_content The plugin's template content.
	 * @return void
	 */
	private function maybe_reset_db_template( $slug, $plugin_content ) {
		// Only check once per plugin version
		if ( $this->store->checked_version( $slug ) === WEDOCS_VERSION ) {
			return;
		}

		$db_template = $this->store->find( $slug );

		if ( $db_template ) {
			$is_missing_blocks = false;

			foreach ( $this->required_blocks as $block_name ) {
				if ( strpos( $db_template->post_content, $block_name ) === false ) {
					$is_missing_blocks = true;
					break;
				}
			}

			if ( $is_missing_blocks ) {
				$this->store->delete( $db_template->ID );
			}
		}

		$this->store->set_checked_version( $slug, WEDOCS_VERSION );
	}

	/**
	 * Check if the current theme supports block templates.
	 *
	 * @return bool True if block templates are supported.
	 */
	private function supports_block_templates() {
		// WordPress 6.6 has block themes but not register_block_template().
		return function_exists( 'register_block_template' ) && wp_is_block_theme();
	}

	/**
	 * Get the directory path where block templates are stored.
	 *
	 * @return string The templates directory path.
	 */
	private function get_templates_directory() {
		return WEDOCS_PATH . '/templates/' . self::TEMPLATES_DIR_NAME;
	}

	/**
	 * Returns the template matching the slug.
	 *
	 * @param string $template_slug Slug of the template to retrieve.
	 * @return \WeDevs\WeDocs\Templates\AbstractTemplate|null
	 */
	public function get_template( $template_slug ) {
		if ( isset( $this->templates[ $template_slug ] ) ) {
			return $this->templates[ $template_slug ];
		}
		return null;
	}

	/**
	 * Get all registered templates.
	 *
	 * @return \WeDevs\WeDocs\Templates\AbstractTemplate[]
	 */
	public function get_templates() {
		return $this->templates;
	}
}
