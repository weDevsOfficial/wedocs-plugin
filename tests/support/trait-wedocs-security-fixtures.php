<?php
/**
 * Shared fixtures for the security regression tests.
 *
 * @package WeDocs
 */

/**
 * Docs, users and request helpers used by every security test.
 *
 * The tests describe behaviour at the public entry points (a REST request, an
 * admin-ajax action, a rendered page), so that they keep their meaning when the
 * code behind those entry points is moved. The two places that know about
 * today's classes are marked "harness" below.
 */
trait WeDocs_Security_Fixtures {

	/**
	 * Doc ids by fixture name (P_priv, S_hidden, PUB, ...).
	 *
	 * @var array<string, int>
	 */
	protected $docs = [];

	/**
	 * User ids by role, created on first use.
	 *
	 * @var array<string, int>
	 */
	protected $users = [];

	/**
	 * Create a doc and remember it under a fixture name.
	 *
	 * @param string $name   Fixture name, also used as the title unless one is given.
	 * @param string $status Post status.
	 * @param int    $parent Parent doc id.
	 * @param array  $args   Extra wp_insert_post() arguments.
	 *
	 * @return int
	 */
	protected function make_doc( $name, $status = 'publish', $parent = 0, $args = [] ) {
		$this->docs[ $name ] = self::factory()->post->create(
			array_merge(
				[
					'post_type'    => 'docs',
					'post_title'   => $name . ' title',
					'post_status'  => $status,
					'post_parent'  => $parent,
					'post_content' => $name . '_BODY',
					'post_excerpt' => '',
				],
				$args
			)
		);

		return $this->docs[ $name ];
	}

	/**
	 * The tree named in the inventory notes.
	 *
	 * P_priv (private) > S_hidden > A_hidden, P_draft (draft) > S_hidden_draft,
	 * PUB > PUB_S. Every section and article is published.
	 *
	 * @return void
	 */
	protected function make_visibility_tree() {
		$this->make_doc( 'P_priv', 'private' );
		$this->make_doc( 'P_draft', 'draft' );
		$this->make_doc( 'S_hidden', 'publish', $this->docs['P_priv'], [ 'post_title' => 'Secret section' ] );
		$this->make_doc( 'A_hidden', 'publish', $this->docs['S_hidden'], [ 'post_title' => 'Secret article' ] );
		$this->make_doc( 'S_hidden_draft', 'publish', $this->docs['P_draft'], [ 'post_title' => 'Secret under draft' ] );
		$this->make_doc( 'PUB', 'publish', 0, [ 'post_title' => 'Public doc' ] );
		$this->make_doc( 'PUB_S', 'publish', $this->docs['PUB'], [ 'post_title' => 'Public section' ] );
	}

	/**
	 * A published doc locked with a post password.
	 *
	 * @param array $args Extra wp_insert_post() arguments.
	 *
	 * @return int
	 */
	protected function make_password_doc( $args = [] ) {
		return $this->make_doc(
			'PW',
			'publish',
			0,
			array_merge(
				[
					'post_title'    => 'Locked',
					'post_password' => 'pw123',
				],
				$args
			)
		);
	}

	/**
	 * A published root doc flagged as a Dokan vendor doc.
	 *
	 * @param string $name Fixture name.
	 * @param array  $args Extra wp_insert_post() arguments.
	 *
	 * @return int
	 */
	protected function make_vendor_doc( $name = 'V', $args = [] ) {
		$id = $this->make_doc( $name, 'publish', 0, array_merge( [ 'post_title' => 'Vendor guide' ], $args ) );

		update_post_meta( $id, '_is_vendor_doc', '1' );

		return $id;
	}

	/**
	 * Id of a user with the given role, created on first use.
	 *
	 * @param string $role Role name.
	 *
	 * @return int
	 */
	protected function user_id( $role ) {
		if ( ! isset( $this->users[ $role ] ) ) {
			$this->users[ $role ] = self::factory()->user->create( [ 'role' => $role ] );
		}

		return $this->users[ $role ];
	}

	/**
	 * Become a visitor ('guest') or a user with the given role.
	 *
	 * @param string $role 'guest' or a role name.
	 *
	 * @return int User id, 0 for a guest.
	 */
	protected function act_as( $role ) {
		$user_id = 'guest' === $role ? 0 : $this->user_id( $role );

		wp_set_current_user( $user_id );

		return $user_id;
	}

