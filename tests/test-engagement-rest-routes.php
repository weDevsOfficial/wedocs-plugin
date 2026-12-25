<?php
/**
 * What the votes, mail, search and analytics routes of wedocs/v1 accept, store
 * and answer.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-engagement-testcase.php';

/**
 * The roles are in test-engagement-rest-roles.php; here the caller is a visitor
 * unless a test says otherwise.
 */
class WeDocs_Engagement_Rest_Routes_Test extends WeDocs_Engagement_TestCase {

	/**
	 * One published doc.
	 */
	public function set_up() {
		parent::set_up();

		$this->make_doc( 'DOC' );
	}

	/**
	 * Send a request, %d in the path being the id of DOC.
	 *
	 * @param string $method Method.
	 * @param string $path   Path below /wedocs/v1/.
	 * @param array  $params Parameters.
	 *
	 * @return array{status:int, code:string, data:mixed, text:string}
	 */
	private function call( $method, $path, $params = [] ) {
		return $this->v1( $method, str_replace( '%d', (string) $this->docs['DOC'], $path ), $params );
	}

	/**
	 * Vote on DOC.
	 *
	 * @param string $vote yes or no.
	 *
	 * @return array Answer.
	 */
	private function vote( $vote = 'yes' ) {
		return $this->call( 'POST', 'feedback/%d/vote', [ 'vote' => $vote ] );
	}

	/**
	 * Mail feedback on DOC as a visitor.
	 *
	 * @param array $params Parameters that replace the usual ones, null to leave one out.
	 *
	 * @return array Answer.
	 */
	private function mail( $params = [] ) {
		return $this->call(
			'POST',
			'feedback/%d/mail',
			array_filter(
				array_merge(
					[
						'name'    => 'Reader',
						'email'   => 'reader@example.org',
						'subject' => 'A question',
						'message' => 'Hello',
					],
					$params
				),
				static function ( $value ) {
					return null !== $value;
				}
			)
		);
	}

	/**
	 * Send the "Need More Help" form of the widget abc123.
	 *
	 * @param array $params Parameters that replace the usual ones.
	 *
	 * @return array Answer.
	 */
	private function help( $params = [] ) {
		return $this->call(
			'POST',
			'feedback/help',
			array_merge(
				[
					'widget_id' => 'abc123',
					'nonce'     => wp_create_nonce( 'wedocs_need_help_abc123' ),
					'message'   => 'Hello',
				],
				$params
			)
		);
	}

