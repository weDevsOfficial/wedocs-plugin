<?php

use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Stores\StatsStore;

/**
 * The tables of a site that was updated: an update runs no installer, so the
 * admin compares `wedocs_db_version` with WEDOCS_DB_VERSION.
 */
class WeDocs_Db_Version_Test extends WP_UnitTestCase {

	/**
	 * Changing a table ends the transaction every test runs in, so this one keeps nothing of its own.
	 */
	public function test_older_tables_are_updated_and_newer_ones_are_left_alone() {
		global $wpdb;

		$stats     = wedocs_get_container()->get( StatsStore::class );
		$analytics = wedocs_get_container()->get( Analytics::class );
		$columns   = static fn() => $wpdb->get_col( 'SHOW COLUMNS FROM changed_wedocs_search_terms' );
		$options   = [ StatsStore::SINCE_OPTION, StatsStore::VERSION_OPTION ];
		$before    = array_map( 'get_option', $options );
		$prefix    = $wpdb->prefix;

		$wpdb->prefix = 'changed_';
		array_map( 'delete_option', $options );

		try {
			$stats->create_tables();
			$new = get_option( StatsStore::VERSION_OPTION );

			// As a release before had it, with numbers since a while.
			update_option( StatsStore::SINCE_OPTION, '2026-01-02' );
			$wpdb->query( 'ALTER TABLE changed_wedocs_search_terms DROP COLUMN results' );

			update_option( StatsStore::VERSION_OPTION, '99.0' );
			$analytics->start_counting();
			$left = $columns();

			update_option( StatsStore::VERSION_OPTION, '2.9.0' );
			$analytics->start_counting();
			$updated = $columns();
			$after   = array_map( 'get_option', $options );
		} finally {
			$wpdb->query( 'DROP TABLE IF EXISTS changed_wedocs_stats' );
			$wpdb->query( 'DROP TABLE IF EXISTS changed_wedocs_search_terms' );
			$wpdb->prefix = $prefix;

			foreach ( $options as $index => $option ) {
				false === $before[ $index ] ? delete_option( $option ) : update_option( $option, $before[ $index ] );
			}
			self::commit_transaction();
		}

		$this->assertSame( WEDOCS_DB_VERSION, $new );
		$this->assertNotContains( 'results', $left, 'Tables of a newer weDocs stay as they are.' );
		$this->assertContains( 'results', $updated );
		$this->assertSame( [ '2026-01-02', WEDOCS_DB_VERSION ], $after, 'The day the counting started stays.' );
	}
}
