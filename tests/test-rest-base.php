<?php
/**
 * The base every wedocs/v1 controller stands on: the manager, the rate limiter
 * and the layering check.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\REST\Contracts\RestRoute;
use WeDevs\WeDocs\Services\RateLimiter;

/**
 * Parts that no docs route shows.
 */
class WeDocs_Rest_Base_Test extends WeDocs_Security_TestCase {

	public function test_a_controller_added_with_the_filter_is_registered() {
		$added = new class() implements RestRoute {
			public function register_routes() {
				register_rest_route(
					'wedocs/v1',
					'/added',
					[
						'methods'             => 'GET',
						'callback'            => '__return_empty_array',
						'permission_callback' => '__return_true',
					]
				);
			}
		};

		add_filter(
			'wedocs_rest_controllers',
			static function ( $controllers ) use ( $added ) {
				return array_merge( $controllers, [ $added, new stdClass() ] );
			}
		);

		$this->assertSame( 200, $this->rest( 'GET', '/wedocs/v1/added' )->get_status() );
		$this->assertArrayHasKey( '/wedocs/v1/docs', rest_get_server()->get_routes() );
	}

	public function test_the_rate_limiter_refuses_the_call_after_the_last_allowed_one() {
		$limiter = wedocs_get_container()->get( RateLimiter::class );

		for ( $i = 0; $i < 3; $i++ ) {
			$this->assertNull( $limiter->hit( 'test', 3, 60 ) );
		}

		$refused = $limiter->hit( 'test', 3, 60 );

		$this->assertSame( 'wedocs_rate_limited', $refused->get_error_code() );
		$this->assertSame( 429, $refused->get_error_data()['status'] );
		$this->assertEqualsWithDelta( 60, $refused->get_error_data()['retry_after'], 2 );

		// Another bucket and another address have a window of their own.
		$this->assertNull( $limiter->hit( 'other', 3, 60 ) );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.8';
		$this->assertNull( $limiter->hit( 'test', 3, 60 ) );
	}

	public function test_a_user_keeps_the_same_window_at_another_address() {
		$limiter = wedocs_get_container()->get( RateLimiter::class );

		$this->assertNull( $limiter->hit( 'test', 1, 60, 5 ) );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.8';
		$this->assertWPError( $limiter->hit( 'test', 1, 60, 5 ) );

		// Another user there, and a visitor, have windows of their own.
		$this->assertNull( $limiter->hit( 'test', 1, 60, 6 ) );
		$this->assertNull( $limiter->hit( 'test', 1, 60 ) );
	}

	public function test_a_site_behind_a_proxy_can_name_the_address() {
		$limiter = wedocs_get_container()->get( RateLimiter::class );
		$visitor = '198.51.100.1';

		add_filter(
			'wedocs_client_ip',
			static function () use ( &$visitor ) {
				return $visitor;
			}
		);

		$this->assertNull( $limiter->hit( 'test', 1, 60 ) );
		$visitor = '198.51.100.2';
		$this->assertNull( $limiter->hit( 'test', 1, 60 ) );
		$this->assertWPError( $limiter->hit( 'test', 1, 60 ) );
	}

	public function test_a_forwarded_address_does_not_open_a_new_window() {
		$limiter = wedocs_get_container()->get( RateLimiter::class );
		$limiter->hit( 'test', 1, 60 );

		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.1';
		$refused                         = $limiter->hit( 'test', 1, 60 );
		unset( $_SERVER['HTTP_X_FORWARDED_FOR'] );

		$this->assertWPError( $refused );
	}

	public function test_the_window_does_not_move_with_each_call() {
		$limiter = wedocs_get_container()->get( RateLimiter::class );
		$key     = 'wedocs_rl_test_' . md5( '203.0.113.7' );

		// 50 seconds of a window of 60 are over.
		set_transient(
			$key,
			[
				'count' => 1,
				'start' => time() - 50,
			],
			10
		);

		$this->assertNull( $limiter->hit( 'test', 2, 60 ) );
		$this->assertEqualsWithDelta( 10, get_option( '_transient_timeout_' . $key ) - time(), 2 );
		$this->assertEqualsWithDelta( 10, $limiter->hit( 'test', 2, 60 )->get_error_data()['retry_after'], 2 );
	}

