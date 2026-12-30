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

			return [ current_user_can( $rows[ App::url( '/settings' ) ] ), current_user_can( $rows[ App::url( '/docs' ) ] ) ];
		};

		$this->assertSame( [ false, true ], $entry( 'editor' ) );
		$this->assertSame( [ true, true ], $entry( 'administrator' ) );

		add_filter( 'wedocs_current_user_can_manage_settings', '__return_true' );
		$this->assertSame( [ true, true ], $entry( 'editor' ) );
	}

	/**
	 * The menu of WordPress goes from what is written to what runs the site, as the app does.
	 */
	public function test_the_menu_has_the_order_of_the_app() {
		global $submenu;

		$this->act_as( 'administrator' );
		$submenu = [];
		( new \WeDevs\WeDocs\Admin\Menu() )->add_admin_submenu();

		$this->assertSame(
			[ '/dashboard', '/docs', 'tags', '/faq', '/glossaries', '/changelogs', '/migrate', '/settings', '/premium' ],
			array_map( fn( $row ) => str_contains( $row[2], 'doc_tag' ) ? 'tags' : ( explode( '#', $row[2] )[1] ?? '/' ), $submenu['wedocs'] )
		);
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
		$assets = wedocs()->assets;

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

	/**
	 * Let the subscriber into one doc, as an add-on does that has rules for each doc.
	 *
	 * @param string $open   Fixture name of the doc.
	 * @param string $closed Fixture name of the one that stays closed.
	 */
	private function let_into( $open, $closed ) {
		$user = $this->user_id( 'subscriber' );
		$mine = static function () use ( $user ) {
			return get_current_user_id() === $user;
		};

		add_filter( 'wedocs_publish_cap', static fn( $cap ) => $mine() ? 'read' : $cap );
		add_filter( 'wedocs_user_can_list_docs', static fn( $can ) => $can || $mine() );
		add_filter( 'wedocs_unlisted_doc_ids', fn( $ids ) => $mine() ? array_merge( $ids, [ $this->docs[ $closed ] ] ) : $ids );
		add_filter(
			'map_meta_cap',
			fn( $caps, $cap, $user_id, $args ) => 'edit_post' === $cap && $user_id === $user && in_array( (int) $args[0], [ $this->docs[ $open ], $this->docs[ "{$open}_S" ] ], true ) ? [ 'read' ] : $caps,
			10,
			4
		);
	}

	/**
	 * A role without docs that an add-on lets into one of them: the way there, and no other screen.
	 */
	public function test_a_user_let_into_one_doc_is_offered_the_docs_only() {
		global $menu, $submenu;

		$this->make_doc( 'OPEN' );
		$this->make_doc( 'OPEN_S', 'publish', $this->docs['OPEN'] );
		$this->make_doc( 'SHUT' );
		$this->let_into( 'OPEN', 'SHUT' );

		$this->assertSame( [ 'wedocs_manage_docs' ], $this->open_as( 'subscriber' )['user']['caps'] );

		$menu    = [];
		$submenu = [];
		$entries = new \WeDevs\WeDocs\Admin\Menu();
		$entries->add_admin_menu();
		$entries->add_admin_submenu();

		$this->assertTrue( current_user_can( array_values( wp_list_filter( $menu, [ 2 => App::SLUG ] ) )[0][1] ) );

		$offered = array_filter( wp_list_pluck( $submenu['wedocs'], 1, 2 ), 'current_user_can' );

		$this->assertArrayHasKey( App::url( '/docs' ), $offered );

		foreach ( [ App::url( '/dashboard' ), App::url( '/faq' ), App::url( '/settings' ), App::url( '/migrate' ), 'edit-tags.php?taxonomy=doc_tag&post_type=docs' ] as $screen ) {
			$this->assertArrayNotHasKey( $screen, $offered );
		}
	}

	/**
	 * The routes give that user the one doc, and nothing of the others.
	 */
	public function test_a_user_let_into_one_doc_reaches_no_other() {
		$this->make_doc( 'OPEN' );
		$this->make_doc( 'OPEN_S', 'publish', $this->docs['OPEN'] );
		$this->make_doc( 'SHUT' );
		$this->make_doc( 'SHUT_S', 'publish', $this->docs['SHUT'] );
		$this->act_as( 'subscriber' );

		$ask = fn( $method, $path, $params = [] ) => $this->rest_result( $this->rest( $method, "/wedocs/v1/docs$path", $params ) );

		$this->assertSame( 403, $ask( 'GET', '' )['status'], 'Not let in yet.' );

		$this->let_into( 'OPEN', 'SHUT' );

		foreach ( [ '', '/board' ] as $list ) {
			$answer = $ask( 'GET', $list );

			$this->assertSame( [ $this->docs['OPEN'] ], array_column( $answer['data'], 'id' ), $list );
			$this->assertStringNotContainsString( 'SHUT', $answer['text'], $list );
		}

		$this->assertSame( [ $this->docs['OPEN_S'] ], array_column( $ask( 'GET', '/' . $this->docs['OPEN'] . '/tree' )['data'], 'id' ) );
		$this->assertSame( 200, $ask( 'POST', '/' . $this->docs['OPEN_S'], [ 'title' => 'OPEN new' ] )['status'] );

		$shut     = '/' . $this->docs['SHUT'];
		$requests = [
			[ 'GET', $shut ],
			[ 'GET', "$shut/tree" ],
			[ 'POST', $shut, [ 'title' => 'x' ] ],
			[ 'DELETE', $shut ],
			// Into the closed doc, to the top, a new one, and the lists of who edits docs.
			[ 'POST', '/' . $this->docs['OPEN_S'], [ 'parent' => $this->docs['SHUT'] ] ],
			[ 'POST', '/' . $this->docs['OPEN_S'], [ 'parent' => 0 ] ],
			[ 'POST', '', [ 'title' => 'x' ] ],
			[ 'POST', '/order', [ 'ids' => [ $this->docs['OPEN'] ] ] ],
			[ 'GET', '', [ 'status' => 'trash' ] ],
		];

		foreach ( $requests as $request ) {
			$answer = $ask( ...$request );

			$this->assertSame( 403, $answer['status'], implode( ' ', array_slice( $request, 0, 2 ) ) );
			$this->assertStringNotContainsString( 'SHUT', $answer['text'] );
		}

		$this->assertSame( [ 'SHUT title', 'publish' ], [ get_post( $this->docs['SHUT'] )->post_title, get_post_status( $this->docs['SHUT'] ) ] );
		$this->assertSame( $this->docs['OPEN'], get_post( $this->docs['OPEN_S'] )->post_parent );
	}
}
