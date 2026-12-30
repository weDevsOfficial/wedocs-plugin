<?php
/**
 * The numbers of the dashboard: what is counted for whom, what is kept, and
 * what `wedocs/v1/analytics` makes of it.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Stores\StatsStore;

require_once __DIR__ . '/support/class-wedocs-engagement-testcase.php';

/**
 * Counts through the pages and routes a reader uses, and reads the numbers as
 * the dashboard does.
 */
class WeDocs_Engagement_Dashboard_Test extends WeDocs_Engagement_TestCase {

	/**
	 * A published doc and a browser.
	 */
	public function set_up() {
		parent::set_up();

		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';
		$this->make_doc( 'PUB' );
	}

	/**
	 * What the dashboard gets, for the last 7 days unless told otherwise.
	 *
	 * @param array $params Parameters.
	 *
	 * @return array
	 */
	private function numbers( $params = [ 'days' => 7 ] ) {
		$user = get_current_user_id();
		$this->act_as( 'administrator' );
		$result = $this->v1( 'GET', 'analytics', $params );
		wp_set_current_user( $user );

		$this->assertSame( 200, $result['status'], $result['text'] );

		return $result['data'];
	}

	/**
	 * What was counted in the last 7 days, without what is 0.
	 *
	 * @return array<string, int> By metric.
	 */
	private function counted() {
		return array_filter( wp_list_pluck( $this->numbers()['counts'], 'now' ) );
	}

	/**
	 * Tell the site what a reader has searched for.
	 *
	 * @param string $words   Words.
	 * @param int    $results Docs the reader was shown.
	 */
	private function search_for( $words, $results = 1 ) {
		$answer = $this->v1(
			'POST',
			'search/count',
			[
				'query'   => $words,
				'results' => $results,
			]
		);

		// The same for everybody, counted or not.
		$this->assertSame( [ 204, null ], [ $answer['status'], $answer['data'] ] );
	}

	/**
	 * The words that are stored.
	 *
	 * @return string[]
	 */
	private function stored_terms() {
		global $wpdb;

		return $wpdb->get_col( "SELECT term FROM {$wpdb->prefix}wedocs_search_terms ORDER BY term" );
	}

	/**
	 * A day some days ago, in the time zone of the site.
	 *
	 * @param int $ago Days.
	 *
	 * @return string `Y-m-d`.
	 */
	private function day( $ago ) {
		return current_datetime()->modify( "-$ago days" )->format( 'Y-m-d' );
	}

	/**
	 * Store the total of a day that is over.
	 *
	 * @param int    $ago    Days ago.
	 * @param string $metric Metric.
	 * @param int    $total  Total.
	 * @param string $name   Fixture name of the doc.
	 */
	private function had( $ago, $metric, $total, $name = 'PUB' ) {
		global $wpdb;

		$wpdb->insert(
			$wpdb->prefix . 'wedocs_stats',
			[
				'day'       => $this->day( $ago ),
				'metric'    => $metric,
				'object_id' => $this->docs[ $name ],
				'total'     => $total,
			]
		);
	}

	/**
	 * Who the numbers are about.
	 *
	 * @return array[] Role, browser, whether a view counts, whether a search counts.
	 */
	public function data_people() {
		$bot = 'Mozilla/5.0 (compatible; Googlebot/2.1)';

		return [
			'visitor'       => [ 'guest', 'Mozilla/5.0', true ],
			'subscriber'    => [ 'subscriber', 'Mozilla/5.0', true ],
			'author'        => [ 'author', 'Mozilla/5.0', true ],
			'editor'        => [ 'editor', 'Mozilla/5.0', false ],
			'administrator' => [ 'administrator', 'Mozilla/5.0', false ],
			'crawler'       => [ 'guest', $bot, false ],
		];
	}

	/**
	 * A view, a search in the page and a page of results of who reads the docs, not of who writes them.
	 *
	 * @dataProvider data_people
	 *
	 * @param string $role    Role.
	 * @param string $browser Browser.
	 * @param bool   $counts  Whether they are counted.
	 */
	public function test_views_and_searches_of_readers_are_counted( $role, $browser, $counts ) {
		$_SERVER['HTTP_USER_AGENT'] = $browser;
		$this->act_as( $role );

		$this->assertSame( 200, $this->visit( get_permalink( $this->docs['PUB'] ) )['status'] );
		$this->search_for( 'Refund  Policy', 0 );
		$this->visit( home_url( '/?post_type=docs&s=pub' ) );

		$this->assertSame(
			$counts ? [
				'view'        => 1,
				'search'      => 2,
				'search_none' => 1,
			] : [],
			$this->counted()
		);
		$this->assertSame( $counts ? [ 'pub', 'refund policy' ] : [], $this->stored_terms() );
	}

