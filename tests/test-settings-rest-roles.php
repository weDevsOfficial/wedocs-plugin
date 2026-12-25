<?php
/**
 * Who may do what on the settings and housekeeping routes of wedocs/v1.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-settings-api-testcase.php';

/**
 * Every route, called by every role.
 */
class WeDocs_Settings_Rest_Roles_Test extends WeDocs_Settings_Api_TestCase {

	/**
	 * The status every route answers.
	 *
	 * @return array[]
	 */
	public function data_matrix() {
		$settings  = [ 'values' => [ 'general.print' => 'off' ] ];
		$promotion = [ 'key' => 'wedocs_test_sale' ];

		return [
			//                                                                     guest subscriber author editor administrator
			'read settings'   => [ 'GET', '/wedocs/v1/settings', [], [ 401, 403, 403, 403, 200 ], 'rest_forbidden' ],
			'save settings'   => [ 'POST', '/wedocs/v1/settings', $settings, [ 401, 403, 403, 403, 200 ], 'rest_forbidden' ],
			'read upgrade'    => [ 'GET', '/wedocs/v1/upgrade', [], [ 401, 403, 403, 200, 200 ], 'wedocs_permission_failure' ],
			'start upgrade'   => [ 'POST', '/wedocs/v1/upgrade', [], [ 401, 403, 403, 403, 200 ], 'wedocs_permission_failure' ],
			'close upgrade'   => [ 'POST', '/wedocs/v1/upgrade/done', [], [ 401, 403, 403, 403, 200 ], 'wedocs_permission_failure' ],
			'read promotion'  => [ 'GET', '/wedocs/v1/promotion', [], [ 401, 403, 403, 403, 200 ], 'wedocs_permission_failure' ],
			'close promotion' => [ 'POST', '/wedocs/v1/promotion/hide', $promotion, [ 401, 403, 403, 403, 200 ], 'wedocs_permission_failure' ],
		];
	}

	/**
	 * Eval 8.
	 *
	 * @dataProvider data_matrix
	 */
	public function test_matrix( $method, $route, $params, $expected, $code ) {
		$stored = $this->stored_by_pro_site();
		update_option( 'wedocs_settings', $stored );
		update_option( 'wedocs_upgrader_runner', 'idle' );
		set_transient( WEDOCS_PROMO_KEY, [ 'key' => 'wedocs_test_sale' ] );

		foreach ( [ 'guest', 'subscriber', 'author', 'editor', 'administrator' ] as $index => $role ) {
			$this->act_as( $role );

			$result = $this->rest_result( $this->rest( $method, $route, $params ) );

			$this->assertSame( $expected[ $index ], $result['status'], "$role {$result['text']}" );
			$this->assertNoSecret( $result['text'] );

			if ( 200 !== $expected[ $index ] ) {
				$this->assertSame( $code, $result['code'], $role );
				$this->assertSame( $stored, get_option( 'wedocs_settings' ), $role );
				$this->assertSame( 'idle', get_option( 'wedocs_upgrader_runner' ), $role );
				$this->assertFalse( get_option( 'wedocs_test_sale' ), $role );
			}
		}
	}

	/**
	 * PUT and PATCH reach the same handler as POST, behind the same check.
	 */
	public function test_every_method_that_saves_is_refused() {
		$this->act_as( 'editor' );

		foreach ( [ 'PUT', 'PATCH' ] as $method ) {
			$this->assertRestRefused( $this->rest( $method, '/wedocs/v1/settings', [ 'values' => [ 'general.print' => 'off' ] ] ), 'rest_forbidden' );
		}

		$this->assertFalse( get_option( 'wedocs_settings' ) );
	}