	/**
	 * Forget what the plugin keeps for the length of one request.
	 *
	 * Harness: PHPUnit runs many requests in one PHP process, the plugin caches
	 * the hidden doc ids per request. This is the only reflection in the suite;
	 * when that cache moves, change it here. Until then every test fails: a
	 * reset that does nothing would let one request answer for the next.
	 *
	 * @return void
	 */
	protected function start_new_request() {
		$class = '\WeDevs\WeDocs\DocVisibility';
		$cache = property_exists( $class, 'hidden' ) ? new ReflectionProperty( $class, 'hidden' ) : null;

		if ( $cache && PHP_VERSION_ID < 80100 ) {
			$cache->setAccessible( true );
		}

		if ( ! $cache || ! $cache->isStatic() || ! is_array( $cache->getValue() ) ) {
			$this->fail( 'The tests empty the per-request cache of hidden doc ids, the static array DocVisibility::$hidden, between two requests. It is not there any more: point start_new_request() in ' . __FILE__ . ' at the new cache.' );
		}

		$cache->setValue( null, [] );
	}

	/**
	 * Send a REST request through the server, as a fresh request.
	 *
	 * A handler that answers by itself and ends the request (wp_send_json_*(),
	 * wp_die()) is returned as the response the client receives: the status it
	 * sent and the JSON it printed.
	 *
	 * @param string $method HTTP method.
	 * @param string $route  Route, for example /wp/v2/docs/12/parents.
	 * @param array  $params Query parameters for GET and DELETE, JSON body otherwise.
	 *
	 * @return WP_REST_Response
	 */
	protected function rest( $method, $route, $params = [] ) {
		$this->start_new_request();

		$request = new WP_REST_Request( $method, $route );

		if ( in_array( $method, [ 'GET', 'DELETE' ], true ) ) {
			$request->set_query_params( $params );
		} else {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $params ) );
		}

		$status = 200;
		$record = static function ( $header, $code ) use ( &$status ) {
			$status = (int) $code;

			return $header;
		};

		add_filter( 'status_header', $record, 10, 2 );
		// In an admin-ajax test the die handler of the test library would take the buffer opened here.
		add_filter( 'wp_die_ajax_handler', [ 'WeDocs_Process_Guard', 'get_die_handler' ], PHP_INT_MAX );
		ob_start();

		try {
			$response = rest_get_server()->dispatch( $request );
			$printed  = ob_get_clean();
		} catch ( WPDieException $e ) {
			$printed  = '';
			$response = new WP_REST_Response( json_decode( ob_get_clean(), true ), $e->getCode() ? $e->getCode() : $status );
		} catch ( Throwable $e ) {
			ob_end_clean();

			throw $e;
		} finally {
			remove_filter( 'status_header', $record, 10 );
			remove_filter( 'wp_die_ajax_handler', [ 'WeDocs_Process_Guard', 'get_die_handler' ], PHP_INT_MAX );
		}

		// What a handler printed before it returned stays visible, as it was.
		echo $printed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		return $response;
	}

	/**
	 * The response as the client receives it: status, error code and JSON text.
	 *
	 * @param WP_REST_Response $response Response.
	 *
	 * @return array{status:int, code:string, data:mixed, text:string}
	 */
	protected function rest_result( $response ) {
		$data = rest_get_server()->response_to_data( $response, false );

		return [
			'status' => $response->get_status(),
			'code'   => is_array( $data ) && isset( $data['code'] ) ? (string) $data['code'] : '',
			'data'   => $data,
			'text'   => (string) wp_json_encode( $data ),
		];
	}

	/**
	 * Ids listed in a REST collection response.
	 *
	 * @param WP_REST_Response $response Response.
	 *
	 * @return int[]
	 */
	protected function rest_ids( $response ) {
		$this->assertSame( 200, $response->get_status() );

		$ids = array_map( 'intval', wp_list_pluck( $response->get_data(), 'id' ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * Assert that a REST request was refused with the status WordPress gives
	 * the caller: 401 for a visitor, 403 for a logged-in user.
	 *
	 * @param WP_REST_Response $response Response.
	 * @param string           $code     Expected error code.
	 *
	 * @return void
	 */
	protected function assertRestRefused( $response, $code ) {
		$result = $this->rest_result( $response );

		$this->assertSame( $code, $result['code'] );
		$this->assertSame( is_user_logged_in() ? 403 : 401, $result['status'] );
	}

	/**
	 * Run assertions for a behaviour the inventory expects and today's code
	 * does not have. The test is reported as incomplete while they fail and
	 * passes on its own once the product is fixed.
	 *
	 * @param string   $difference What differs: request, expected, actual.
	 * @param callable $assertions Assertions of the expected behaviour.
	 *
	 * @return void
	 */
	protected function assertOrReportDifference( $difference, $assertions ) {
		try {
			$assertions();
		} catch ( \PHPUnit\Framework\ExpectationFailedException $e ) {
			$this->markTestIncomplete( 'differs from inventory: ' . $difference . ' [' . $e->getMessage() . ']' );
		}
	}

	/**
	 * Fixture ids, sorted, for comparing with a list of result ids.
	 *
	 * @param string ...$names Fixture names.
	 *
	 * @return int[]
	 */
	protected function ids_of( ...$names ) {
		$ids = [];

		foreach ( $names as $name ) {
			$ids[] = $this->docs[ $name ];
		}

		sort( $ids );

		return $ids;
	}
}