	/**
	 * The next page of results is the same search, and a search of the whole site is none of the docs.
	 */
	public function test_other_pages_of_results_are_no_search_of_the_docs() {
		update_option( 'posts_per_page', 1 );
		$this->make_doc( 'PUB_2' );

		$this->visit( home_url( '/?s=pub' ) );
		$this->assertSame( 200, $this->visit( home_url( '/?post_type=docs&s=pub&paged=2' ) )['status'] );

		$this->assertSame( [], $this->counted() );
	}

	/**
	 * A vote is a number of its day.
	 */
	public function test_a_vote_is_counted() {
		$this->v1( 'POST', 'feedback/' . $this->docs['PUB'] . '/vote', [ 'vote' => 'no' ] );

		$this->assertSame( [ 'vote_no' => 1 ], $this->counted() );
		$this->assertSame( 1, array_reverse( $this->numbers()['daily'] )[0]['no'] );
	}

	/**
	 * A caller can name any browser, so one address has a limit. The page and
	 * the search are answered as before, and other readers still count.
	 */
	public function test_one_address_cannot_fill_the_numbers() {
		$this->use_up( 'count_view', Analytics::VIEWS_PER_HOUR, 1 );
		$this->use_up( 'count_search', Analytics::SEARCHES_PER_HOUR, 1 );

		foreach ( [ 'One/1.0', 'Two/1.0', 'Three/1.0' ] as $browser ) {
			$_SERVER['HTTP_USER_AGENT'] = $browser;

			$this->assertSame( 200, $this->visit( get_permalink( $this->docs['PUB'] ) )['status'] );
			$this->search_for( $browser );
		}

		$this->assertSame(
			[
				'view'   => 1,
				'search' => 1,
			],
			$this->counted()
		);
		$this->assertSame( [ 'one/1.0' ], $this->stored_terms() );

		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
		$this->visit( get_permalink( $this->docs['PUB'] ) );
		$this->search_for( 'x-ray' );

		$this->assertSame(
			[
				'view'   => 2,
				'search' => 2,
			],
			$this->counted()
		);
	}

	/**
	 * What a reader can type, and what is kept of it.
	 *
	 * @return array[] Words, the term that is stored or null.
	 */
	public function data_words() {
		return [
			'address'                => [ 'reader@example.org', null ],
			'address in a sentence'  => [ 'login of reader @ example.org', null ],
			'address of a URL'       => [ 'reader%40example.org', null ],
			'address, wide sign'     => [ 'reader＠example.org', null ],
			'phone number'           => [ '+1 (555) 010-9999', null ],
			'card number'            => [ 'card 4111 1111 1111 1111 refused', null ],
			'six digits'             => [ 'order 123456', null ],
			'digits of another land' => [ 'رقم ١٢٣٤٥٦', null ],
			'five digits'            => [ 'error 12345', 'error 12345' ],
			'a version'              => [ 'PHP 8.1.27', 'php 8.1.27' ],
			'other letters'          => [ 'ÜBERSICHT', 'übersicht' ],
		];
	}

	/**
	 * The search counts, and words that can name a person are not kept.
	 *
	 * @dataProvider data_words
	 *
	 * @param string      $words Words.
	 * @param string|null $term  What is stored.
	 */
	public function test_personal_words_are_not_kept( $words, $term ) {
		$this->search_for( $words, 0 );

		$this->assertSame( null === $term ? [] : [ $term ], $this->stored_terms() );
		$this->assertSame( null === $term ? [] : [ $term ], array_column( $this->numbers()['not_found'], 'term' ) );
		$this->assertSame(
			[
				'search'      => 1,
				'search_none' => 1,
			],
			$this->counted()
		);
	}

	/**
	 * What readers miss: words that found nothing the last time.
	 */
	public function test_words_leave_the_list_once_they_find_a_doc() {
		$this->search_for( 'invoices', 0 );
		$this->search_for( 'refunds', 0 );
		$this->search_for( 'Refunds', 0 );

		$this->assertSame(
			[
				'refunds'  => 2,
				'invoices' => 1,
			],
			array_column( $this->numbers()['not_found'], 'searches', 'term' )
		);

		$this->search_for( 'refunds', 3 );

		$this->assertSame( [ 'invoices' ], array_column( $this->numbers()['not_found'], 'term' ) );
	}