	/**
	 * Requests that are wrong by themselves, whoever sends them.
	 *
	 * @return array[]
	 */
	public function data_bad_input() {
		$long  = str_repeat( 'x', 65536 );
		$mail  = [
			'name'    => 'Reader',
			'email'   => 'reader@example.org',
			'subject' => 'A question',
			'message' => 'Hello',
		];
		$help  = [
			'widget_id' => 'abc123',
			'nonce'     => 'x',
			'message'   => 'Hello',
		];
		$cases = [
			'vote: none'                      => [ 'POST', 'feedback/%d/vote', [] ],
			'vote: null'                      => [ 'POST', 'feedback/%d/vote', [ 'vote' => null ] ],
			'vote: maybe'                     => [ 'POST', 'feedback/%d/vote', [ 'vote' => 'maybe' ] ],
			'vote: a meta key'                => [ 'POST', 'feedback/%d/vote', [ 'vote' => '_edit_lock' ] ],
			'vote: true'                      => [ 'POST', 'feedback/%d/vote', [ 'vote' => true ] ],
			'vote: a list'                    => [ 'POST', 'feedback/%d/vote', [ 'vote' => [ 'yes' ] ] ],
			'comment: none'                   => [ 'POST', 'feedback/%d/comment', [] ],
			'comment: empty'                  => [ 'POST', 'feedback/%d/comment', [ 'feedback' => '' ] ],
			'comment: blank'                  => [ 'POST', 'feedback/%d/comment', [ 'feedback' => " \n\t" ] ],
			'comment: only tags'              => [ 'POST', 'feedback/%d/comment', [ 'feedback' => '<b></b><script>x</script>' ] ],
			'comment: a list'                 => [ 'POST', 'feedback/%d/comment', [ 'feedback' => [ 'x' ] ] ],
			'comment: too long'               => [ 'POST', 'feedback/%d/comment', [ 'feedback' => $long ] ],
			'mail: nothing'                   => [ 'POST', 'feedback/%d/mail', [] ],
			'mail: no name'                   => [ 'POST', 'feedback/%d/mail', array_diff_key( $mail, [ 'name' => 1 ] ) ],
			'mail: blank name'                => [ 'POST', 'feedback/%d/mail', [ 'name' => ' ' ] + $mail ],
			'mail: name a list'               => [ 'POST', 'feedback/%d/mail', [ 'name' => [ 'x' ] ] + $mail ],
			'mail: name too long'             => [ 'POST', 'feedback/%d/mail', [ 'name' => str_repeat( 'x', 201 ) ] + $mail ],
			'mail: no email'                  => [ 'POST', 'feedback/%d/mail', array_diff_key( $mail, [ 'email' => 1 ] ) ],
			'mail: empty email'               => [ 'POST', 'feedback/%d/mail', [ 'email' => '' ] + $mail ],
			'mail: no email address'          => [ 'POST', 'feedback/%d/mail', [ 'email' => 'reader' ] + $mail ],
			'mail: two addresses'             => [ 'POST', 'feedback/%d/mail', [ 'email' => 'a@example.org,b@example.org' ] + $mail ],
			'mail: address and a header'      => [ 'POST', 'feedback/%d/mail', [ 'email' => "a@example.org\nBcc: b@example.org" ] + $mail ],
			'mail: email a list'              => [ 'POST', 'feedback/%d/mail', [ 'email' => [ 'a@example.org' ] ] + $mail ],
			'mail: no subject'                => [ 'POST', 'feedback/%d/mail', array_diff_key( $mail, [ 'subject' => 1 ] ) ],
			'mail: blank subject'             => [ 'POST', 'feedback/%d/mail', [ 'subject' => ' ' ] + $mail ],
			'mail: subject a list'            => [ 'POST', 'feedback/%d/mail', [ 'subject' => [ 'x' ] ] + $mail ],
			'mail: subject too long'          => [ 'POST', 'feedback/%d/mail', [ 'subject' => str_repeat( 'x', 201 ) ] + $mail ],
			'mail: no message'                => [ 'POST', 'feedback/%d/mail', array_diff_key( $mail, [ 'message' => 1 ] ) ],
			'mail: message of tags only'      => [ 'POST', 'feedback/%d/mail', [ 'message' => '<br>' ] + $mail ],
			'mail: message a list'            => [ 'POST', 'feedback/%d/mail', [ 'message' => [ 'x' ] ] + $mail ],
			'mail: message too long'          => [ 'POST', 'feedback/%d/mail', [ 'message' => $long ] + $mail ],
			'help: nothing'                   => [ 'POST', 'feedback/help', [] ],
			'help: no nonce'                  => [ 'POST', 'feedback/help', array_diff_key( $help, [ 'nonce' => 1 ] ) ],
			'help: nonce a list'              => [ 'POST', 'feedback/help', [ 'nonce' => [ 'x' ] ] + $help ],
			'help: no widget'                 => [ 'POST', 'feedback/help', array_diff_key( $help, [ 'widget_id' => 1 ] ) ],
			'help: widget a list'             => [ 'POST', 'feedback/help', [ 'widget_id' => [ 'x' ] ] + $help ],
			'help: widget too long'           => [ 'POST', 'feedback/help', [ 'widget_id' => str_repeat( 'x', 101 ) ] + $help ],
			'help: no message'                => [ 'POST', 'feedback/help', array_diff_key( $help, [ 'message' => 1 ] ) ],
			'help: message too long'          => [ 'POST', 'feedback/help', [ 'message' => $long ] + $help ],
			'help: post -1'                   => [ 'POST', 'feedback/help', [ 'post_id' => -1 ] + $help ],
			'help: post no number'            => [ 'POST', 'feedback/help', [ 'post_id' => 'x' ] + $help ],
			'help: post a list'               => [ 'POST', 'feedback/help', [ 'post_id' => [ 1 ] ] + $help ],
			'help: page title a list'         => [ 'POST', 'feedback/help', [ 'page_title' => [ 'x' ] ] + $help ],
			'help: page address a list'       => [ 'POST', 'feedback/help', [ 'page_url' => [ 'x' ] ] + $help ],
			'help: name a list'               => [ 'POST', 'feedback/help', [ 'name' => [ 'x' ] ] + $help ],
			'help: email a list'              => [ 'POST', 'feedback/help', [ 'email' => [ 'x' ] ] + $help ],
			'help: subject a list'            => [ 'POST', 'feedback/help', [ 'subject' => [ 'x' ] ] + $help ],
			'help: save, no boolean'          => [ 'POST', 'feedback/help', [ 'save_to_elementor' => 'maybe' ] + $help ],
			'search: no query'                => [ 'GET', 'search', [] ],
			'search: query a list'            => [ 'GET', 'search', [ 'query' => [ 'x' ] ] ],
			'search: query too long'          => [ 'GET', 'search', [ 'query' => str_repeat( 'x', 201 ) ] ],
			'search: page 0'                  => [ 'GET', 'search', [ 'query' => 'x', 'page' => 0 ] ],
			'search: page -1'                 => [ 'GET', 'search', [ 'query' => 'x', 'page' => -1 ] ],
			'search: page a list'             => [ 'GET', 'search', [ 'query' => 'x', 'page' => [ 1 ] ] ],
			'search: page beyond any site'    => [ 'GET', 'search', [ 'query' => 'x', 'page' => '99999999999999999999' ] ],
			'search: page after the last'     => [ 'GET', 'search', [ 'query' => 'title', 'page' => 2 ] ],
			'search: per_page 0'              => [ 'GET', 'search', [ 'query' => 'x', 'per_page' => 0 ] ],
			'search: per_page -1'             => [ 'GET', 'search', [ 'query' => 'x', 'per_page' => -1 ] ],
			'search: per_page 101'            => [ 'GET', 'search', [ 'query' => 'x', 'per_page' => 101 ] ],
			'search: in 0'                    => [ 'GET', 'search', [ 'query' => 'x', 'in' => 0 ] ],
			'search: in -1'                   => [ 'GET', 'search', [ 'query' => 'x', 'in' => -1 ] ],
			'search: in no number'            => [ 'GET', 'search', [ 'query' => 'x', 'in' => 'x' ] ],
			'search: in a list'               => [ 'GET', 'search', [ 'query' => 'x', 'in' => [ 1 ] ] ],
			'quick: no query'                 => [ 'GET', 'search/quick', [] ],
			'quick: empty query'              => [ 'GET', 'search/quick', [ 'query' => '' ] ],
			'quick: one letter'               => [ 'GET', 'search/quick', [ 'query' => 'x' ] ],
			'quick: query a list'             => [ 'GET', 'search/quick', [ 'query' => [ 'xx' ] ] ],
			'quick: query too long'           => [ 'GET', 'search/quick', [ 'query' => str_repeat( 'x', 201 ) ] ],
			'quick: per_page -1'              => [ 'GET', 'search/quick', [ 'query' => 'xx', 'per_page' => -1 ] ],
			'quick: per_page 101'             => [ 'GET', 'search/quick', [ 'query' => 'xx', 'per_page' => 101 ] ],
			'grid: page 0'                    => [ 'GET', 'search/grid', [ 'page' => 0 ] ],
			'grid: page a list'               => [ 'GET', 'search/grid', [ 'page' => [ 1 ] ] ],
			'grid: widget a list'             => [ 'GET', 'search/grid', [ 'widget_id' => [ 'x' ] ] ],
			'grid: post -1'                   => [ 'GET', 'search/grid', [ 'post_id' => -1 ] ],
		];

		foreach ( [ 0, -1 ] as $id ) {
			$cases[ "vote: id $id" ]    = [ 'POST', "feedback/$id/vote", [ 'vote' => 'yes' ] ];
			$cases[ "comment: id $id" ] = [ 'POST', "feedback/$id/comment", [ 'feedback' => 'x' ] ];
			$cases[ "mail: id $id" ]    = [ 'POST', "feedback/$id/mail", $mail ];
		}

		return $cases;
	}

