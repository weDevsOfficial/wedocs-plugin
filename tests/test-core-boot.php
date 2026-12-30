<?php
/**
 * Class WeDocs_Core_Boot_Test
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Admin\App;
use WeDevs\WeDocs\Core\Blocks;
use WeDevs\WeDocs\Core\LegacyServices;
use WeDevs\WeDocs\Core\Localization;
use WeDevs\WeDocs\Core\Plugin;
use WeDevs\WeDocs\Core\ProGuard;
use WeDevs\WeDocs\Core\Widgets;
use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Frontend\DocPageBlock;
use WeDevs\WeDocs\Frontend\DocsGridBlock;
use WeDevs\WeDocs\Frontend\MarkdownPages;
use WeDevs\WeDocs\Frontend\PageFrame;
use WeDevs\WeDocs\Frontend\Prerender;
use WeDevs\WeDocs\Templates\SiteTemplates;
use WeDevs\WeDocs\REST\Manager;
use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Services\DocTrash;
use WeDevs\WeDocs\Services\DocVisibility;

/**
 * weDocs starts through the container: the Hookable services add the hooks the
 * WeDocs class used to add, and the classes written before the container are
 * still reached through wedocs().
 */
class WeDocs_Core_Boot_Test extends WP_UnitTestCase {

	/**
	 * Every name wedocs() can expose a class under, with that class.
	 *
	 * @var array<string, string>
	 */
	private $legacy_classes = [
		'post_type'              => 'WeDevs\WeDocs\Post_Types',
		'doc_visibility'         => 'WeDevs\WeDocs\Services\DocVisibility',
		'doc_trash'              => 'WeDevs\WeDocs\Services\DocTrash',
		'admin'                  => 'WeDevs\WeDocs\Admin',
		'frontend'               => 'WeDevs\WeDocs\Frontend',
		'ajax'                   => 'WeDevs\WeDocs\Ajax',
		'api'                    => 'WeDevs\WeDocs\API',
		'analytics'              => 'WeDevs\WeDocs\Services\Analytics',
		'assets'                 => 'WeDevs\WeDocs\Assets',
		'migrate'                => 'WeDevs\WeDocs\Admin\Migrate',
		'upgrader'               => 'WeDevs\WeDocs\Upgrader\Upgrader',
		'capability'             => 'WeDevs\WeDocs\Capability',
		'templates'              => 'WeDevs\WeDocs\Templates\TemplateManager',
		'elementor'              => 'WeDevs\WeDocs\Elementor',
		'dokan_vendor_dashboard' => 'WeDevs\WeDocs\Dokan\VendorDashboard',
	];

	/**
	 * Forget that the test pretended Elementor had loaded.
	 */
	public function tear_down() {
		unset( $GLOBALS['wp_actions']['elementor/loaded'] );

		parent::tear_down();
	}

	/**
	 * Start the legacy classes on a new bridge, in the request the test set up.
	 *
	 * @return array<string, string> Class started under each name.
	 */
	private function started_classes() {
		$bridge = new LegacyServices();
		$bridge->init_classes();

		$started = [];

		foreach ( array_keys( $this->legacy_classes ) as $key ) {
			if ( $bridge->has( $key ) ) {
				$started[ $key ] = get_class( $bridge->get( $key ) );
			}
		}

		return $started;
	}

	public function test_the_container_is_the_prefixed_copy_and_is_built_once() {
		$this->assertSame( 'WeDevs\WeDocs\ThirdParty\Packages\League\Container\Container', get_class( wedocs_get_container() ) );
		$this->assertSame( wedocs_get_container(), wedocs_get_container() );
		$this->assertSame( wedocs_get_container()->get( LegacyServices::class ), Plugin::instance()->get( LegacyServices::class ) );
	}

	public function test_boot_added_the_hooks_of_each_service_in_the_old_order() {
		$services = wedocs_get_container()->get( Hookable::class );

		$this->assertSame(
			[ Localization::class, Blocks::class, Widgets::class, LegacyServices::class, ProGuard::class, App::class, DocVisibility::class, DocTrash::class, DocAccess::class, Analytics::class, Manager::class, DocTemplates::class, DocsGridBlock::class, DocPageBlock::class, SiteTemplates::class, PageFrame::class, Prerender::class, MarkdownPages::class ],
			array_map( 'get_class', $services )
		);

		list( $localization, $blocks, $widgets, $legacy ) = $services;

		$this->assertSame( 10, has_action( 'init', [ $localization, 'localization_setup' ] ) );
		$this->assertSame( 10, has_action( 'init', [ $blocks, 'register_blocks' ] ) );
		$this->assertSame( 10, has_filter( 'block_categories_all', [ $blocks, 'register_block_category' ] ) );
		$this->assertSame( 10, has_filter( 'render_block', [ $blocks, 'gate_pro_blocks' ] ) );
		$this->assertSame( 10, has_action( 'widgets_init', [ $widgets, 'register_widget' ] ) );
		$this->assertSame( 10, has_action( 'after_setup_theme', [ $legacy, 'init_classes' ] ) );
		$this->assertSame( 10, has_action( 'plugins_loaded', [ Plugin::instance(), 'boot' ] ) );
	}