	/**
	 * Cut at 100 characters, not bytes: a longer one would not fit, and be lost.
	 */
	public function test_long_words_are_cut() {
		$this->search_for( str_repeat( 'é', 150 ) );
		$this->search_for( str_repeat( 'é', 120 ) );

		$this->assertSame( [ str_repeat( 'é', 100 ) ], $this->stored_terms() );
	}

	/**
	 * The table of words does not grow without an end: the ones nobody has searched for the longest go.
	 */
	public function test_the_oldest_words_make_room() {
		global $wpdb;

		$rows = [];

		for ( $i = 1; $i <= StatsStore::MAX_TERMS; $i++ ) {
			$rows[] = $wpdb->prepare( '( %s, 1, 1, %s )', "term $i", $this->day( 500 === $i ? 9 : 2 ) );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- each row is prepared above.
		$wpdb->query( "INSERT INTO {$wpdb->prefix}wedocs_search_terms ( term, searches, results, last_searched ) VALUES " . implode( ', ', $rows ) );

		$this->search_for( 'term 7' );
		$this->assertContains( 'term 500', $this->stored_terms(), 'One that is there already takes no place.' );

		$this->search_for( 'new' );
		$terms = $this->stored_terms();

		$this->assertCount( StatsStore::MAX_TERMS, $terms );
		$this->assertContains( 'new', $terms );
		$this->assertNotContains( 'term 500', $terms );
	}

	/**
	 * The tables can be missing: before the first visit to the admin after an
	 * update, or because a tool has dropped them.
	 *
	 * @return array[] Whether the site has noted that it counts.
	 */
	public function data_missing_tables() {
		return [
			'never created' => [ false ],
			'dropped'       => [ true ],
		];
	}

	/**
	 * Readers and the dashboard get their answers without the tables.
	 *
	 * @dataProvider data_missing_tables
	 *
	 * @param bool $noted Whether the site has noted that it counts.
	 */
	public function test_everything_answers_without_the_tables( $noted ) {
		global $wpdb;

		// WordPress prints a database error where it happens.
		$this->expectOutputString( '' );

		// Dropping them would end the transaction of the test. The posts keep their table names.
		$prefix       = $wpdb->prefix;
		$wpdb->prefix = 'gone_';

		if ( ! $noted ) {
			delete_option( StatsStore::SINCE_OPTION );
		}

		try {
			$page = $this->visit( get_permalink( $this->docs['PUB'] ) );
			$this->search_for( 'refunds', 0 );
			$numbers = $this->numbers();
		} finally {
			$wpdb->prefix = $prefix;
		}

		$this->assertSame( 200, $page['status'] );
		$this->assertStringContainsString( 'PUB_BODY', $page['html'] );
		$this->assertStringNotContainsString( 'gone_', $page['html'] );
		$this->assertSame( [ 0, 0 ], [ $numbers['counts']['view']['now'], $numbers['counts']['search']['now'] ] );
		$this->assertSame( [ [], [] ], [ $numbers['popular'], $numbers['not_found'] ] );
		// What needs no table is there.
		$this->assertSame( [ 1, 1 ], [ $numbers['totals']['docs'], $numbers['totals']['views'] ] );
	}

	/**
	 * An update runs no installer: the first visit to the admin starts the counting.
	 */
	public function test_an_updated_site_starts_to_count() {
		global $wpdb;

		$analytics = wedocs_get_container()->get( Analytics::class );
		$this->assertNotFalse( has_action( 'admin_init', [ $analytics, 'start_counting' ] ) );

		$prefix       = $wpdb->prefix;
		$wpdb->prefix = 'updated_';
		delete_option( StatsStore::SINCE_OPTION );

		try {
			$before = $this->numbers();
			$analytics->start_counting();
			$this->visit( get_permalink( $this->docs['PUB'] ) );
			$this->search_for( 'refunds', 0 );
			$after = $this->numbers();
		} finally {
			// The test library makes them temporary tables.
			$wpdb->query( 'DROP TABLE IF EXISTS updated_wedocs_stats' );
			$wpdb->query( 'DROP TABLE IF EXISTS updated_wedocs_search_terms' );
			$wpdb->prefix = $prefix;
		}

		$this->assertSame( [ '', [] ], [ $before['period']['since'], $before['daily'] ] );
		$this->assertSame( $this->day( 0 ), $after['period']['since'] );
		$this->assertSame( [ 1, 1 ], [ $after['counts']['view']['now'], $after['counts']['search']['now'] ] );
		$this->assertCount( 1, $after['daily'], 'No day before the counting is made up.' );
	}

	/**
	 * 7 days with today, against the 7 before them.
	 */
	public function test_the_days_are_compared_with_those_before() {
		update_option( StatsStore::SINCE_OPTION, $this->day( 14 ) );

		foreach ( [ 0 => 1, 6 => 10, 7 => 100, 13 => 1000, 14 => 10000 ] as $ago => $views ) {
			$this->had( $ago, 'view', $views );
		}

		$numbers = $this->numbers();

		$this->assertTrue( $numbers['period']['compared'] );
		$this->assertSame(
			[
				'now'    => 11,
				'before' => 1100,
			],
			$numbers['counts']['view']
		);
		$this->assertSame( 11, $numbers['popular'][0]['views'] );
		// The graph has every day, the oldest first.
		$this->assertSame( array_map( [ $this, 'day' ], range( 6, 0 ) ), array_column( $numbers['daily'], 'day' ) );
		$this->assertSame( [ 10, 0, 0, 0, 0, 0, 1 ], array_column( $numbers['daily'], 'views' ) );
	}

	/**
	 * Without all of the days before, a comparison would show a growth that was none.
	 */
	public function test_days_that_were_not_counted_in_full_are_not_compared() {
		// Counting began in the middle of the first of the 7 days before.
		update_option( StatsStore::SINCE_OPTION, $this->day( 13 ) );
		$this->had( 13, 'view', 5 );
		$this->had( 0, 'view', 2 );

		$numbers = $this->numbers();

		$this->assertFalse( $numbers['period']['compared'] );
		$this->assertSame(
			[
				'now'    => 2,
				'before' => null,
			],
			$numbers['counts']['view']
		);
	}

	/**
	 * The daily clean-up of WordPress takes what is older than 400 days, and nothing else.
	 */
	public function test_old_numbers_are_deleted() {
		global $wpdb;

		foreach ( [ 401, 400, 0 ] as $ago ) {
			$this->had( $ago, 'view', 1 );
			$wpdb->insert(
				$wpdb->prefix . 'wedocs_search_terms',
				[
					'term'          => "term $ago",
					'last_searched' => $this->day( $ago ) . ' 12:00:00',
				]
			);
		}

		do_action( 'wp_scheduled_delete' );

		$this->assertSame( [ $this->day( 400 ), $this->day( 0 ) ], $wpdb->get_col( "SELECT day FROM {$wpdb->prefix}wedocs_stats ORDER BY day" ) );
		$this->assertSame( [ 'term 0', 'term 400' ], $this->stored_terms() );
	}

	/**
	 * Docs that are closed to who looks: an article below a private doc, a
	 * private doc of a vendor and a draft kept for administrators.
	 *
	 * They have the highest numbers, and there are more than a list is long.
	 */
	public function test_no_list_names_a_doc_the_user_may_not_read() {
		global $wpdb;

		$owner  = [ 'post_author' => $this->user_id( 'administrator' ) ];
		$closed = [ 'PRIVATE', 'VENDOR', 'ADMIN_ONLY' ];

		$this->make_doc( 'PRIVATE', 'private', 0, $owner );
		$this->make_vendor_doc( 'VENDOR', $owner + [ 'post_status' => 'private', 'post_title' => 'VENDOR title' ] );
		$this->make_doc( 'ADMIN_ONLY', 'draft', 0, $owner );
		$this->forbid_editing( 'ADMIN_ONLY' );

		foreach ( [ 'PRIVATE', 'VENDOR' ] as $parent ) {
			for ( $i = 1; $i <= Analytics::LISTED; $i++ ) {
				$name     = "{$parent}_A$i";
				$closed[] = $name;

				$this->make_doc( $name, 'publish', $this->docs[ $parent ], $owner );
				$this->had( 0, 'view', 50, $name );
				$this->had( 0, 'vote_yes', 'PRIVATE' === $parent ? 50 : 1, $name );
				$this->had( 0, 'vote_no', 'PRIVATE' === $parent ? 1 : 50, $name );
			}
		}

		$this->make_doc( 'OLD' );
		$wpdb->update( $wpdb->posts, [ 'post_modified' => '2020-01-01 00:00:00' ], [ 'ID' => $this->docs['OLD'] ] );
		$wpdb->update( $wpdb->posts, [ 'post_modified' => '2019-01-01 00:00:00' ], [ 'ID' => $this->docs['PRIVATE_A1'] ] );
		clean_post_cache( $this->docs['OLD'] );
		clean_post_cache( $this->docs['PRIVATE_A1'] );

		$this->had( 0, 'view', 3 );
		$this->had( 0, 'vote_yes', 2 );
		$this->had( 1, 'vote_no', 1 );

		$lists = [ 'popular', 'most_helpful', 'needs_work', 'recent' ];
		$open  = [
			'popular'      => [ $this->docs['PUB'] ],
			'most_helpful' => [ $this->docs['PUB'] ],
			'needs_work'   => [ $this->docs['PUB'], $this->docs['OLD'] ],
			'recent'       => [ $this->docs['PUB'], $this->docs['OLD'] ],
		];

		foreach ( [ 'edit_docs', wedocs_get_publish_cap() ] as $cap ) {
			$this->act_with_caps( [ $cap ] );
			$result = $this->v1( 'GET', 'analytics', [ 'days' => 7 ] );

			foreach ( $lists as $list ) {
				$this->assertSame( $open[ $list ], array_column( $result['data'][ $list ], 'id' ), "$list for $cap" );
			}

			foreach ( $closed as $name ) {
				$this->assertStringNotContainsString( "$name title", $result['text'], $cap );
			}
		}

		// They were there to be found.
		$all = $this->numbers();

		foreach ( $lists as $list ) {
			$this->assertNotEmpty( array_diff( array_column( $all[ $list ], 'id' ), $open[ $list ] ), $list );
		}
	}

	/**
	 * What can be asked for.
	 *
	 * @return array[] Parameters, days that are answered or null for a refusal.
	 */
	public function data_ranges() {
		return [
			'left out'    => [ [], 30 ],
			'7'           => [ [ 'days' => '7' ], 7 ],
			'30'          => [ [ 'days' => '30' ], 30 ],
			'90'          => [ [ 'days' => '90' ], 90 ],
			'0'           => [ [ 'days' => '0' ], null ],
			'-7'          => [ [ 'days' => '-7' ], null ],
			'another one' => [ [ 'days' => '14' ], null ],
			'a million'   => [ [ 'days' => '1000000' ], null ],
			'a word'      => [ [ 'days' => 'week' ], null ],
			'a list'      => [ [ 'days' => [ 7 ] ], null ],
		];
	}

	/**
	 * Only the three ranges of the screen, each with all its days.
	 *
	 * @dataProvider data_ranges
	 *
	 * @param array    $params Parameters.
	 * @param int|null $days   Days that are answered, null for a refusal.
	 */
	public function test_the_range( $params, $days ) {
		update_option( StatsStore::SINCE_OPTION, $this->day( 300 ) );

		if ( null === $days ) {
			$this->act_as( 'administrator' );
			$result = $this->v1( 'GET', 'analytics', $params );

			$this->assertSame( [ 400, 'rest_invalid_param' ], [ $result['status'], $result['code'] ] );

			return;
		}

		$numbers = $this->numbers( $params );

		$this->assertSame( $days, $numbers['period']['days'] );
		$this->assertCount( $days, $numbers['daily'] );
	}

	/**
	 * An add-on reads the numbers and puts its own beside them.
	 */
	public function test_an_add_on_can_add_a_list() {
		$this->had( 0, 'view', 4 );

		add_filter(
			'wedocs_dashboard_stats',
			static function ( $data ) {
				return $data + [ 'twice' => 2 * $data['counts']['view']['now'] ];
			}
		);

		$this->assertSame( 8, $this->numbers()['twice'] );
	}

	/**
	 * The filter that lets a user into the docs screen, as an add-on does for
	 * one doc, does not open the numbers and search words of the whole site.
	 */
	public function test_a_user_let_into_the_docs_does_not_get_the_numbers() {
		$this->act_as( 'subscriber' );
		add_filter(
			'wedocs_publish_cap',
			static function () {
				return 'read';
			}
		);

		$this->assertSame( 403, $this->v1( 'GET', 'analytics', [ 'days' => 7 ] )['status'] );
	}
}