	/**
	 * Eval 9: a 400 with a code, and nothing changed or sent.
	 *
	 * @dataProvider data_bad_input
	 *
	 * @param string $method Method.
	 * @param string $path   Path below /wedocs/v1/.
	 * @param array  $params Parameters.
	 */
	public function test_bad_input_is_answered_with_a_400_and_changes_nothing( $method, $path, $params ) {
		$before = $this->stored();
		$result = $this->call( $method, $path, $params );

		$this->assertSame( 400, $result['status'], $result['text'] );
		$this->assertNotSame( '', $result['code'] );
		$this->assertSame( $before, $this->stored() );
		$this->assertSame( [], $this->mails() );
	}

	/**
	 * An id larger than the column answers like any id that does not exist.
	 */
	public function test_an_id_that_does_not_exist_answers_404() {
		foreach ( [ '99999999', '99999999999999999999' ] as $id ) {
			$result = $this->v1( 'POST', "feedback/$id/vote", [ 'vote' => 'yes' ] );

			$this->assertSame( [ 404, 'rest_doc_invalid_id' ], [ $result['status'], $result['code'] ] );
		}
	}

	/**
	 * Every open route, its bucket and how many calls its window allows.
	 *
	 * @return array[]
	 */
	public function data_limits() {
		return [
			'vote'         => [ 'POST', 'feedback/%d/vote', [ 'vote' => 'yes' ], 'doc_vote', 60 ],
			'comment'      => [ 'POST', 'feedback/%d/comment', [ 'feedback' => 'x' ], 'helpful_feedback', 5 ],
			'mail'         => [ 'POST', 'feedback/%d/mail', [ 'name' => 'R', 'email' => 'r@example.org', 'subject' => 'S', 'message' => 'M' ], 'doc_feedback', 5 ],
			'help'         => [ 'POST', 'feedback/help', [ 'widget_id' => 'abc123', 'message' => 'M' ], 'need_help', 5 ],
			'most helpful' => [ 'GET', 'feedback/most-helpful', [], 'most_helpful', 300 ],
			'search'       => [ 'GET', 'search', [ 'query' => 'title' ], 'docs_search', 300 ],
			'quick'        => [ 'GET', 'search/quick', [ 'query' => 'title' ], 'docs_search', 300 ],
			'modal'        => [ 'GET', 'search/modal', [], 'docs_search', 300 ],
		];
	}

	/**
	 * Eval 10: the last allowed call passes, the next one is told when to come back.
	 *
	 * @dataProvider data_limits
	 *
	 * @param string $method Method.
	 * @param string $path   Path below /wedocs/v1/.
	 * @param array  $params Parameters.
	 * @param string $bucket Bucket.
	 * @param int    $max    Calls its window allows.
	 */
	public function test_an_open_route_is_limited_per_address( $method, $path, $params, $bucket, $max ) {
		if ( 'feedback/help' === $path ) {
			$params['nonce'] = wp_create_nonce( 'wedocs_need_help_abc123' );
		}

		$this->use_up( $bucket, $max, 1 );
		$this->assertSame( 200, $this->call( $method, $path, $params )['status'] );

		$before = [ $this->stored(), count( $this->mails() ) ];
		$result = $this->call( $method, $path, $params );

		$this->assertSame( [ 429, 'wedocs_rate_limited' ], [ $result['status'], $result['code'] ] );
		$this->assertGreaterThan( 0, $result['data']['data']['retry_after'] );
		$this->assertLessThanOrEqual( HOUR_IN_SECONDS, $result['data']['data']['retry_after'] );
		$this->assertSame( $before, [ $this->stored(), count( $this->mails() ) ] );

		// A header the caller writes buys nothing, another address has a window of its own.
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.9';
		$this->assertSame( 429, $this->call( $method, $path, $params )['status'] );

		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
		$this->assertSame( 200, $this->call( $method, $path, $params )['status'] );
	}

