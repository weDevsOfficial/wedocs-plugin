<?php
/**
 * Class WeDocs_Pro_Guard_Test
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Core\ProGuard;

/**
 * Put a weDocs Pro of release 1.4.4 on the site: what its file does when it
 * loads, and nothing of its features. It declares no platform version.
 *
 * A class cannot be taken out of a PHP process again, so every test that calls
 * this runs in a process of its own.
 */
function wedocs_tests_load_outdated_pro( $boot_priority = 10 ) {
	define( 'WEDOCS_TESTS_PRO_BOOT_PRIORITY', $boot_priority );

	final class WeDocs_Pro {

		private $container = [];

		public $calls = [];

		private function __construct() {
			define( 'WEDOCS_PRO_VERSION', '1.4.4' );
			define( 'WEDOCS_PRO_FILE', WP_PLUGIN_DIR . '/wedocs-pro/wedocs-pro.php' );

			add_action( 'init', [ $this, 'check_license' ] );
			add_action( 'plugins_loaded', [ $this, 'init_plugin' ], WEDOCS_TESTS_PRO_BOOT_PRIORITY );

			$this->container['abilities'] = new class() {
				public function __construct() {
					add_action( 'wp_abilities_api_categories_init', [ $this, 'register_category' ] );
					add_action( 'wp_abilities_api_init', [ $this, 'register_abilities' ] );
				}

				public function register_category() {}

				public function register_abilities() {}
			};
		}

		public static function init() {
			static $instance = false;

			if ( ! $instance ) {
				$instance = new WeDocs_Pro();
			}

			return $instance;
		}

		public function __get( $prop ) {
			return $this->container[ $prop ];
		}

		public function __isset( $prop ) {
			return isset( $this->container[ $prop ] );
		}

		public function init_plugin() {
			$this->calls[] = 'init_plugin';
		}

		public function check_license() {
			$this->calls[] = 'check_license';
		}
	}

	return WeDocs_Pro::init();
}

/**
 * Thrown in place of a redirect, so a test can read the target.
 */
class WeDocs_Pro_Guard_Redirect extends Exception {
}

/**
 * weDocs does not start a weDocs Pro written for an older weDocs, says so to
 * the users who can update it, and counts it as absent.
 */
class WeDocs_Pro_Guard_Test extends WeDocs_Security_TestCase {

	/**
	 * Send the "Update now" request as the current user.
	 *
	 * @param bool $with_nonce Whether the request carries its nonce.
	 *
	 * @return string Where the user is sent, or the message the request died with.
	 */
	private function click_update_now( $with_nonce = true ) {
		$_REQUEST['_wpnonce'] = $with_nonce ? wp_create_nonce( 'wedocs_update_pro_now' ) : '';

		// A redirect ends the PHP process, so it is thrown instead.
		$redirect = static function ( $location ) {
			throw new WeDocs_Pro_Guard_Redirect( $location );
		};

		add_filter( 'wp_redirect', $redirect );

		try {
			do_action( 'admin_post_wedocs_update_pro_now' );
		} catch ( WeDocs_Pro_Guard_Redirect | WPDieException $end ) {
			return $end->getMessage();
		} finally {
			remove_filter( 'wp_redirect', $redirect );
			unset( $_REQUEST['_wpnonce'] );
		}

		$this->fail( 'The request neither redirected nor died.' );
	}

	/**
	 * The notice the current user gets.
	 *
	 * @return string
	 */
	private function notice() {
		ob_start();
		do_action( 'admin_notices' );

		return ob_get_clean();
	}

	public function data_pro_versions() {
		return [
			'no Pro on the site'                     => [ false, null, false ],
			'Pro up to 1.4.4: no platform version'   => [ true, null, true ],
			'Pro written for an older platform'      => [ true, '0.9', true ],
			'Pro written for this platform'          => [ true, ProGuard::MIN_PRO_PLATFORM, false ],
			'Pro written for a newer platform'       => [ true, '1.1', false ],
			'Pro written for the next major version' => [ true, '2.0', false ],
		];
	}

	/**
	 * @dataProvider data_pro_versions
	 */
	public function test_only_a_pro_below_the_platform_is_outdated( $pro_loaded, $pro_platform, $outdated ) {
		$this->assertSame( $outdated, ProGuard::is_outdated( $pro_loaded, $pro_platform ) );
	}

	public function test_wedocs_declares_the_platform_pro_is_built_against() {
		$this->assertSame( '1.0', WEDOCS_PLATFORM_VERSION );
		$this->assertTrue( version_compare( WEDOCS_PLATFORM_VERSION, ProGuard::MIN_PRO_PLATFORM, '>=' ) );
	}

	public function test_the_guard_runs_before_any_pro_boots() {
		$guard = wedocs_get_container()->get( ProGuard::class );

		// Every Pro release boots on plugins_loaded priority 10.
		$this->assertSame( 1, has_action( 'plugins_loaded', [ ProGuard::class, 'stop_outdated_pro' ] ) );
		$this->assertSame( 10, has_action( 'admin_notices', [ $guard, 'pro_update_notice' ] ) );
		$this->assertSame( 10, has_action( 'admin_post_wedocs_update_pro_now', [ $guard, 'update_pro_now' ] ) );
	}

