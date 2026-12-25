<?php
/**
 * Tests of the test harness: a run must not be able to end early and pass.
 *
 * @package WeDocs
 */

/**
 * Code under test that ends the request reaches the test as an exception,
 * and the run is watched for the endings nothing can intercept.
 */
class WeDocs_Security_Harness_Test extends WeDocs_Security_TestCase {

	/**
	 * Without the hooks of phpunit.xml.dist a bare exit() in the code under
	 * test ends the run with exit code 0 and no result.
	 */
	public function test_run_fails_when_php_ends_before_phpunit_has_reported() {
		$this->assertTrue( WeDocs_Process_Guard::is_armed(), 'PHPUnit runs without the WeDocs_Process_Guard extension of phpunit.xml.dist.' );
	}

	/**
	 * A REST or page request is not an admin-ajax request, here as on a site.
	 */
	public function test_code_under_test_does_not_see_an_admin_ajax_request() {
		$this->assertFalse( wp_doing_ajax() );
	}

	/**
	 * Outside admin-ajax wp_send_json() ends PHP with a bare die.
	 */
	public function test_json_answer_outside_admin_ajax_does_not_end_the_run() {
		$this->expectOutputString( '{"success":true,"data":"sent"}' );
		$this->expectException( WPDieException::class );

		wp_send_json_success( 'sent' );
	}

	/**
	 * In a JSON request wp_die() prints JSON and ends PHP.
	 */
	public function test_wp_die_in_a_json_request_does_not_end_the_run() {
		$_SERVER['HTTP_ACCEPT'] = 'application/json';

		$this->assertTrue( wp_is_json_request() );

		$died = null;

		try {
			wp_die( 'refused', '', [ 'response' => 403 ] );
		} catch ( WPDieException $e ) {
			$died = $e;
		} finally {
			unset( $_SERVER['HTTP_ACCEPT'] );
		}

		$this->assertInstanceOf( WPDieException::class, $died );
		$this->assertSame( 'refused', $died->getMessage() );
		$this->assertSame( 403, $died->getCode() );
	}

	/**
	 * A redirect is followed by exit.
	 */
	public function test_redirect_does_not_end_the_run() {
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'redirected to ' . admin_url( 'admin.php?page=wedocs' ) );

		wp_safe_redirect( admin_url( 'admin.php?page=wedocs' ) );
	}

	/**
	 * A REST handler that prints its answer and ends the request.
	 */
	public function test_rest_helper_returns_what_a_handler_sent_before_it_ended_the_request() {
		add_action(
			'rest_api_init',
			static function () {
				register_rest_route(
					'wedocs-tests/v1',
					'/answers-by-itself',
					[
						'methods'             => 'GET',
						'permission_callback' => '__return_true',
						'callback'            => static function () {
							wp_send_json_error( 'gone', 410 );
						},
					]
				);
			}
		);

		$result = $this->rest_result( $this->rest( 'GET', '/wedocs-tests/v1/answers-by-itself' ) );

		$this->assertSame( 410, $result['status'] );
		$this->assertSame(
			[
				'success' => false,
				'data'    => 'gone',
			],
			$result['data']
		);
	}
}
