<?php
/**
 * The settings and housekeeping routes of wedocs/v1 against the old ones.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-settings-api-testcase.php';

/**
 * The same request to both, as every role. Where the two differ on purpose, the
 * test says so.
 */
class WeDocs_Settings_Rest_Parity_Test extends WeDocs_Settings_Api_TestCase {

	public function data_roles() {
		return [
			'guest'         => [ 'guest' ],
			'subscriber'    => [ 'subscriber' ],
			'author'        => [ 'author' ],
			'editor'        => [ 'editor' ],
			'administrator' => [ 'administrator' ],
		];
	}

	/**
	 * Assert that two answers have the same status and error code.
	 *
	 * @return bool Whether both succeeded.
	 */
	private function both_allowed( $old, $new ) {
		$old = $this->rest_result( $old );
		$new = $this->rest_result( $new );

		$this->assertSame( [ $old['status'], $old['code'] ], [ $new['status'], $new['code'] ], $new['text'] );

		return 200 === $new['status'];
	}

	/**
	 * On purpose: the old route gives the whole option, keys included; the new
	 * one the described settings, with defaults, and only whether a key is set.
	 *
	 * @dataProvider data_roles
	 */
	public function test_read( $role ) {
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );
		$this->act_as( $role );

		$old = $this->rest( 'GET', '/wp/v2/docs/settings', [ 'data' => 'wedocs_settings' ] );
		$new = $this->rest( 'GET', '/wedocs/v1/settings' );

		if ( ! $this->both_allowed( $old, $new ) ) {
			return;
		}

		$old = $old->get_data();
		$new = $new->get_data();

		foreach ( $new['values'] as $path => $value ) {
			$stored = _wp_array_get( $old, explode( '.', $path ) );

			if ( null !== $stored ) {
				$this->assertEquals( $stored, $value, $path );
			}
		}

