<?php
/**
 * The database update and the promotion on wedocs/v1.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-settings-api-testcase.php';

/**
 * Behaviour behind wedocs/v1/upgrade and wedocs/v1/promotion.
 */
class WeDocs_Housekeeping_Rest_Test extends WeDocs_Settings_Api_TestCase {

	public function set_up() {
		parent::set_up();

		delete_option( 'wedocs_upgrader_runner' );
		$this->act_as( 'administrator' );
	}

	/**
	 * A promotion that runs from yesterday to tomorrow.
	 */
	private function promotion( $changes = [] ) {
		return array_merge(
			[
				'key'          => 'wedocs_test_sale',
				'start_date'   => gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) . ' UTC',
				'end_date'     => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ) . ' UTC',
				'title'        => 'Sale',
				'content'      => 'Up to 40% off',
				'action_url'   => 'https://wedocs.co/pricing/?a=1&b=2',
				'action_title' => 'Buy',
			],
			$changes
		);
	}

	/**
	 * What the route shows.
	 */
	private function shown() {
		$response = $this->rest( 'GET', '/wedocs/v1/promotion' );

		$this->assertSame( 200, $response->get_status() );

		return $response->get_data();
	}

	/**
	 * Close a promotion.
	 */
	private function hide( $params ) {
		return $this->rest_result( $this->rest( 'POST', '/wedocs/v1/promotion/hide', $params ) );
	}

	/**
	 * Background updates that wait.
	 */
	private function waiting() {
		return count(
			as_get_scheduled_actions(
				[
					'hook'   => 'wedocs_upgrader_runner',
					'status' => ActionScheduler_Store::STATUS_PENDING,
				],
				'ids'
			)
		);
	}

	public function data_versions() {
		return [
			'never stored, a site of a network' => [ null, true ],
			'old'                               => [ '1.7.4', true ],
			'the last one with an update'       => [ '2.1.17', false ],
			'newer'                             => [ '3.0.0', false ],
		];
	}

	/**
	 * @dataProvider data_versions
	 */
	public function test_an_update_is_needed_by_the_stored_version( $version, $needed ) {
		null === $version ? delete_option( 'wedocs_version' ) : update_option( 'wedocs_version', $version );

		$this->assertSame(
			[
				'status'       => '',
				'need_upgrade' => $needed,
			],
			$this->rest( 'GET', '/wedocs/v1/upgrade' )->get_data()
		);
	}

	/**
	 * From the click to the closed notice, with a double click.
	 */
	public function test_an_update_runs_once_and_is_closed() {
		update_option( 'wedocs_version', '1.7.4' );
		update_option( 'wedocs_settings', [ 'print' => 'off' ] );

		$running = [ 'status' => 'running', 'need_upgrade' => true ];

		$this->assertSame( $running, $this->rest( 'POST', '/wedocs/v1/upgrade' )->get_data() );
		$this->assertSame( $running, $this->rest( 'POST', '/wedocs/v1/upgrade' )->get_data() );
		$this->assertSame( 1, $this->waiting() );

		// What the background action runs.
		do_action( 'wedocs_upgrader_runner' );

		$this->assertSame( [ 'status' => 'done', 'need_upgrade' => false ], $this->rest( 'GET', '/wedocs/v1/upgrade' )->get_data() );
		$this->assertSame( 'off', get_option( 'wedocs_settings' )['general']['print'] );
		$this->assertSame( [ 'status' => 'close', 'need_upgrade' => false ], $this->rest( 'POST', '/wedocs/v1/upgrade/done' )->get_data() );
	}

	public function test_an_update_that_cannot_be_queued_is_an_error() {
		// Action Scheduler takes 0 for "not added".
		add_filter( 'pre_as_enqueue_async_action', '__return_zero' );

		$result = $this->rest_result( $this->rest( 'POST', '/wedocs/v1/upgrade' ) );

		$this->assertSame( [ 500, 'wedocs_upgrade_not_started' ], [ $result['status'], $result['code'] ] );
		$this->assertFalse( get_option( 'wedocs_upgrader_runner' ) );
	}

	public function test_the_promotion_is_asked_once_a_day_and_shown() {
		$this->promotion_file = wp_json_encode( $this->promotion( [ 'other' => 'x' ] ) );

		$expected = $this->promotion( [ 'logo_url' => WEDOCS_LOGO_URL ] );

		$this->assertEquals( $expected, $this->shown() );
		$this->assertEquals( $expected, $this->shown() );
		$this->assertSame( [ WEDOCS_PROMO_URL ], $this->http_calls );
	}

	/**
	 * Files that show nothing.
	 */
	public function data_nothing_to_show() {
		$day = static function ( $days ) {
			return gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS ) . ' UTC';
		};

		return [
			'no answer'         => [ new WP_Error( 'http', 'no' ) ],
			'not JSON'          => [ '<html>' ],
			'empty'             => [ '' ],
			'a text'            => [ '"x"' ],
			'over'              => [ [ 'end_date' => $day( -1 ) ] ],
			'not yet'           => [ [ 'start_date' => $day( 1 ) ] ],
			'no key'            => [ [ 'key' => '' ] ],
			'key is a list'     => [ [ 'key' => [ 'x' ] ] ],
			'no start'          => [ [ 'start_date' => null ] ],
			'no end'            => [ [ 'end_date' => null ] ],
		];
	}

	/**
	 * @dataProvider data_nothing_to_show
	 */
	public function test_nothing_is_shown( $file ) {
		$this->promotion_file = is_array( $file ) ? wp_json_encode( $this->promotion( $file ) ) : $file;

		$this->assertNull( $this->shown() );
		$this->assertNull( $this->shown() );
		$this->assertCount( 1, $this->http_calls );
	}

	public function test_what_the_file_says_cannot_become_markup_or_script() {
		$this->promotion_file = wp_json_encode(
			$this->promotion(
				[
					'title'      => 'A<script>alert(1)</script>',
					'action_url' => 'javascript:alert(1)',
				]
			)
		);

		$this->assertSame( 'A', $this->shown()['title'] );
		$this->assertSame( '', $this->shown()['action_url'] );
	}

	public function test_a_licensed_pro_turns_the_promotion_off() {
		$this->promotion_file = wp_json_encode( $this->promotion() );
		add_filter( 'wedocs_show_promotional_notice', '__return_false' );

		$this->assertNull( $this->shown() );
		$this->assertSame( [], $this->http_calls );
	}

	public function test_a_closed_promotion_stays_closed_on_every_screen() {
		$this->promotion_file = wp_json_encode( $this->promotion() );

		$this->assertSame( [ 'hidden' => true ], $this->hide( [ 'key' => 'wedocs_test_sale' ] )['data'] );
		$this->assertSame( 200, $this->hide( [ 'key' => 'wedocs_test_sale' ] )['status'], 'A second tab.' );
		$this->assertNull( $this->shown() );
		$this->assertFalse( $this->rest( 'GET', '/wp/v2/docs/promotion-notice' )->get_data() );
	}

	/**
	 * The old route writes "hide" into any option the request names.
	 */
	public function test_closing_a_promotion_cannot_write_another_option() {
		$blogname             = get_option( 'blogname' );
		$this->promotion_file = wp_json_encode( $this->promotion() );

		foreach ( [ 'blogname', 'no_such_option' ] as $key ) {
			$this->assertSame( 404, $this->hide( [ 'key' => $key ] )['status'] );
		}

		$this->assertFalse( get_option( 'no_such_option' ) );

		// Not even when the file itself names one.
		delete_transient( WEDOCS_PROMO_KEY );
		$this->promotion_file = wp_json_encode( $this->promotion( [ 'key' => 'blogname' ] ) );
		$this->hide( [ 'key' => 'blogname' ] );

		$this->assertSame( $blogname, get_option( 'blogname' ) );
	}

	/**
	 * Eval 9.
	 */
	public function test_bad_keys_are_refused() {
		foreach ( [ [], [ 'key' => '' ], [ 'key' => null ], [ 'key' => [ 'x' ] ], [ 'key' => 5 ], [ 'key' => str_repeat( 'x', 192 ) ] ] as $params ) {
			$result = $this->hide( $params );

			$this->assertSame( 400, $result['status'], $result['text'] );
			$this->assertNotSame( '', $result['code'] );
		}
	}
}