	public function test_an_old_endpoint_and_a_new_one_share_a_bucket() {
		$limiter = wedocs_get_container()->get( RateLimiter::class );

		$this->assertTrue( wedocs_rate_limit_ok( 'test', 2, 60 ) );
		$this->assertNull( $limiter->hit( 'test', 2, 60 ) );
		$this->assertFalse( wedocs_rate_limit_ok( 'test', 2, 60 ) );
		$this->assertWPError( $limiter->hit( 'test', 2, 60 ) );
	}

	/**
	 * Behind a proxy a site names the visitor with the filter, and the old function counts by it too.
	 */
	public function test_the_old_function_counts_the_visitor_the_site_names() {
		$visitor = '198.51.100.1';
		add_filter(
			'wedocs_client_ip',
			static function () use ( &$visitor ) {
				return $visitor;
			}
		);

		$this->assertTrue( wedocs_rate_limit_ok( 'test', 1, 60 ) );
		$this->assertFalse( wedocs_rate_limit_ok( 'test', 1, 60 ) );

		$visitor = '198.51.100.2';
		$this->assertTrue( wedocs_rate_limit_ok( 'test', 1, 60 ) );
	}

	/**
	 * Files that break the layering, and what the check calls it.
	 *
	 * @return array[]
	 */
	public function data_broken_layers() {
		return [
			'query in a service'          => [ 'Services/A.php', 'new \WP_Query( [] );', 'DATA' ],
			'get_posts in a controller'   => [ 'REST/A.php', 'get_posts( [] );', 'DATA' ],
			'meta in a model'             => [ 'Models/A.php', 'get_post_meta( 1, "x", true );', 'DATA' ],
			'option in a service'         => [ 'Services/A.php', '\update_option( "x", 1 );', 'DATA' ],
			'wpdb in a controller'        => [ 'REST/A.php', 'global $wpdb;', 'DATA' ],
			'wpdb through GLOBALS'        => [ 'REST/A.php', '$GLOBALS["wpdb"]->query( "x" );', 'DATA' ],
			'store built in a service'    => [ 'Services/A.php', 'new \WeDevs\WeDocs\Stores\DocStore();', 'NEW' ],
			'service built in a service'  => [ 'Services/A.php', 'new DocTree( $store );', 'NEW' ],
			'store used by a controller'  => [ 'REST/A.php', 'use WeDevs\WeDocs\Stores\DocStore;', 'LAYER' ],
			'controller used by a store'  => [ 'Stores/A.php', 'use WeDevs\WeDocs\REST\Manager;', 'LAYER' ],
			'service used by a store'     => [ 'Stores/A.php', 'use WeDevs\WeDocs\Services\DocTree;', 'LAYER' ],
			'the ajax actions, a query'   => [ 'Ajax.php', 'new \WP_Query( [] );', 'DATA' ],
			'the ajax actions, a store'   => [ 'Ajax.php', 'use WeDevs\WeDocs\Stores\DocStore;', 'LAYER' ],
			'transient in a service'      => [ 'Services/A.php', 'get_transient( "x" );', 'DATA' ],
			'meta in an admin screen'     => [ 'Admin/A.php', 'get_post_meta( 1, "x", true );', 'DATA' ],
			'a store on a page'           => [ 'Frontend/A.php', 'use WeDevs\WeDocs\Stores\DocStore;', 'LAYER' ],
			'a store in the shortcode'    => [ 'Shortcode.php', 'use WeDevs\WeDocs\Stores\FaqStore;', 'LAYER' ],
			'terms in the post types'     => [ 'Post_Types.php', 'get_terms( [] );', 'DATA' ],
			'the admin in a service'      => [ 'Services/A.php', 'use WeDevs\WeDocs\Admin\Migrate;', 'LAYER' ],
			'the front end in a service'  => [ 'Services/A.php', 'use WeDevs\WeDocs\Frontend\Colors;', 'LAYER' ],
			'a widget in a service'       => [ 'Services/A.php', 'use WeDevs\WeDocs\Elementor\Widgets\DocsGrid;', 'LAYER' ],
			'a hook in a constructor'     => [ 'Assets.php', 'class A { public function __construct() { if ( 1 ) { $a = "{$b}"; } add_action( "x", "y" ); } }', 'HOOK' ],
			'controller in a service'     => [ 'Services/A.php', 'use WeDevs\WeDocs\REST\Manager;', 'LAYER' ],
			// These are fine.
			'query in a store'            => [ 'Stores/A.php', 'new \WP_Query( [] );', '' ],
			'model built in a service'    => [ 'Services/A.php', 'new Doc( 1 );', '' ],
			'method named get_option'     => [ 'Services/A.php', '$this->store->get_option( 1 );', '' ],
			'named in a comment'          => [ 'Services/A.php', '// WP_Query, get_posts() and $wpdb', '' ],
			'a hook after a constructor'  => [ 'Assets.php', 'class A { public function __construct() { if ( 1 ) { $a = "{$b}"; } } public function register_hooks() { add_action( "x", "y" ); } }', '' ],
			'a hook, no constructor body' => [ 'Admin/A.php', 'interface A { public function __construct(); } add_action( "x", "y" );', '' ],
			'a store in the templates'    => [ 'Templates/A.php', 'use WeDevs\WeDocs\Stores\TemplateStore;', '' ],
			'an exception with a reason'  => [ 'Services/DocsHome.php', 'use WeDevs\WeDocs\Frontend\Icons;', '' ],
			'not for another class'       => [ 'Services/DocsHome.php', 'use WeDevs\WeDocs\Frontend\Colors;', 'LAYER' ],
			'a step for one release'      => [ 'Upgrader/Upgrades/V_2_0_2.php', 'get_option( "x" );', '' ],
			'a file that is not judged'   => [ 'Old.php', 'get_posts( [] );', '' ],
		];
	}

