<?php
/**
 * Class WeDocs_Boot_Guards_Test
 *
 * @package WeDocs
 */

/**
 * weDocs refuses to load where it cannot run, and is not disturbed by another
 * plugin's copy of the container library.
 *
 * These cases need a PHP process weDocs has not loaded in yet, so each one
 * runs a script from tests/support/ or tests/contracts/ and reads its result.
 */
class WeDocs_Boot_Guards_Test extends WP_UnitTestCase {

	/**
	 * Run a PHP script of this repository in a new process.
	 *
	 * @param string $script    Path below the plugin folder.
	 * @param string ...$params Arguments.
	 *
	 * @return array{0: int, 1: string} Exit code and output.
	 */
	private function run_script( $script, ...$params ) {
		$command = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( dirname( __DIR__ ) . '/' . $script );

		foreach ( $params as $param ) {
			$command .= ' ' . escapeshellarg( $param );
		}

		exec( $command . ' 2>&1', $output, $code );

		return [ $code, implode( "\n", $output ) ];
	}

	/**
	 * Sites that cannot run weDocs, and the notice each one gets.
	 *
	 * PHP below the floor is the fourth scenario of the script. It needs an old
	 * PHP binary: `php7.4 tests/support/guard-runner.php php`.
	 */
	public function data_sites_that_cannot_run_wedocs() {
		return [
			'WordPress below the floor'      => [ 'wp', 'weDocs needs WordPress 6.6 or newer' ],
			'vendor/autoload.php is missing' => [ 'no-vendor', 'some of its files are missing' ],
			'lib/packages is missing'        => [ 'no-lib', 'some of its files are missing' ],
		];
	}

	/**
	 * @dataProvider data_sites_that_cannot_run_wedocs
	 */
	public function test_wedocs_stays_out_and_shows_a_notice( $scenario, $notice ) {
		list( $code, $output ) = $this->run_script( 'tests/support/guard-runner.php', $scenario );

		$this->assertSame( 0, $code, $output );
		$this->assertStringContainsString( "OK {$scenario}: no fatal error, weDocs not loaded", $output );
		$this->assertStringContainsString( $notice, $output );
	}

	public function test_this_site_passes_the_check_and_gets_no_notice() {
		global $wp_filter;

		$before = [
			isset( $wp_filter['admin_notices'] ) ? $wp_filter['admin_notices']->callbacks : [],
			isset( $wp_filter['admin_init'] ) ? $wp_filter['admin_init']->callbacks : [],
		];

		$this->assertTrue( wedocs_check_environment() );
		$this->assertSame(
			$before,
			[
				isset( $wp_filter['admin_notices'] ) ? $wp_filter['admin_notices']->callbacks : [],
				isset( $wp_filter['admin_init'] ) ? $wp_filter['admin_init']->callbacks : [],
			]
		);
	}

	public function test_the_floor_is_the_same_everywhere_it_is_written() {
		$header = get_file_data(
			WEDOCS_FILE,
			[
				'php' => 'Requires PHP',
				'wp'  => 'Requires at least',
			]
		);
		$readme = get_file_data(
			WEDOCS_PATH . '/readme.txt',
			[
				'php' => 'Requires PHP',
				'wp'  => 'Requires at least',
			]
		);

		$this->assertSame( WEDOCS_MIN_PHP, $header['php'] );
		$this->assertSame( WEDOCS_MIN_WP, $header['wp'] );
		$this->assertSame( WEDOCS_MIN_PHP, $readme['php'] );
		$this->assertSame( WEDOCS_MIN_WP, $readme['wp'] );
	}

	public function test_wedocs_starts_next_to_another_copy_of_the_container_library() {
		// The script starts WordPress itself and needs to know where the test library is.
		putenv( 'WP_TESTS_DIR=' . dirname( realpath( DIR_TESTDATA ) ) );

		list( $code, $output ) = $this->run_script( 'tests/support/boot-probe.php', dirname( __DIR__ ), 'front', '--before=' . __DIR__ . '/support/fake-unprefixed-container.php' );

		$this->assertSame( 0, $code, $output );
		$this->assertStringContainsString( 'League\Container\Container is loaded from ' . __DIR__ . '/support/fake-unprefixed-container.php', $output );
		$this->assertStringContainsString( 'wedocs_get_container() = WeDevs\WeDocs\ThirdParty\Packages\League\Container\Container', $output );
		$this->assertStringContainsString( 'wedocs_loaded fired 1 time(s)', $output );
		$this->assertStringContainsString( 'wedocs()->api = WeDevs\WeDocs\API', $output );
	}

	/**
	 * A class started from two places answers every event twice.
	 *
	 * @dataProvider data_requests
	 *
	 * @param string $request Kind of request.
	 */
	public function test_no_hook_is_added_twice( $request ) {
		putenv( 'WP_TESTS_DIR=' . dirname( realpath( DIR_TESTDATA ) ) );

		list( $code, $output ) = $this->run_script( 'tests/support/boot-probe.php', dirname( __DIR__ ), $request );

		$hooks = explode( "\n", strstr( $output, '[facade', true ) );

		$this->assertSame( 0, $code, $output );
		$this->assertGreaterThan( 50, count( $hooks ) );
		$this->assertSame( [], array_values( array_diff_assoc( $hooks, array_unique( $hooks ) ) ) );
	}

	public function data_requests() {
		return [ [ 'front' ], [ 'admin' ], [ 'rest' ], [ 'ajax' ] ];
	}

	public function test_the_plugin_names_no_unprefixed_container_class() {
		list( $code, $output ) = $this->run_script( 'tests/contracts/architecture.php' );

		$this->assertSame( 0, $code, $output );
	}

	public function test_the_architecture_check_fails_on_an_unprefixed_import() {
		$copy = get_temp_dir() . 'wedocs-architecture-' . getmypid();

		mkdir( $copy . '/includes', 0777, true );
		file_put_contents( $copy . '/includes/Prefixed.php', "<?php\nuse WeDevs\\WeDocs\\ThirdParty\\Packages\\League\\Container\\Container;\n" );

		list( $clean_code, $clean_output ) = $this->run_script( 'tests/contracts/architecture.php', $copy );

		file_put_contents( $copy . '/includes/Unprefixed.php', "<?php\nuse League\\Container\\Container;\n" );

		list( $code, $output ) = $this->run_script( 'tests/contracts/architecture.php', $copy );

		unlink( $copy . '/includes/Prefixed.php' );
		unlink( $copy . '/includes/Unprefixed.php' );
		rmdir( $copy . '/includes' );
		rmdir( $copy );

		$this->assertSame( 0, $clean_code, $clean_output );
		$this->assertSame( 1, $code, $output );
		$this->assertStringContainsString( 'UNPREFIXED includes/Unprefixed.php:2 League\Container\Container', $output );
		$this->assertStringNotContainsString( 'Prefixed.php:2 WeDevs', $output );
	}
}
