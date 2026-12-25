<?php

use WeDevs\WeDocs\Admin\App;

/**
 * The page of the new admin app: where it loads and what it tells the browser.
 */
class WeDocs_Admin_App_Test extends WeDocs_Security_TestCase {

	private function open_as( $role ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$GLOBALS['wp_scripts'] = null;
		$GLOBALS['wp_styles']  = null;

		$this->act_as( $role );

		$app = wedocs_get_container()->get( App::class );

		if ( current_user_can( wedocs_get_publish_cap() ) ) {
			$app->enqueue( App::HOOK_SUFFIX );
		}

		$inline = wp_scripts()->get_data( App::HANDLE, 'before' );

		return $inline ? json_decode( substr( implode( '', $inline ), strlen( 'window.wedocsBoot = ' ), -1 ), true ) : null;
	}

	public function set_up() {
		parent::set_up();

		if ( ! is_readable( WEDOCS_PATH . '/assets/dist/app.asset.php' ) ) {
			$this->fail( 'Build the admin app first: pnpm run build:admin' );
		}
	}

	public function test_app_loads_on_its_own_page_only() {
		$this->open_as( 'administrator' );
		$this->assertTrue( wp_script_is( App::HANDLE ) );
		$this->assertTrue( wp_style_is( App::HANDLE ) );

		$GLOBALS['wp_scripts'] = null;
		wedocs_get_container()->get( App::class )->enqueue( 'edit.php' );
		$this->assertFalse( wp_script_is( App::HANDLE ) );
	}

	/**
	 * @dataProvider roles
	 */
	public function test_boot_data_names_what_the_role_may_open( $role, $caps ) {
		$boot = $this->open_as( $role );

		$this->assertSame( $caps, null === $boot ? [] : $boot['user']['caps'] );
	}

	public function roles() {
		return [
			[ 'administrator', [ 'wedocs_manage_docs', 'wedocs_create_docs', 'wedocs_edit_docs', 'wedocs_publish_docs', 'wedocs_view_dashboard', 'wedocs_manage_settings', 'wedocs_administer', 'wedocs_manage_migration' ] ],
			[ 'editor', [ 'wedocs_manage_docs', 'wedocs_create_docs', 'wedocs_edit_docs', 'wedocs_publish_docs', 'wedocs_view_dashboard' ] ],
			[ 'author', [] ],
			[ 'subscriber', [] ],
		];
	}

	public function test_the_page_needs_the_capability_of_the_wedocs_menu() {
		global $menu;

		$this->act_as( 'administrator' );
		( new \WeDevs\WeDocs\Admin\Menu() )->add_admin_menu();

		$this->assertSame( [ wedocs_get_publish_cap() ], array_values( array_unique( wp_list_pluck( wp_list_filter( $menu, [ 2 => App::SLUG ] ), 1 ) ) ) );
	}

	public function test_boot_data_holds_no_login_name_or_address() {
		$boot = $this->open_as( 'administrator' );
		$json = wp_json_encode( $boot );

		$this->assertSame( [ 'id', 'name', 'caps' ], array_keys( $boot['user'] ) );
		$this->assertStringNotContainsString( wp_get_current_user()->user_email, $json );
	}

	public function test_site_name_cannot_close_the_script_element() {
		update_option( 'blogname', 'A</script><script>alert(1)</script>' );
		$this->open_as( 'administrator' );

		$this->assertStringNotContainsString( '</script', implode( '', wp_scripts()->get_data( App::HANDLE, 'before' ) ) );
	}

	/**
	 * weDocs > Settings is there for who can open it, whatever the menu capability lets in.
	 */
	public function test_the_settings_entry_is_for_who_may_manage_them() {
		global $submenu;

		$entry = function ( $role ) use ( &$submenu ) {
			$this->act_as( $role );
			$submenu = [];
			( new \WeDevs\WeDocs\Admin\Menu() )->add_admin_submenu();
			$rows = wp_list_pluck( $submenu['wedocs'], 1, 2 );

			return [ current_user_can( $rows[ App::url( '/settings' ) ] ), current_user_can( $rows[ App::url() ] ) ];
		};

		$this->assertSame( [ false, true ], $entry( 'editor' ) );
		$this->assertSame( [ true, true ], $entry( 'administrator' ) );

		add_filter( 'wedocs_current_user_can_manage_settings', '__return_true' );
		$this->assertSame( [ true, true ], $entry( 'editor' ) );
	}

	/**
	 * Who edits docs without the right to publish them is not offered to.
	 */
	public function test_boot_data_tells_who_may_publish() {
		$user = self::factory()->user->create_and_get( [ 'role' => 'subscriber' ] );
		$user->add_cap( 'edit_docs' );
		$user->add_cap( wedocs_get_publish_cap() );
		$this->users['writer'] = $user->ID;

		$this->assertContains( 'wedocs_edit_docs', $this->open_as( 'writer' )['user']['caps'] );
		$this->assertNotContains( 'wedocs_publish_docs', $this->open_as( 'writer' )['user']['caps'] );
		$this->assertContains( 'wedocs_publish_docs', $this->open_as( 'editor' )['user']['caps'] );
	}

	/**
	 * The script of the blocks is for the editors of blocks, after the variables it reads.
	 */
	public function test_the_blocks_load_in_a_block_editor_only() {
		$this->act_as( 'administrator' );
		$assets = new \WeDevs\WeDocs\Assets();

		set_current_screen( 'dashboard' );
		$GLOBALS['wp_scripts'] = null;
		$assets->register();
		$assets->admin_enqueue();

		$this->assertFalse( wp_script_is( 'wedocs-block-script' ) );
		$this->assertTrue( wp_script_is( 'wedocs-admin-script' ) );

		$GLOBALS['wp_scripts'] = null;
		$assets->register();
		$assets->enqueue_blocks();

		$this->assertSame( [ 'wedocs-admin-script', 'wedocs-block-script' ], wp_scripts()->queue );
		$this->assertSame( 10, has_action( 'enqueue_block_editor_assets', [ $assets, 'enqueue_blocks' ] ) );
		set_current_screen( 'front' );
	}
}
