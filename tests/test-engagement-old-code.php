<?php
/**
 * Rules of the ajax actions and helpers of 2.x that no other test holds, so
 * that they stay when the actions are handed to the services.
 *
 * @package WeDocs
 */

/**
 * Runs as admin-ajax requests.
 */
class WeDocs_Engagement_Old_Code_Test extends WeDocs_Ajax_TestCase {

	/**
	 * Drop the headers a test sent.
	 */
	public function tear_down() {
		unset( $_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_CLIENT_IP'], $_SERVER['HTTP_X_REAL_IP'] );

		parent::tear_down();
	}

	/**
	 * Invariant 35. The address is the one of the connection, or none.
	 */
	public function test_the_client_address_comes_from_the_connection() {
		foreach ( [ 'HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'HTTP_X_REAL_IP' ] as $header ) {
			$_SERVER[ $header ] = '9.9.9.9';
		}

		$_SERVER['REMOTE_ADDR'] = '1.2.3.4';
		$this->assertSame( '1.2.3.4', wedocs_get_client_ip() );

		$_SERVER['REMOTE_ADDR'] = 'not-an-ip';
		$this->assertSame( '', wedocs_get_client_ip() );

		// A site behind a proxy it trusts can say so.
		add_filter( 'wedocs_client_ip', static function () {
			return '9.9.9.9';
		} );
		$this->assertSame( '9.9.9.9', wedocs_get_client_ip() );
	}

	/**
	 * Invariant 35. The window is counted per address and per bucket, and does
	 * not move with each call.
	 */
	public function test_the_rate_limit_has_a_fixed_window_per_address_and_bucket() {
		$_SERVER['REMOTE_ADDR'] = '1.2.3.4';
		$key                    = 'wedocs_rl_t_' . md5( '1.2.3.4' );

		$this->assertTrue( wedocs_rate_limit_ok( 't', 5, 3600 ) );

		$record           = get_transient( $key );
		$record['start'] -= 3000;
		set_transient( $key, $record, 600 );

		for ( $i = 2; $i <= 6; $i++ ) {
			$_SERVER['HTTP_X_FORWARDED_FOR'] = "9.9.9.$i";
			$_SERVER['HTTP_CLIENT_IP']       = "9.9.9.$i";

			$this->assertSame( $i <= 5, wedocs_rate_limit_ok( 't', 5, 3600 ), "call $i" );
		}

		$this->assertSame( $record['start'], get_transient( $key )['start'] );
		$this->assertLessThanOrEqual( 600, get_option( '_transient_timeout_' . $key ) - time() );

		$this->assertTrue( wedocs_rate_limit_ok( 'other', 5, 3600 ) );
		$_SERVER['REMOTE_ADDR'] = '5.6.7.8';
		$this->assertTrue( wedocs_rate_limit_ok( 't', 5, 3600 ) );
	}

	/**
	 * The arguments of the vote hook, for a visitor and for a user.
	 */
	public function test_the_vote_hook_gets_doc_vote_user_and_address() {
		$this->make_doc( 'PUB' );
		$calls = [];

		add_action(
			'wedocs_helpful_feedback_voted',
			static function ( ...$args ) use ( &$calls ) {
				$calls[] = $args;
			},
			10,
			9
		);

		foreach ( [ 'guest', 'subscriber' ] as $role ) {
			$this->act_as( $role );
			$this->ajax(
				'wedocs_helpful_feedback_vote',
				[
					'nonce'   => $this->nonce( 'wedocs_helpful_feedback_nonce' ),
					'post_id' => $this->docs['PUB'],
					'vote'    => 'no',
				]
			);
		}

		$this->assertSame(
			[
				[ $this->docs['PUB'], 'no', 0, '203.0.113.7' ],
				[ $this->docs['PUB'], 'no', $this->user_id( 'subscriber' ), '203.0.113.7' ],
			],
			$calls
		);
	}

	/**
	 * How long the vote of a visitor is remembered can be changed.
	 */
	public function test_the_time_a_visitor_vote_is_remembered_can_be_filtered() {
		$this->make_doc( 'PUB' );
		$key = wedocs_get_vote_ip_key( $this->docs['PUB'], '203.0.113.7' );

		wedocs_record_anonymous_vote( $this->docs['PUB'], '203.0.113.7', 'yes' );
		$this->assertEqualsWithDelta( MONTH_IN_SECONDS, get_option( '_transient_timeout_' . $key ) - time(), 5 );
		delete_transient( $key );

		add_filter( 'wedocs_anonymous_vote_ttl', static function () {
			return HOUR_IN_SECONDS;
		} );
		wedocs_record_anonymous_vote( $this->docs['PUB'], '203.0.113.7', 'yes' );
		$this->assertEqualsWithDelta( HOUR_IN_SECONDS, get_option( '_transient_timeout_' . $key ) - time(), 5 );
	}

	/**
	 * The arguments of the recipient filter of the help form.
	 */
	public function test_the_help_recipient_filter_gets_widget_and_post() {
		$this->make_doc( 'PUB' );
		$calls = [];

		add_filter(
			'wedocs_need_help_recipient',
			static function ( ...$args ) use ( &$calls ) {
				$calls[] = $args;

				return 'help@example.org';
			},
			10,
			9
		);

		$this->ajax(
			'wedocs_need_help_submit',
			[
				'widget_id' => 'abc123',
				'nonce'     => $this->nonce( 'wedocs_need_help_abc123' ),
				'post_id'   => $this->docs['PUB'],
				'message'   => 'Hello',
			]
		);

		$this->assertSame( [ [ '', 'abc123', $this->docs['PUB'] ] ], $calls );
		$this->assertSame( 'help@example.org', $this->sent_mails()[0]['to'][0][0] );
	}
}