	/**
	 * The limits are the numbers above, counted from an empty window.
	 */
	public function test_a_visitor_sends_five_mails_an_hour() {
		for ( $i = 1; $i <= 5; $i++ ) {
			$this->assertSame( 200, $this->mail()['status'], "call $i" );
		}

		$sixth = $this->mail();

		$this->assertSame( 429, $sixth['status'] );
		$this->assertEqualsWithDelta( HOUR_IN_SECONDS, $sixth['data']['data']['retry_after'], 5 );
		$this->assertCount( 5, $this->mails() );
	}

	/**
	 * A wrong form does not use up the allowance.
	 */
	public function test_a_refused_form_does_not_count_against_the_limit() {
		for ( $i = 1; $i <= 6; $i++ ) {
			$this->assertSame( 400, $this->mail( [ 'message' => '<br>' ] )['status'] );
			$this->assertSame( 400, $this->help( [ 'message' => '<br>' ] )['status'] );
			$this->assertSame( 400, $this->call( 'POST', 'feedback/%d/comment', [ 'feedback' => '<br>' ] )['status'] );
		}

		$this->assertSame( 200, $this->mail()['status'] );
		$this->assertSame( 200, $this->help()['status'] );
		$this->assertSame( 200, $this->call( 'POST', 'feedback/%d/comment', [ 'feedback' => 'x' ] )['status'] );
	}

	/**
	 * What a vote answers and stores, for a visitor and for a user.
	 */
	public function test_a_vote_is_counted_and_remembered() {
		$id = $this->docs['DOC'];

		$this->assertSame(
			[
				'vote'      => 'yes',
				'yes_votes' => 1,
				'no_votes'  => 0,
				'message'   => 'Thank you for your feedback!',
			],
			$this->vote()['data']
		);
		$this->assertSame( [ 'positive' => [ '1' ] ], $this->feedback_meta( $id ) );
		$this->assertSame( 'yes', wedocs_has_anonymous_voted( $id, '203.0.113.7' ) );

		$user = $this->act_as( 'subscriber' );
		$data = $this->vote( 'no' )['data'];

		$this->assertSame( [ 'no', 1, 1 ], [ $data['vote'], $data['yes_votes'], $data['no_votes'] ] );
		$this->assertSame(
			[
				'positive'                          => [ '1' ],
				'negative'                          => [ '1' ],
				"wedocs_helpful_vote_user_$user"    => [ 'no' ],
			],
			$this->feedback_meta( $id )
		);
		$this->assertSame( (string) $id, get_user_meta( $user, 'wedocs_response', true ) );
	}

	/**
	 * Each record of an earlier vote is enough to refuse the next.
	 *
	 * @return array[]
	 */
	public function data_earlier_votes() {
		return [
			'visitor: address'            => [
				'guest',
				static function ( $id ) {
					wedocs_record_anonymous_vote( $id, '203.0.113.7', 'yes' );
				},
			],
			'visitor: record before 2.3.2' => [
				'guest',
				static function ( $id ) {
					update_post_meta( $id, 'wedocs_helpful_vote_ip_' . md5( '203.0.113.7' ), 'yes' );
				},
			],
			'visitor: cookie'             => [
				'guest',
				static function ( $id ) {
					$_COOKIE['wedocs_response'] = "7,$id";
				},
			],
			'user: cookie'                => [
				'subscriber',
				static function ( $id ) {
					$_COOKIE['wedocs_response'] = "7,$id";
				},
			],
			'user: vote in a button'      => [
				'subscriber',
				static function ( $id, $user_id ) {
					update_post_meta( $id, "wedocs_helpful_vote_user_$user_id", 'no' );
				},
			],
			'user: vote through REST'     => [
				'subscriber',
				static function ( $id, $user_id ) {
					update_user_meta( $user_id, 'wedocs_response', "7,$id" );
				},
			],
		];
	}

	/**
	 * One vote per reader, wherever the first one came from.
	 *
	 * @dataProvider data_earlier_votes
	 *
	 * @param string   $role   Role.
	 * @param callable $record Stores the earlier vote.
	 */
	public function test_a_reader_who_voted_before_is_refused( $role, $record ) {
		$other = $this->make_doc( 'NEXT' );
		$user  = $this->act_as( $role );

		$record( $this->docs['DOC'], $user );

		$before = $this->stored();
		$result = $this->vote();

		$this->assertSame( [ 409, 'rest_doc_invalid_helpful_update' ], [ $result['status'], $result['code'] ] );
		$this->assertSame( $before, $this->stored() );

		// The record is about one doc.
		$this->assertSame( 200, $this->v1( 'POST', "feedback/$other/vote", [ 'vote' => 'yes' ] )['status'] );
	}