	public function test_without_pro_the_guard_changes_nothing() {
		global $wp_filter;

		$before = $wp_filter['plugins_loaded']->callbacks;

		ProGuard::stop_outdated_pro();

		$this->assertFalse( ProGuard::pro_needs_update() );
		$this->assertSame( $before, $wp_filter['plugins_loaded']->callbacks );
		$this->assertFalse( wedocs_is_pro_active() );

		$this->act_as( 'administrator' );

		$this->assertSame( '', $this->notice() );
	}

	public function test_without_an_outdated_pro_the_update_request_is_refused() {
		$this->act_as( 'administrator' );

		$this->assertSame( 'Sorry, you are not allowed to update plugins for this site.', $this->click_update_now() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_an_outdated_pro_is_not_started_and_keeps_its_licence_check() {
		$pro = wedocs_tests_load_outdated_pro();

		$this->assertTrue( ProGuard::pro_needs_update() );
		$this->assertSame( 10, has_action( 'plugins_loaded', [ $pro, 'init_plugin' ] ) );

		ProGuard::stop_outdated_pro();

		$this->assertFalse( has_action( 'plugins_loaded', [ $pro, 'init_plugin' ] ) );
		$this->assertFalse( has_action( 'wp_abilities_api_categories_init', [ $pro->abilities, 'register_category' ] ) );
		$this->assertFalse( has_action( 'wp_abilities_api_init', [ $pro->abilities, 'register_abilities' ] ) );

		// Pro's updater and licence page start from here; without them the site cannot get the newer Pro.
		$this->assertSame( 10, has_action( 'init', [ $pro, 'check_license' ] ) );
	}

	/**
	 * Pro since the platform version boots at 20. The day MIN_PRO_PLATFORM is
	 * raised, that Pro is the outdated one.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_an_outdated_pro_that_boots_later_is_not_started_either() {
		define( 'WEDOCS_PRO_PLATFORM_VERSION', '0.9' );
		$pro = wedocs_tests_load_outdated_pro( 20 );

		$this->assertSame( 20, has_action( 'plugins_loaded', [ $pro, 'init_plugin' ] ) );

		ProGuard::stop_outdated_pro();

		$this->assertFalse( has_action( 'plugins_loaded', [ $pro, 'init_plugin' ] ) );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_a_stopped_pro_counts_as_absent() {
		wedocs_tests_load_outdated_pro();

		$this->assertTrue( defined( 'WEDOCS_PRO_VERSION' ) );
		$this->assertFalse( wedocs_is_pro_active() );
		$this->assertFalse( wedocs_pro_exists() );
		$this->assertFalse( WeDevs\WeDocs\Core\Plugin::instance()->is_pro_exists() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_only_users_who_can_update_plugins_get_the_notice_and_the_update() {
		wedocs_tests_load_outdated_pro();

		foreach ( [ 'guest', 'subscriber', 'editor' ] as $role ) {
			$this->act_as( $role );

			$this->assertSame( '', $this->notice(), $role );
			$this->assertSame( 'Sorry, you are not allowed to update plugins for this site.', $this->click_update_now(), $role );
		}

		$this->act_as( 'administrator' );

		$notice = $this->notice();

		$this->assertStringContainsString( 'weDocs Pro needs an update', $notice );
		$this->assertStringContainsString( 'weDocs ' . WEDOCS_VERSION . ' needs weDocs Pro ' . ProGuard::MIN_PRO_VERSION . ' or newer, and version 1.4.4 is installed.', $notice );
		$this->assertStringContainsString( 'Pro features are paused until weDocs Pro is updated', $notice );
		$this->assertStringContainsString( '>Update now</a>', $notice );
		$this->assertStringContainsString( 'admin-post.php?action=wedocs_update_pro_now&#038;_wpnonce=' . wp_create_nonce( 'wedocs_update_pro_now' ), $notice );
		$this->assertStringNotContainsString( 'No update for weDocs Pro was offered', $notice );

		// The nonce is not the only check, and the capability is not either.
		$this->assertSame( 'The link you followed has expired.', $this->click_update_now( false ) );

		// No offer: no active licence, or no connection. The user is told so.
		$this->assertSame( self_admin_url( 'plugins.php' ) . '?wedocs_pro_update=none', $this->click_update_now() );

		$_GET['wedocs_pro_update'] = 'none';
		$notice                    = $this->notice();
		unset( $_GET['wedocs_pro_update'] );

		$this->assertStringContainsString( 'No update for weDocs Pro was offered', $notice );

		// Pro's updater, which the guard leaves running, answers the check.
		add_filter(
			'pre_set_site_transient_update_plugins',
			static function ( $updates ) {
				$updates           = is_object( $updates ) ? $updates : new stdClass();
				$updates->response = [ 'wedocs-pro/wedocs-pro.php' => (object) [ 'new_version' => '2.0.0' ] ];

				return $updates;
			}
		);

		$this->assertSame(
			self_admin_url( 'update.php' ) . '?action=upgrade-plugin&plugin=wedocs-pro%2Fwedocs-pro.php&_wpnonce=' . wp_create_nonce( 'upgrade-plugin_wedocs-pro/wedocs-pro.php' ),
			$this->click_update_now()
		);
	}

	/**
	 * The page of weDocs prints no admin notices, so its app gets the same offer.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_the_app_gets_the_offer_for_users_who_can_update_plugins() {
		wedocs_tests_load_outdated_pro();
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$app    = wedocs_get_container()->get( WeDevs\WeDocs\Admin\App::class );
		$offers = [];

		foreach ( [ 'editor', 'administrator' ] as $role ) {
			$GLOBALS['wp_scripts'] = null;
			$this->act_as( $role );
			$app->enqueue( $app::HOOK_SUFFIX );

			$script          = implode( '', wp_scripts()->get_data( $app::HANDLE, 'before' ) );
			$offers[ $role ] = json_decode( substr( $script, strlen( 'window.wedocsBoot = ' ), -1 ), true )['proUpdate'];
		}

		$this->assertNull( $offers['editor'] );
		$this->assertSame( 'weDocs Pro needs an update.', $offers['administrator']['title'] );
		$this->assertStringContainsString( 'version 1.4.4 is installed', $offers['administrator']['text'] );
		$this->assertSame( admin_url( 'admin-post.php?action=wedocs_update_pro_now&_wpnonce=' . wp_create_nonce( 'wedocs_update_pro_now' ) ), $offers['administrator']['url'] );
	}

	/**
	 * Pro shows a private doc to logged-in users. While Pro is stopped that
	 * widening is gone, and nothing Pro kept from visitors becomes readable:
	 * WordPress hides the private doc, weDocs hides what is below it.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_private_docs_stay_hidden_from_visitors_while_pro_is_stopped() {
		wedocs_tests_load_outdated_pro();
		ProGuard::stop_outdated_pro();

		$this->make_visibility_tree();

		foreach ( [ 'guest', 'subscriber' ] as $role ) {
			$this->act_as( $role );

			foreach ( [ 'P_priv', 'S_hidden', 'A_hidden' ] as $doc ) {
				$page = $this->visit( get_permalink( $this->docs[ $doc ] ) );

				$this->assertSame( 404, $page['status'], "{$role} {$doc}" );
				$this->assertStringNotContainsString( '_BODY', $page['html'], "{$role} {$doc}" );
				$this->assertGreaterThanOrEqual( 400, $this->rest( 'GET', '/wp/v2/docs/' . $this->docs[ $doc ] )->get_status(), "{$role} {$doc}" );
			}

			$this->assertSame( [], array_intersect( $this->ids_of( 'P_priv', 'S_hidden', 'A_hidden' ), $this->rest_ids( $this->rest( 'GET', '/wp/v2/docs', [ 'per_page' => 100 ] ) ) ), $role );
		}
	}

	/**
	 * Leave the rewrite rule of the changelog of Pro on the site.
	 */
	private function store_changelog_rule() {
		update_option( 'rewrite_rules', [ 'changelog/?$' => 'index.php?post_type=wedocs_changelog' ] + (array) get_option( 'rewrite_rules' ) );
	}

	/**
	 * With Pro deleted, /changelog/ would answer with the blog posts.
	 */
	public function test_the_rewrite_rules_a_deleted_pro_left_are_dropped_once() {
		$this->set_permalink_structure( '/%postname%/' );
		$this->store_changelog_rule();
		update_option( 'wedocs_changelog_cpt_rewrite_v2', 1 );

		$guard = wedocs_get_container()->get( ProGuard::class );
		$this->assertNotFalse( has_action( 'wp_loaded', [ $guard, 'drop_pro_rewrite_rules' ] ) );
		$guard->drop_pro_rewrite_rules();

		$this->assertArrayNotHasKey( 'changelog/?$', get_option( 'rewrite_rules' ) );
		$this->assertContains( 'index.php?&feed=$matches[1]', get_option( 'rewrite_rules' ), 'Those of the site are built again.' );

		// Another plugin with the same rule: building them on every request would be slow.
		$this->store_changelog_rule();
		$guard->drop_pro_rewrite_rules();

		$this->assertArrayHasKey( 'changelog/?$', get_option( 'rewrite_rules' ) );
	}

	/**
	 * While Pro runs the rules are its own.
	 */
	public function test_the_rewrite_rules_of_a_running_pro_stay() {
		$this->set_permalink_structure( '/%postname%/' );
		$this->store_changelog_rule();
		update_option( 'wedocs_changelog_cpt_rewrite_v2', 1 );
		register_post_type( 'wedocs_changelog' );

		wedocs_get_container()->get( ProGuard::class )->drop_pro_rewrite_rules();
		unregister_post_type( 'wedocs_changelog' );

		$this->assertArrayHasKey( 'changelog/?$', get_option( 'rewrite_rules' ) );
		$this->assertSame( 1, (int) get_option( 'wedocs_changelog_cpt_rewrite_v2' ), 'Dropped once Pro is gone.' );
	}
}