	public function test_boot_runs_once() {
		global $wp_filter;

		$hooks  = [ 'init', 'block_categories_all', 'render_block', 'widgets_init', 'after_setup_theme' ];
		$before = [];

		foreach ( $hooks as $hook ) {
			$before[ $hook ] = $wp_filter[ $hook ]->callbacks;
		}

		Plugin::instance()->boot();

		foreach ( $hooks as $hook ) {
			$this->assertSame( $before[ $hook ], $wp_filter[ $hook ]->callbacks, $hook );
		}

		$this->assertSame( 1, did_action( 'wedocs_loaded' ) );
	}

	public function test_pro_is_absent_until_it_says_so_through_the_filter() {
		$this->assertFalse( Plugin::instance()->is_pro_exists() );

		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$this->assertTrue( Plugin::instance()->is_pro_exists() );
	}

	public function test_a_front_end_request_starts_the_front_end_classes() {
		$expected = $this->legacy_classes;
		unset( $expected['admin'], $expected['ajax'], $expected['elementor'], $expected['dokan_vendor_dashboard'] );

		$this->assertFalse( is_admin() );
		$this->assertSame( $expected, $this->started_classes() );
	}

	public function test_an_admin_ajax_request_starts_the_admin_and_ajax_classes() {
		set_current_screen( 'dashboard' );
		add_filter( 'wp_doing_ajax', '__return_true' );

		$expected = $this->legacy_classes;
		unset( $expected['frontend'], $expected['elementor'], $expected['dokan_vendor_dashboard'] );

		$this->assertSame( $expected, $this->started_classes() );
	}

	public function test_the_elementor_class_starts_only_when_elementor_has_loaded() {
		$this->assertArrayNotHasKey( 'elementor', $this->started_classes() );

		do_action( 'elementor/loaded' );

		$this->assertSame( 'WeDevs\WeDocs\Elementor', $this->started_classes()['elementor'] );
	}

	public function test_wedocs_exposes_the_started_classes_under_their_old_names() {
		$bridge = wedocs_get_container()->get( LegacyServices::class );

		foreach ( [ 'post_type', 'doc_visibility', 'doc_trash', 'api', 'analytics', 'assets', 'migrate', 'upgrader', 'capability', 'templates' ] as $key ) {
			$this->assertInstanceOf( $this->legacy_classes[ $key ], wedocs()->$key, $key );
			$this->assertSame( $bridge->get( $key ), wedocs()->$key, $key );
		}
	}

	/**
	 * It once built new objects, and every hook was there twice.
	 */
	public function test_starting_the_classes_again_adds_no_hook_a_second_time() {
		global $wp_filter;

		$before = wedocs()->api;
		$count  = static fn() => count( $wp_filter['rest_prepare_docs']->callbacks[10] );
		$hooks  = $count();

		wedocs()->init_classes();

		$this->assertInstanceOf( 'WeDevs\WeDocs\API', wedocs()->api );
		$this->assertSame( $before, wedocs()->api );
		$this->assertSame( $hooks, $count() );
	}

	/**
	 * A theme with a wrapper of its own for the page of a doc.
	 */
	public function test_the_support_for_a_theme_starts_with_the_front_end() {
		add_filter( 'template', static fn() => 'twentyseventeen' );
		wedocs()->init_classes();

		$theme = wedocs()->frontend->theme->twenty17;

		$this->assertSame( 10, has_action( 'wedocs_before_main_content', [ $theme, 'wrapper_start' ] ) );
		$this->assertSame( 99, has_filter( 'body_class', [ $theme, 'body_classes' ] ) );
		$this->assertFalse( has_action( 'wedocs_before_main_content', 'wedocs_template_wrapper_start' ) );
		$this->assertTrue( shortcode_exists( 'wedocs' ) && shortcode_exists( 'wedocs_faq' ) );
	}

	public function test_the_facade_keeps_its_values() {
		$plugin_dir = dirname( __DIR__ );

		$this->assertSame( 'WeDocs', get_class( wedocs() ) );
		$this->assertSame( wedocs(), WeDocs::init() );
		$this->assertSame( WeDocs::VERSION, WEDOCS_VERSION );
		$this->assertSame( WeDocs::VERSION, Plugin::instance()->version() );
		$this->assertSame( $plugin_dir . '/wedocs.php', WEDOCS_FILE );
		$this->assertSame( $plugin_dir, WEDOCS_PATH );
		$this->assertSame( $plugin_dir, wedocs()->plugin_path() );
		$this->assertSame( $plugin_dir . '/templates/', wedocs()->template_path() );
		$this->assertSame( untrailingslashit( plugins_url( '/', WEDOCS_FILE ) ), wedocs()->plugin_url() );
		$this->assertSame( WEDOCS_URL, wedocs()->plugin_url() );
		$this->assertSame( 'wedocs/', wedocs()->theme_dir_path() );
		$this->assertSame( 'wedocs/', wedocs()->theme_dir_path );
	}
}