	/**
	 * A role picked in Pro (author here) saves settings while Pro runs, and no
	 * other role does.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_a_role_picked_in_pro_has_access_while_pro_runs() {
		$this->load_pro( true );
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );

		foreach ( [ 'guest' => 401, 'subscriber' => 403, 'author' => 200, 'editor' => 403, 'administrator' => 200 ] as $role => $status ) {
			$this->act_as( $role );

			$read = $this->rest_result( $this->rest( 'GET', '/wedocs/v1/settings' ) );
			$save = $this->save( [ 'general.print' => 'off' ] );

			$this->assertSame( [ $status, $status ], [ $read['status'], $save['status'] ], $role );
			$this->assertNoSecret( $read['text'] . $save['text'] );
		}
	}

	/**
	 * Pro's function is there too when weDocs has stopped an outdated Pro, so
	 * its presence alone must not open the settings, on either route.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_a_role_picked_in_pro_has_no_access_while_pro_is_stopped() {
		$this->load_pro( false );

		$stored = $this->stored_by_pro_site();
		update_option( 'wedocs_settings', $stored );
		$this->act_as( 'author' );

		$this->assertSame( 403, $this->rest( 'GET', '/wp/v2/docs/settings' )->get_status() );
		$this->assertRestRefused( $this->rest( 'GET', '/wedocs/v1/settings' ), 'rest_forbidden' );
		$this->assertRestRefused( $this->rest( 'POST', '/wedocs/v1/settings', [ 'values' => [ 'general.print' => 'off' ] ] ), 'rest_forbidden' );
		$this->assertSame( $stored, get_option( 'wedocs_settings' ) );

		$this->act_as( 'administrator' );
		$this->assertSame( 200, $this->save( [ 'general.print' => 'off' ] )['status'] );
	}

	/**
	 * A user with the settings screen who is no administrator cannot decide who
	 * gets access, on whatever panel the field is shown.
	 *
	 * @dataProvider data_panels
	 */
	public function test_only_an_administrator_changes_permissions( $panel ) {
		$this->describe_permissions( $panel );
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );
		add_filter( 'wedocs_current_user_can_manage_settings', '__return_true' );

		$values = [
			'general.print'                   => 'off',
			'permission.role_wise_permission' => [ 'editor' ],
		];

		$this->act_as( 'editor' );
		$refused = $this->save( $values );

		$this->assertSame( [ 403, 'rest_forbidden' ], [ $refused['status'], $refused['code'] ] );
		$this->assertSame( $this->stored_by_pro_site(), get_option( 'wedocs_settings' ) );
		$this->assertTrue( $this->field( 'permission.role_wise_permission' )['readonly'] );
		$this->assertFalse( $this->field( 'general.print' )['readonly'] );
		$this->assertArrayNotHasKey( 'permission.role_wise_permission', $this->read()['values'], 'Nor may they read who has access.' );

		$this->act_as( 'administrator' );
		$this->assertFalse( $this->field( 'permission.role_wise_permission' )['readonly'] );
		$this->assertSame( [ 'administrator', 'author' ], $this->read()['values']['permission.role_wise_permission'] );
		$this->assertSame( 200, $this->save( $values )['status'] );
		$this->assertSame( [ 'editor' ], get_option( 'wedocs_settings' )['permission']['role_wise_permission'] );
	}

	public function data_panels() {
		return [
			'its own panel'     => [ 'permission' ],
			'the General panel' => [ 'general' ],
		];
	}

	/**
	 * The connection of Pro's MCP server acts as the user who made it, so
	 * switching it on can give a role the rights of an administrator.
	 */
	public function test_only_an_administrator_switches_mcp() {
		add_filter( 'wedocs_current_user_can_manage_settings', '__return_true' );
		add_filter(
			'wedocs_settings_groups',
			static function ( $groups ) {
				$groups['mcp']['fields']['mcp.enabled'] = [ 'type' => 'switch' ];
				$groups['mcp']['fields']['mcp.key']     = [ 'type' => 'secret' ];

				return $groups;
			}
		);

		$this->act_as( 'editor' );
		$this->assertSame( 403, $this->save( [ 'mcp.enabled' => 'on' ] )['status'] );
		$this->assertArrayNotHasKey( 'mcp.key', $this->read()['secrets'], 'Nor whether a key is set.' );
		$this->assertFalse( get_option( 'wedocs_settings' ) );

		$this->act_as( 'administrator' );
		$this->assertSame( 200, $this->save( [ 'mcp.enabled' => 'on' ] )['status'] );
		$this->assertSame( [ 'enabled' => 'on' ], get_option( 'wedocs_settings' )['mcp'] );
	}

	/**
	 * As in the old route: what a filter puts into the permissions is not stored
	 * when somebody else than an administrator saves.
	 */
	public function test_a_filter_cannot_change_permissions_for_a_user_who_is_no_administrator() {
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );
		add_filter( 'wedocs_current_user_can_manage_settings', '__return_true' );
		add_filter(
			'wedocs_settings_data',
			static function ( $settings ) {
				return $settings + [ 'permission' => [ 'role_wise_permission' => [ 'subscriber' ] ] ];
			}
		);

		$this->act_as( 'editor' );
		$this->assertSame( 200, $this->save( [ 'general.print' => 'off' ] )['status'] );
		$this->assertSame( $this->stored_by_pro_site()['permission'], get_option( 'wedocs_settings' )['permission'] );
	}

	/**
	 * One field as the route describes it.
	 */
	private function field( $key ) {
		foreach ( $this->read()['groups'] as $group ) {
			foreach ( $group['fields'] as $field ) {
				if ( $key === $field['key'] ) {
					return $field;
				}
			}
		}

		$this->fail( "No field $key" );
	}
}