	/**
	 * A visitor cannot vote again without the cookie, or with another address in a header.
	 */
	public function test_a_visitor_votes_once_per_address() {
		$this->assertSame( 200, $this->vote()['status'] );
		$this->assertSame( 409, $this->vote()['status'] );

		foreach ( [ 'HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP' ] as $header ) {
			$_SERVER[ $header ] = '198.51.100.9';
			$this->assertSame( 409, $this->vote()['status'], $header );
		}

		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
		$this->assertSame( 200, $this->vote()['status'] );
		$this->assertSame( '2', get_post_meta( $this->docs['DOC'], 'positive', true ) );
	}

	/**
	 * Readers at the same moment: twice, two other votes land between the read
	 * and the write of this one. All five are counted.
	 */
	public function test_votes_at_the_same_moment_are_all_counted() {
		global $wpdb;

		$id = $this->docs['DOC'];
		update_post_meta( $id, 'positive', 7 );

		$others = 2;

		add_action(
			'update_post_meta',
			static function ( $meta_id, $object_id, $key ) use ( &$others, $id, $wpdb ) {
				if ( 'positive' === $key && $others ) {
					--$others;
					$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 2 WHERE post_id = %d AND meta_key = 'positive'", $id ) );
				}
			},
			10,
			3
		);

		$this->assertSame( 12, $this->vote()['data']['yes_votes'] );
		$this->assertSame( 0, $others );
		$this->assertSame( [ '12' ], get_post_meta( $id, 'positive' ) );
	}

	/**
	 * A database that takes no vote answers 500, and the reader may try again.
	 */
	public function test_a_vote_that_cannot_be_stored_is_an_error() {
		update_post_meta( $this->docs['DOC'], 'positive', 7 );
		add_filter( 'update_post_metadata', '__return_false' );

		$result = $this->vote();

		$this->assertSame( [ 500, 'wedocs_feedback_not_saved' ], [ $result['status'], $result['code'] ] );

		remove_filter( 'update_post_metadata', '__return_false' );
		$this->assertSame( 200, $this->vote()['status'] );
	}

	/**
	 * Eval 5: the hook of the vote, once, with the arguments of the old handler.
	 */
	public function test_the_vote_hook_fires_once_with_its_arguments() {
		$calls = $this->record( 'wedocs_helpful_feedback_voted' );

		$this->vote( 'no' );
		$this->vote( 'no' );

		$user = $this->act_as( 'subscriber' );
		$this->vote();

		$this->assertSame(
			[
				[ $this->docs['DOC'], 'no', 0, '203.0.113.7' ],
				[ $this->docs['DOC'], 'yes', $user, '203.0.113.7' ],
			],
			$calls->getArrayCopy()
		);
	}

	/**
	 * A comment is stored as the old form stored it, after the ones that are there.
	 */
	public function test_a_comment_is_added_to_the_others() {
		$id  = $this->docs['DOC'];
		$old = [
			[
				'feedback' => 'C:\\temp "old"',
				'date'     => '2026-01-01 00:00:00',
				'ip'       => '198.51.100.1',
			],
		];
		update_post_meta( $id, '_wedocs_helpful_feedback', wp_slash( $old ) );

		$result = $this->call( 'POST', 'feedback/%d/comment', [ 'feedback' => "<b>D:\\docs</b>\n\"new\"<script>x</script>" ] );
		$stored = get_post_meta( $id, '_wedocs_helpful_feedback', true );

		$this->assertSame( [ 'success' => true ], $result['data'] );
		$this->assertCount( 2, $stored );
		$this->assertSame( $old[0], $stored[0] );
		$this->assertSame( [ 'feedback', 'date', 'ip' ], array_keys( $stored[1] ) );
		$this->assertSame( [ "D:\\docs\n\"new\"", '203.0.113.7' ], [ $stored[1]['feedback'], $stored[1]['ip'] ] );
	}

	/**
	 * A mail about a doc: recipient, subject, text and headers.
	 */
	public function test_a_visitor_mails_the_address_of_the_settings() {
		update_option( 'wedocs_settings', [ 'general' => [ 'email_to' => 'docs@example.org' ] ] );
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.9';

		$this->assertSame( [ 'success' => true ], $this->mail( [ 'message' => "Line 1\nLine <b>2</b>" ] )['data'] );

		$mail = $this->mails()[0];
		$id   = $this->docs['DOC'];

		$this->assertSame( [ [ 'docs@example.org', '' ] ], $mail['to'] );
		$this->assertSame( [], $mail['cc'] );
		$this->assertSame( [], $mail['bcc'] );
		$this->assertSame( '[' . get_bloginfo( 'name' ) . '] New Doc Feedback: "A question"', $mail['subject'] );
		$this->assertStringContainsString( "From: Reader <wordpress@example.org>\n", $mail['header'] );
		$this->assertStringContainsString( "Reply-To: \"reader@example.org\" <reader@example.org>\n", $mail['header'] );
		$this->assertStringContainsString( 'Content-Type: text/plain; charset=UTF-8', $mail['header'] );
		$this->assertSame(
			"New feedback on your doc \"DOC title\"\nAuthor: Reader (IP: 203.0.113.7)\nEmail: reader@example.org\n"
			. "Feedback: \nLine 1\nLine 2\n\nDoc Permalink: " . get_permalink( $id ) . "\nEdit Doc: " . admin_url( "post.php?action=edit&post=$id" ) . "\n",
			$mail['body']
		);
	}

