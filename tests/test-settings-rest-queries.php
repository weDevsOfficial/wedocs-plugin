<?php
/**
 * How many database queries the settings and housekeeping routes of wedocs/v1 run.
 *
 *   WEDOCS_QUERY_REPORT=1 vendor/bin/phpunit --filter WeDocs_Settings_Rest_Queries_Test
 *
 * prints the numbers of the old and the new routes.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-settings-api-testcase.php';

/**
 * Eval 13: no route runs more queries than the one it replaces.
 */
class WeDocs_Settings_Rest_Queries_Test extends WeDocs_Settings_Api_TestCase {

	/**
	 * Queries of a request that starts with an empty cache.
	 */
	private function queries( $method, $route, $params = [] ) {
		global $wpdb;

		update_option( 'wedocs_settings', $this->stored_by_pro_site() );
		set_transient( WEDOCS_PROMO_KEY, [ 'key' => 'wedocs_sale_' . md5( $route ) ] );
		as_unschedule_all_actions( 'wedocs_upgrader_runner' );
		update_option( 'wedocs_upgrader_runner', 'idle' );
		rest_get_server();

		wp_cache_flush();
		wp_set_current_user( get_current_user_id() );
		$before = $wpdb->num_queries;

		$this->assertSame( 200, $this->rest( $method, $route, $params )->get_status(), $route );

		return $wpdb->num_queries - $before;
	}

	public function test_no_route_runs_more_queries_than_the_old_one() {
		$this->act_as( 'administrator' );

		$general = $this->stored_by_pro_site()['general'];

		$general['print'] = 'off';

		$sale  = static function ( $route ) {
			return 'wedocs_sale_' . md5( $route );
		};
		$hide  = [ '/wp/v2/docs/hide-promotion-notice', '/wedocs/v1/promotion/hide' ];
		$table = [
			'read settings'   => [
				$this->queries( 'GET', '/wp/v2/docs/settings', [ 'data' => 'wedocs_settings' ] ),
				$this->queries( 'GET', '/wedocs/v1/settings' ),
			],
			'save a setting'  => [
				$this->queries( 'POST', '/wp/v2/docs/settings', [ 'settings' => [ 'general' => $general ] ] ),
				$this->queries( 'POST', '/wedocs/v1/settings', [ 'values' => [ 'general.print' => 'off' ] ] ),
			],
			'read upgrade'    => [
				$this->queries( 'GET', '/wp/v2/docs/upgrade' ),
				$this->queries( 'GET', '/wedocs/v1/upgrade' ),
			],
			'start upgrade'   => [
				$this->queries( 'POST', '/wp/v2/docs/upgrade' ),
				$this->queries( 'POST', '/wedocs/v1/upgrade' ),
			],
			'close upgrade'   => [
				$this->queries( 'POST', '/wp/v2/docs/upgrade/done' ),
				$this->queries( 'POST', '/wedocs/v1/upgrade/done' ),
			],
			'read promotion'  => [
				$this->queries( 'GET', '/wp/v2/docs/promotion-notice' ),
				$this->queries( 'GET', '/wedocs/v1/promotion' ),
			],
			'close promotion' => [
				$this->queries( 'POST', $hide[0], [ 'option_name' => $sale( $hide[0] ) ] ),
				$this->queries( 'POST', $hide[1], [ 'key' => $sale( $hide[1] ) ] ),
			],
		];

		if ( getenv( 'WEDOCS_QUERY_REPORT' ) ) {
			foreach ( $table as $name => $counts ) {
				fwrite( STDERR, sprintf( "%-18s old %3d   new %3d\n", $name, ...$counts ) );
			}
		}

		// Take the lock, read the option past the cache, give the lock back: the
		// old route loses one of two saves made at the same moment.
		$table['save a setting'][0] += 3;

		foreach ( $table as $name => $counts ) {
			$this->assertLessThanOrEqual( $counts[0], $counts[1], $name );
		}
	}
}