	/**
	 * Eval 6: tests/contracts/architecture.php finds a broken layer.
	 *
	 * @dataProvider data_broken_layers
	 *
	 * @param string $file     File below includes/.
	 * @param string $code     Code in it.
	 * @param string $expected Start of the line the check prints, '' when it must pass.
	 */
	public function test_the_architecture_check_finds_a_broken_layer( $file, $code, $expected ) {
		$dir = get_temp_dir() . 'wedocs-layers-' . wp_generate_password( 8, false );

		foreach ( [ 'Services/DocTree.php', 'Stores/DocStore.php' ] as $known ) {
			wp_mkdir_p( dirname( "$dir/includes/$known" ) );
			file_put_contents( "$dir/includes/$known", '<?php' );
		}

		wp_mkdir_p( dirname( "$dir/includes/$file" ) );
		file_put_contents( "$dir/includes/$file", "<?php\n$code\n" );

		exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/contracts/architecture.php' ) . ' ' . escapeshellarg( $dir ) . ' 2>&1', $output, $status );

		$this->rmdir( $dir );
		$this->delete_folders( $dir );

		$output = implode( "\n", $output );

		if ( '' === $expected ) {
			$this->assertSame( [ 0, 'architecture ok' ], [ $status, $output ] );
		} else {
			$this->assertSame( 1, $status, $output );
			$this->assertStringStartsWith( "$expected includes/$file:2 ", $output );
		}
	}

	/**
	 * After every answer WordPress asks the permission callback of each method
	 * of the route, for the Allow header, with the request as it came: a GET
	 * reaches the callback of the POST without its arguments. rest_do_request()
	 * leaves this out, a request over HTTP does not.
	 */
	public function test_every_permission_callback_stands_a_request_of_another_method() {
		$this->act_as( 'administrator' );

		$doc    = $this->make_doc( 'ALLOW' );
		$server = rest_get_server();
		$routes = array_keys( $server->get_routes( 'wedocs/v1' ) );

		$this->assertGreaterThan( 5, count( $routes ) );

		foreach ( $routes as $route ) {
			$path = str_replace( [ '(?P<id>-?\d+)', '(?P<provider>[a-z0-9_-]+)' ], [ (string) $doc, 'openai' ], $route );

			$this->assertStringNotContainsString( '(?P', $path, 'Give this part of the route a value here.' );

			foreach ( [ 'GET', 'POST', 'DELETE' ] as $method ) {
				$request  = new WP_REST_Request( $method, $path );
				$response = new WP_REST_Response();

				$response->set_matched_route( $route );
				$request->set_url_params( $path === $route ? [] : [ 'id' => $doc ] );

				$this->assertInstanceOf( WP_REST_Response::class, rest_send_allow_header( $response, $server, $request ), "$method $route" );
			}
		}
	}
}