	/**
	 * Settings that name no address, among them those that were never saved.
	 *
	 * @return array[]
	 */
	public function data_settings_without_address() {
		return [
			'never saved'       => [ null ],
			'saved empty'       => [ [] ],
			'no text'           => [ '' ],
			'general untouched' => [ [ 'general' => [ 'print' => 'on' ] ] ],
			'address emptied'   => [ [ 'general' => [ 'email_to' => '' ] ] ],
		];
	}

	/**
	 * Eval 10: a never-saved option behaves like the defaults.
	 *
	 * @dataProvider data_settings_without_address
	 *
	 * @param mixed $settings The option, null for none.
	 */
	public function test_without_an_address_in_the_settings_the_administrator_gets_the_mail( $settings ) {
		if ( null === $settings ) {
			delete_option( 'wedocs_settings' );
		} else {
			update_option( 'wedocs_settings', $settings );
		}

		$this->assertSame( 200, $this->mail()['status'] );
		$this->assertSame( [ [ 'admin@example.org', '' ] ], $this->mails()[0]['to'] );
	}

	/**
	 * A user is known by the address of the account, whatever the request says.
	 */
	public function test_a_user_cannot_mail_in_the_name_of_another_address() {
		$user = get_userdata( $this->act_as( 'subscriber' ) );

		$this->mail( [ 'name' => null, 'email' => 'boss@example.org' ] );

		$mail = $this->mails()[0];

		$this->assertStringContainsString( "Author: {$user->display_name} (", $mail['body'] );
		$this->assertStringContainsString( "Email: {$user->user_email}\n", $mail['body'] );
		$this->assertStringContainsString( "<{$user->user_email}>", $mail['header'] );
		$this->assertStringNotContainsString( 'boss@example.org', $mail['header'] . $mail['body'] );
	}

	/**
	 * Values that try to become a header or a second recipient.
	 *
	 * @return array[]
	 */
	public function data_header_injection() {
		return [
			'line feed'       => [ "X\nBcc: evil@example.net" ],
			'carriage return' => [ "X\r\nBcc: evil@example.net" ],
			'encoded'         => [ 'X%0ABcc: evil@example.net' ],
			'entity'          => [ 'X&#10;Bcc: evil@example.net' ],
			'second address'  => [ 'evil@example.net, X' ],
			'other address'   => [ 'X <evil@example.net>' ],
			'open bracket'    => [ 'X <evil@example.net' ],
		];
	}

	/**
	 * No header and no recipient comes from a request, in both mails.
	 *
	 * @dataProvider data_header_injection
	 *
	 * @param string $value Name and subject.
	 */
	public function test_what_a_reader_writes_adds_no_header_and_no_recipient( $value ) {
		$this->assertSame( 200, $this->mail( [ 'name' => $value, 'subject' => $value ] )['status'] );
		$this->assertSame(
			200,
			$this->help(
				[
					'name'            => $value,
					'email'           => 'reader@example.org',
					'subject'         => $value,
					'page_title'      => $value,
					'recipient'       => 'evil@example.net',
					'recipient_email' => 'evil@example.net',
				]
			)['status']
		);

		$this->assertCount( 2, $this->mails() );

		foreach ( $this->mails() as $mail ) {
			$this->assertSame( [ [ 'admin@example.org', '' ] ], $mail['to'] );
			$this->assertSame( [ [], [] ], [ $mail['cc'], $mail['bcc'] ] );
			$this->assertStringNotContainsString( "\n", $mail['subject'] );
			$this->assertDoesNotMatchRegularExpression( '/^b?cc: /im', $mail['header'] );
			$this->assertDoesNotMatchRegularExpression( '/<evil@example.net>/', $mail['header'] );
			$this->assertSame( 1, preg_match_all( '/^Reply-To: (.*)$/m', $mail['header'], $reply ) );
			$this->assertSame( 1, preg_match_all( '/<[^>]*>/', $reply[1][0], $addresses ) );
			$this->assertSame( [ '<reader@example.org>' ], $addresses[0] );
		}
	}

	/**
	 * The host a caller names in the request does not become the sender.
	 */
	public function test_the_sender_is_an_address_of_the_site() {
		$host                   = $_SERVER['SERVER_NAME'];
		$_SERVER['SERVER_NAME'] = 'evil.example.net';

		$this->mail();
		$_SERVER['SERVER_NAME'] = $host;

		$this->assertStringContainsString( '<wordpress@example.org>', $this->mails()[0]['header'] );
		$this->assertStringNotContainsString( 'evil', $this->mails()[0]['header'] );
	}