		foreach ( $new['secrets'] as $path => $is_set ) {
			$this->assertSame( ! empty( _wp_array_get( $old, explode( '.', $path ) ) ), $is_set, $path );
		}
	}

	/**
	 * The old app reads everything, changes a value and sends everything back;
	 * the new one sends the value. The option ends the same.
	 *
	 * @dataProvider data_roles
	 */
	public function test_save( $role ) {
		$changes = [
			[ 'general.print', 'off' ],
			[ 'general.email_to', 'new@example.org' ],
			[ 'general.email_to', '' ],
			[ 'ai.default_provider', 'google' ],
			[ 'ai.providers.openai.selected_model', 'gpt-4' ],
			[ 'ai.providers.openai.api_key', 'sk-NEW' ],
		];

		foreach ( $changes as list( $path, $value ) ) {
			update_option( 'wedocs_settings', $this->stored_by_pro_site() );
			$this->act_as( 'administrator' );
			$form = $this->rest( 'GET', '/wp/v2/docs/settings', [ 'data' => 'wedocs_settings' ] )->get_data();
			_wp_array_set( $form, explode( '.', $path ), $value );

			$this->act_as( $role );
			$old        = $this->rest( 'POST', '/wp/v2/docs/settings', [ 'settings' => $form ] );
			$old_stored = get_option( 'wedocs_settings' );

			update_option( 'wedocs_settings', $this->stored_by_pro_site() );
			$new = $this->rest( 'POST', '/wedocs/v1/settings', [ 'values' => [ $path => $value ] ] );

			$this->both_allowed( $old, $new );
			$this->assertEquals( $old_stored, get_option( 'wedocs_settings' ), $path );
		}
	}

	/**
	 * Eval 5: a listener cannot tell the two routes apart.
	 */
	public function test_the_hooks_of_a_save() {
		$this->act_as( 'administrator' );

		$calls  = [];
		$record = static function ( ...$args ) use ( &$calls ) {
			$calls[] = [ current_filter(), $args ];

			return $args[0];
		};

		foreach ( [ 'wedocs_settings_data', 'wedocs_settings_data_rest_response', 'wedocs_settings_data_updated' ] as $hook ) {
			add_filter( $hook, $record, 10, 5 );
		}

		update_option( 'wedocs_settings', $this->stored_by_pro_site() );
		$general          = $this->stored_by_pro_site()['general'];
		$general['print'] = 'off';
		$this->rest( 'POST', '/wp/v2/docs/settings', [ 'settings' => [ 'general' => $general ] ] );
		$old   = $calls;
		$calls = [];

		update_option( 'wedocs_settings', $this->stored_by_pro_site() );
		$this->save( [ 'general.print' => 'off' ] );

		$this->assertCount( 3, $old );
		$this->assertSame( $old, $calls );
	}

	/**
	 * On purpose: a subscriber and an author could read the old route, and the
	 * new one asks for what the weDocs screen needs. `status` is empty instead
	 * of false on a site where no update ran.
	 *
	 * @dataProvider data_roles
	 */
	public function test_upgrade_state( $role ) {
		$this->act_as( $role );

		foreach ( [ [ '1.7.4', false ], [ '2.1.17', 'done' ] ] as list( $version, $status ) ) {
			update_option( 'wedocs_version', $version );
			$status ? update_option( 'wedocs_upgrader_runner', $status ) : delete_option( 'wedocs_upgrader_runner' );

			$old = $this->rest( 'GET', '/wp/v2/docs/upgrade' );
			$new = $this->rest( 'GET', '/wedocs/v1/upgrade' );

			if ( in_array( $role, [ 'subscriber', 'author' ], true ) ) {
				$this->assertSame( [ 200, 403 ], [ $old->get_status(), $new->get_status() ] );
			} elseif ( $this->both_allowed( $old, $new ) ) {
				$this->assertEquals( $old->get_data(), $new->get_data() );
			}
		}
	}

	/**
	 * On purpose: the refusals of the old routes carry no status, so WordPress
	 * answers 500; the new ones answer 401 and 403.
	 *
	 * @dataProvider data_roles
	 */
	public function test_upgrade_start_and_close( $role ) {
		$this->act_as( $role );

		foreach ( [ '' => 'running', '/done' => 'close' ] as $route => $status ) {
			$stored = [];

			foreach ( [ '/wp/v2/docs/upgrade', '/wedocs/v1/upgrade' ] as $base ) {
				update_option( 'wedocs_upgrader_runner', 'idle' );

				$answers[ $base ] = $this->rest( 'POST', $base . $route )->get_status();
				$stored[]         = get_option( 'wedocs_upgrader_runner' );
			}

			$this->assertSame( 'administrator' === $role ? [ $status, $status ] : [ 'idle', 'idle' ], $stored );
			$this->assertSame(
				'administrator' === $role ? [ 200, 200 ] : [ 500, 'guest' === $role ? 401 : 403 ],
				array_values( $answers )
			);
		}
	}

	/**
	 * On purpose: null instead of false when there is nothing to show.
	 *
	 * @dataProvider data_roles
	 */
	public function test_promotion( $role ) {
		$file = [
			'key'          => 'wedocs_test_sale',
			'start_date'   => gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) . ' EST',
			'end_date'     => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ) . ' EST',
			'title'        => 'Sale',
			'content'      => 'Up to 40% off',
			'action_url'   => 'https://wedocs.co/pricing/?a=1&b=2',
			'action_title' => 'Buy',
		];

		$this->act_as( $role );

		foreach ( [ $file, wp_json_encode( $file ), '[]', array_merge( $file, [ 'end_date' => $file['start_date'] ] ) ] as $cached ) {
			set_transient( WEDOCS_PROMO_KEY, $cached );

			$old = $this->rest( 'GET', '/wp/v2/docs/promotion-notice' );
			$new = $this->rest( 'GET', '/wedocs/v1/promotion' );

			if ( $this->both_allowed( $old, $new ) ) {
				$this->assertEquals( $old->get_data() ?: null, $new->get_data() );
			}
		}
	}

	/**
	 * Closed on the old route is closed on the new one, and the other way round.
	 */
	public function test_promotion_hide() {
		$this->act_as( 'administrator' );

		foreach (
			[
				'/wp/v2/docs/hide-promotion-notice' => 'option_name',
				'/wedocs/v1/promotion/hide'         => 'key',
			] as $route => $param
		) {
			$key = 'wedocs_sale_' . $param;
			set_transient( WEDOCS_PROMO_KEY, [ 'key' => $key ] );

			$this->assertSame( 200, $this->rest( 'POST', $route, [ $param => $key ] )->get_status() );
			$this->assertSame( 'hide', get_option( $key ) );
		}
	}
}