	/**
	 * Eval 5: the filters of the mail, each once, with the arguments of the old mail.
	 */
	public function test_the_filters_of_the_mail_fire_once_with_the_arguments_of_the_old_one() {
		$id    = $this->docs['DOC'];
		$hooks = [ 'wedocs_translate_text', 'wedocs_email_feedback_to', 'wedocs_email_feedback_subject', 'wedocs_email_feedback_body', 'wedocs_email_feedback_headers' ];
		$_POST = [ 'extra' => 'field' ];
		$calls = array_combine( $hooks, array_map( [ $this, 'record' ], $hooks ) );

		wedocs_doc_feedback_email( $id, 'Reader', 'reader@example.org', 'A question', 'Hello' );
		$this->mail();

		foreach ( $calls as $hook => $recorded ) {
			$this->assertCount( 2, $recorded, $hook );
			$this->assertEquals( $recorded[0], $recorded[1], $hook );
		}

		$this->assertSame( [ $id, [ 'extra' => 'field' ] ], [ $calls['wedocs_email_feedback_subject'][1][1], $calls['wedocs_email_feedback_subject'][1][3] ] );
		$this->assertSame( $this->mails()[0], $this->mails()[1] );
	}

	/**
	 * What a filter returns is what is sent.
	 */
	public function test_a_filter_changes_the_mail() {
		add_filter( 'wedocs_email_feedback_to', static function () {
			return [ 'one@example.org', 'two@example.org' ];
		} );
		add_filter( 'wedocs_email_feedback_subject', static function () {
			return 'Q&amp;A';
		} );
		add_filter( 'wedocs_email_feedback_headers', static function ( $headers ) {
			return $headers . "Cc: three@example.org\n";
		} );

		$this->mail();
		$mail = $this->mails()[0];

		$this->assertSame( [ [ 'one@example.org', '' ], [ 'two@example.org', '' ] ], $mail['to'] );
		$this->assertSame( [ [ 'three@example.org', '' ] ], $mail['cc'] );
		$this->assertSame( 'Q&A', $mail['subject'] );
	}

	/**
	 * A site that cannot send mail says so, without the reason.
	 */
	public function test_a_mail_that_is_not_sent_is_an_error() {
		add_filter( 'pre_wp_mail', '__return_false' );

		foreach ( [ $this->mail(), $this->help() ] as $result ) {
			$this->assertSame( [ 500, 'wedocs_mail_failed' ], [ $result['status'], $result['code'] ] );
		}
	}

	/**
	 * The help form: text, reply address and recipient.
	 */
	public function test_the_help_form_mails_the_administrator() {
		$calls  = $this->record( 'wedocs_need_help_recipient' );
		$result = $this->help(
			[
				'post_id'    => $this->docs['DOC'],
				'name'       => 'Doe, Jane',
				'email'      => 'jane@example.org',
				'page_title' => 'A page',
				'page_url'   => 'https://example.org/a-page/',
			]
		);
		$mail   = $this->mails()[0];

		$this->assertSame( [ 'success' => true ], $result['data'] );
		$this->assertSame( [ [ '', 'abc123', $this->docs['DOC'] ] ], $calls->getArrayCopy() );
		$this->assertSame( [ [ 'admin@example.org', '' ] ], $mail['to'] );
		$this->assertSame( '[weDocs] Support request from A page', $mail['subject'] );
		$this->assertStringContainsString( "Reply-To: Doe Jane <jane@example.org>\n", $mail['header'] );
		$this->assertSame( "Name: Doe, Jane\nEmail: jane@example.org\nPage: A page (https://example.org/a-page/)\n\nMessage:\nHello", rtrim( $mail['body'] ) );

		$this->help();
		$this->assertStringContainsString( "Name: Not provided\nEmail: Not provided\n", $this->mails()[1]['body'] );
		$this->assertStringNotContainsString( 'Reply-To', $this->mails()[1]['header'] );
	}

	/**
	 * The filter of the recipient decides, unless it names no address.
	 */
	public function test_the_recipient_of_the_help_form_can_be_filtered() {
		$recipient = 'help@example.org';
		add_filter( 'wedocs_need_help_recipient', static function () use ( &$recipient ) {
			return $recipient;
		} );

		$this->help();
		$recipient = 'nobody';
		$this->help();

		$this->assertSame( [ 'help@example.org', 'admin@example.org' ], [ $this->mails()[0]['to'][0][0], $this->mails()[1]['to'][0][0] ] );
	}

	/**
	 * Without the nonce of the widget nothing is sent.
	 */
	public function test_the_help_form_needs_the_nonce_of_its_widget() {
		foreach ( [ 'wrong', '', wp_create_nonce( 'wedocs_need_help_other' ), wp_create_nonce( 'wp_rest' ) ] as $nonce ) {
			$result = $this->help( [ 'nonce' => $nonce ] );

			$this->assertSame( [ 403, 'wedocs_invalid_nonce' ], [ $result['status'], $result['code'] ] );
		}

		$this->assertSame( [], $this->mails() );
	}

	/**
	 * The ten docs with the best balance, best first, without vendor docs.
	 */
	public function test_the_most_helpful_docs_come_first() {
		$this->assertSame( [], $this->call( 'GET', 'feedback/most-helpful' )['data'] );

		$expected = [];

		for ( $i = 1; $i <= 12; $i++ ) {
			$id = $this->make_doc( "VOTED_$i" );
			update_post_meta( $id, 'positive', 20 - $i );
			update_post_meta( $id, 'negative', 1 );
			$expected[] = $id;
		}

		update_post_meta( $this->make_vendor_doc(), 'positive', 100 );
		update_post_meta( $this->make_doc( 'DRAFT', 'draft' ), 'positive', 100 );

		$this->assertSame( array_slice( $expected, 0, 10 ), $this->call( 'GET', 'feedback/most-helpful' )['data'] );
	}

	/**
	 * One result, field by field, and the headers of the pages.
	 */
	public function test_a_search_result_has_these_fields_and_no_others() {
		$id       = $this->make_doc( 'ROW', 'publish', $this->docs['DOC'], [ 'post_title' => 'Rows <b>x</b>', 'menu_order' => 4 ] );
		$response = $this->rest( 'GET', '/wedocs/v1/search', [ 'query' => 'rows' ] );
		$row      = [
			'id'        => $id,
			'title'     => [ 'rendered' => 'Rows <b>x</b>' ],
			'permalink' => get_permalink( $id ),
			'parent'    => $this->docs['DOC'],
			'order'     => 4,
		];

		$this->assertSame( [ $row ], $response->get_data() );
		$this->assertSame( [ '1', '1' ], [ $response->get_headers()['X-WP-Total'], $response->get_headers()['X-WP-TotalPages'] ] );
		$this->assertSame( [ $row ], $this->call( 'GET', 'search/quick', [ 'query' => 'rows' ] )['data'] );
	}

	/**
	 * Words are looked for as they were typed, and in the content too.
	 */
	public function test_a_search_finds_words_with_quotes_and_backslashes() {
		$id = $this->make_doc( 'WIN', 'publish', 0, [ 'post_title' => 'Paths', 'post_content' => wp_slash( 'Open C:\\temp, it\'s there' ) ] );

		foreach ( [ 'C:\\temp', "it's" ] as $query ) {
			$this->assertSame( [ $id ], $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/search', [ 'query' => $query ] ) ), $query );
			$this->assertSame( [ $id ], $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/search/quick', [ 'query' => $query ] ) ), $query );
		}
	}

	/**
	 * One letter of a script that writes words with one letter is enough.
	 */
	public function test_quick_search_accepts_one_chinese_letter() {
		$id = $this->make_doc( 'TAX', 'publish', 0, [ 'post_title' => '税' ] );

		$this->assertSame( [ $id ], $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/search/quick', [ 'query' => '税' ] ) ) );
	}

	/**
	 * Pages of a search, and the number of quick results.
	 */
	public function test_a_search_is_paged() {
		for ( $i = 1; $i <= 11; $i++ ) {
			$this->make_doc( "MORE_$i" );
		}

		$pages = [];

		foreach ( [ 1, 2, 3 ] as $page ) {
			$response = $this->rest( 'GET', '/wedocs/v1/search', [ 'query' => 'title', 'per_page' => 5, 'page' => $page ] );
			$pages    = array_merge( $pages, $this->rest_ids( $response ) );

			$this->assertSame( [ '12', '3' ], [ $response->get_headers()['X-WP-Total'], $response->get_headers()['X-WP-TotalPages'] ] );
		}

		$this->assertCount( 12, array_unique( $pages ) );

		$after = $this->call( 'GET', 'search', [ 'query' => 'title', 'per_page' => 5, 'page' => 4 ] );
		$this->assertSame( [ 400, 'rest_docs_invalid_page_number' ], [ $after['status'], $after['code'] ] );

		$this->assertCount( 10, $this->call( 'GET', 'search/quick', [ 'query' => 'title' ] )['data'] );
		$this->assertCount( 3, $this->call( 'GET', 'search/quick', [ 'query' => 'title', 'per_page' => 3 ] )['data'] );
	}

	/**
	 * Nothing found is an empty list, on the first page.
	 */
	public function test_a_search_without_a_match_is_empty() {
		$response = $this->rest( 'GET', '/wedocs/v1/search', [ 'query' => 'nothing has this' ] );

		$this->assertSame( [ 200, [], '0' ], [ $response->get_status(), $response->get_data(), $response->get_headers()['X-WP-Total'] ] );
		$this->assertSame( [], $this->call( 'GET', 'search/quick', [ 'query' => 'nothing has this' ] )['data'] );
	}

	/**
	 * Inside a doc without anything below it, only that doc is searched. The
	 * old route searched all docs then.
	 */
	public function test_a_search_inside_a_doc_without_content_stays_inside() {
		$this->make_doc( 'ELSEWHERE' );

		$this->assertSame( [ $this->docs['DOC'] ], $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/search', [ 'query' => 'title', 'in' => $this->docs['DOC'] ] ) ) );
	}

	/**
	 * Two docs that are each other's parent do not hang a search.
	 */
	public function test_a_loop_in_the_tree_ends() {
		global $wpdb;

		$child = $this->make_doc( 'LOOP', 'publish', $this->docs['DOC'] );
		$wpdb->update( $wpdb->posts, [ 'post_parent' => $child ], [ 'ID' => $this->docs['DOC'] ] );
		clean_post_cache( $this->docs['DOC'] );

		$this->assertSame( $this->ids_of( 'DOC', 'LOOP' ), $this->rest_ids( $this->rest( 'GET', '/wedocs/v1/search', [ 'query' => 'title', 'in' => $child ] ) ) );
		$this->assertCount( 2, $this->call( 'GET', 'search/modal' )['data']['all_docs'] );
	}
}
