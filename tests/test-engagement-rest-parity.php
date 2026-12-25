<?php
/**
 * The feedback, search and analytics routes of wedocs/v1 against the REST
 * routes they replace. The ajax actions are in test-engagement-ajax-parity.php.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-engagement-testcase.php';

/**
 * The same request to both, as every role, gives the same status and the same
 * data. Where the two differ on purpose, the test says so.
 */
class WeDocs_Engagement_Rest_Parity_Test extends WeDocs_Engagement_TestCase {

	/**
	 * Roles.
	 *
	 * @return array[]
	 */
	public function data_roles() {
		return [
			'guest'         => [ 'guest' ],
			'subscriber'    => [ 'subscriber' ],
			'author'        => [ 'author' ],
			'editor'        => [ 'editor' ],
			'administrator' => [ 'administrator' ],
		];
	}

	/**
	 * Status and error code of an answer.
	 *
	 * @param WP_REST_Response $response Response.
	 *
	 * @return array
	 */
	private function outcome( $response ) {
		$result = $this->rest_result( $response );

		return [ $result['status'], $result['code'] ];
	}

	/**
	 * POST wp/v2/docs/{id}/helpfullness and POST wedocs/v1/feedback/{id}/vote.
	 *
	 * Differences on purpose: a page is a 404 and not a 403, as in every route
	 * of wedocs/v1; a user who cannot read a private doc cannot vote on it.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_vote( $role ) {
		$this->make_docs_in_every_state();
		$user  = $this->act_as( $role );
		$votes = [ 'yes' => 'positive', 'no' => 'negative' ];

		foreach ( $this->states as $state ) {
			$id = $this->docs[ $state ];

			foreach ( $votes as $vote => $type ) {
				$old = $this->outcome( $this->rest( 'POST', "/wp/v2/docs/$id/helpfullness", [ 'type' => $type ] ) );
				$old_count = get_post_meta( $id, $type, true );

				// The same reader, as if the first vote was never sent.
				delete_post_meta( $id, $type );
				$user && delete_user_meta( $user, 'wedocs_response' );

				$new = $this->outcome( $this->rest( 'POST', "/wedocs/v1/feedback/$id/vote", [ 'vote' => $vote ] ) );

				if ( 'OTHER' === $state ) {
					$this->assertSame( [ [ 403, 'rest_doc_invalid_status' ], [ 404, 'rest_doc_invalid_id' ] ], [ $old, $new ] );
				} elseif ( 'PRIVATE' === $state && in_array( $role, [ 'subscriber', 'author' ], true ) ) {
					$this->assertSame( [ [ 200, '' ], [ 403, 'rest_doc_invalid_status' ] ], [ $old, $new ] );
				} else {
					$this->assertSame( $old, $new, "$state $vote" );
					$this->assertSame( $old_count, get_post_meta( $id, $type, true ), "$state $vote" );
				}

				// And as if the second one was not sent either.
				delete_post_meta( $id, $type );
				delete_post_meta( $id, "wedocs_helpful_vote_user_$user" );
				delete_transient( wedocs_get_vote_ip_key( $id, '203.0.113.7' ) );
				$user && delete_user_meta( $user, 'wedocs_response' );
			}
		}
	}

	/**
	 * A user who voted through one route is known to the other.
	 */
	public function test_a_vote_of_a_user_counts_for_both_routes() {
		$one = $this->make_doc( 'ONE' );
		$two = $this->make_doc( 'TWO' );
		$this->act_as( 'subscriber' );

		$old = static function ( $id ) {
			return [ 'POST', "/wp/v2/docs/$id/helpfullness", [ 'type' => 'positive' ] ];
		};
		$new = static function ( $id ) {
			return [ 'POST', "/wedocs/v1/feedback/$id/vote", [ 'vote' => 'yes' ] ];
		};

		$this->assertSame( 200, $this->rest( ...$old( $one ) )->get_status() );
		$this->assertSame( 409, $this->rest( ...$new( $one ) )->get_status() );
		$this->assertSame( 200, $this->rest( ...$new( $two ) )->get_status() );
		$this->assertSame( 409, $this->rest( ...$old( $two ) )->get_status() );
		$this->assertSame( [ '1', '1' ], [ get_post_meta( $one, 'positive', true ), get_post_meta( $two, 'positive', true ) ] );
	}

	/**
	 * POST wp/v2/docs/{id}/feedback and POST wedocs/v1/feedback/{id}/mail.
	 *
	 * Differences on purpose: the new route takes feedback only on a doc the
	 * caller can read, as votes are; the old one took it on every doc.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_mail( $role ) {
		$this->make_docs_in_every_state();
		$this->act_as( $role );

		$form = [ 'subject' => 'It\'s <i>"A"</i> \\ B', 'message' => "One\n<b>two</b> \\ three" ];

		if ( 'guest' === $role ) {
			$form += [ 'name' => 'Reader', 'email' => 'reader@example.org' ];
		}

		foreach ( $this->states as $state ) {
			$id = $this->docs[ $state ];
			delete_transient( 'wedocs_rl_doc_feedback_' . md5( '203.0.113.7' ) );
			reset_phpmailer_instance();

			$old = $this->rest( 'POST', "/wp/v2/docs/$id/feedback", $form );
			$new = $this->rest( 'POST', "/wedocs/v1/feedback/$id/mail", $form );

			if ( 'OTHER' !== $state && in_array( $new->get_status(), [ 401, 403 ], true ) ) {
				$this->assertSame( 200, $old->get_status(), $state );
				$this->assertCount( 1, $this->mails(), $state );
				continue;
			}

			$this->assertSame( $this->outcome( $old ), $this->outcome( $new ), $state );

			if ( 200 === $new->get_status() ) {
				$this->assertSame( $old->get_data(), $new->get_data() );
				$this->assertCount( 2, $this->mails(), $state );
				$this->assertSame( ...$this->mails() );
			}
		}
	}

	/**
	 * The two routes draw on one allowance.
	 */
	public function test_mail_shares_its_limit_with_the_old_route() {
		$id   = $this->make_doc( 'DOC' );
		$form = [ 'name' => 'Reader', 'email' => 'reader@example.org', 'subject' => 'S', 'message' => 'M' ];

		foreach ( [ 200, 200, 429 ] as $expected ) {
			$this->assertSame( $expected, $this->rest( 'POST', "/wp/v2/docs/$id/feedback", $form )->get_status() );
			$this->assertSame( $expected, $this->rest( 'POST', "/wedocs/v1/feedback/$id/mail", $form )->get_status() );

			// Four are sent, the fifth by the old route.
			if ( 4 === count( $this->mails() ) ) {
				$this->assertSame( 200, $this->rest( 'POST', "/wp/v2/docs/$id/feedback", $form )->get_status() );
			}
		}

		$this->assertCount( 5, $this->mails() );
	}

	/**
	 * GET wp/v2/docs/helpfulness and GET wedocs/v1/feedback/most-helpful.
	 *
	 * Difference on purpose: the new route leaves out what is below a doc the
	 * caller cannot read.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_most_helpful( $role ) {
		$this->make_docs_in_every_state();

		for ( $i = 1; $i <= 12; $i++ ) {
			$this->make_doc( "VOTED_$i" );
		}

		foreach ( array_values( $this->docs ) as $index => $id ) {
			update_post_meta( $id, 'positive', $index % 7 * 3 );
			update_post_meta( $id, 'negative', $index % 4 );
		}

		update_post_meta( $this->docs['CHILD'], 'positive', 50 );
		$this->act_as( $role );

		foreach ( [ 'publish', 'private' ] as $status ) {
			wp_update_post( [ 'ID' => $this->docs['HIDING'], 'post_status' => $status ] );

			$old = $this->rest( 'GET', '/wp/v2/docs/helpfulness' )->get_data();
			$new = $this->rest( 'GET', '/wedocs/v1/feedback/most-helpful' )->get_data();

			$this->assertCount( 10, $new );

			if ( 'private' === $status && ! in_array( $role, [ 'editor', 'administrator' ], true ) ) {
				$this->assertContains( $this->docs['CHILD'], $old );
				$this->assertNotContains( $this->docs['CHILD'], $new );
				$this->assertSame( array_values( array_diff( $old, [ $this->docs['CHILD'] ] ) ), array_slice( $new, 0, 9 ) );
			} else {
				$this->assertSame( $old, $new );
			}
		}
	}

	/**
	 * GET wp/v2/docs/search and GET wedocs/v1/search.
	 *
	 * Differences on purpose: no content, dates, slug or links in a result, and
	 * no raw title. Inside a doc without content see
	 * WeDocs_Engagement_Rest_Routes_Test.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_search( $role ) {
		$this->make_docs_in_every_state();
		$this->make_branch( 'ONE' );
		$this->act_as( $role );

		foreach (
			[
				[ 'query' => 'title' ],
				[ 'query' => '' ],
				[ 'query' => 'ONE_A title' ],
				[ 'query' => 'PUBLISHED_BODY' ],
				[ 'query' => 'nothing has this' ],
				[ 'query' => 'title', 'per_page' => 2 ],
				[ 'query' => 'title', 'per_page' => 2, 'page' => 2 ],
				[ 'query' => 'title', 'per_page' => 2, 'page' => 50 ],
				[ 'query' => 'title', 'in' => $this->docs['ONE'] ],
				[ 'query' => '', 'in' => $this->docs['HIDING'] ],
			] as $params
		) {
			$old = $this->rest( 'GET', '/wp/v2/docs/search', $params );
			$new = $this->rest( 'GET', '/wedocs/v1/search', $params );

			$this->assertSame( $this->outcome( $old ), $this->outcome( $new ), wp_json_encode( $params ) );

			if ( 200 !== $new->get_status() ) {
				continue;
			}

			$expected = array_map(
				static function ( $row ) {
					return [
						'id'        => $row['id'],
						'title'     => $row['title'],
						'permalink' => $row['permalink'],
						'parent'    => $row['parent'],
						'order'     => $row['order'],
					];
				},
				$old->get_data()
			);

			$this->assertSame( $expected, $new->get_data(), wp_json_encode( $params ) );

			foreach ( [ 'X-WP-Total', 'X-WP-TotalPages' ] as $header ) {
				$this->assertEquals( $old->get_headers()[ $header ], $new->get_headers()[ $header ] );
			}
		}
	}

	/**
	 * The numbers of the new route without the one value the old one does not have:
	 * the time of the last change, for a client that writes it in its own language.
	 *
	 * @param array $data Numbers.
	 *
	 * @return array
	 */
	private function as_old_stats( $data ) {
		foreach ( $data['recent'] as $index => $row ) {
			$this->assertMatchesRegularExpression( '/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d$/', $row['changed'] );
			unset( $data['recent'][ $index ]['changed'] );
		}

		return $data;
	}

	/**
	 * GET wp/v2/docs/dashboard-stats and GET wedocs/v1/analytics.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_analytics( $role ) {
		$this->make_docs_in_every_state();
		$this->make_branch( 'ONE' );
		$this->make_doc( 'UNTITLED', 'draft', 0, [ 'post_title' => '' ] );

		// Two calls: before anybody voted or read, and after.
		for ( $call = 0; $call < 2; $call++ ) {
			$this->act_as( $role );

			$old = $this->rest( 'GET', '/wp/v2/docs/dashboard-stats' );
			$new = $this->rest( 'GET', '/wedocs/v1/analytics' );

			// The code differs: rest_forbidden is what WordPress makes of a plain false.
			$this->assertSame( $old->get_status(), $new->get_status() );

			if ( 200 === $new->get_status() ) {
				$this->assertEquals( $old->get_data(), $this->as_old_stats( $new->get_data() ) );
			}

			foreach ( array_values( $this->docs ) as $index => $id ) {
				update_post_meta( $id, 'positive', 40 - $index );
				update_post_meta( $id, 'negative', $index );
				update_post_meta( $id, 'wedocs_views', 100 + $index );
				$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, [ 'post_modified' => "2026-01-01 00:00:$index" ], [ 'ID' => $id ] );
				clean_post_cache( $id );
			}
		}
	}

	/**
	 * Eval 5: the filter that weDocs Pro adds its numbers with.
	 */
	public function test_the_dashboard_filter_fires_once_with_the_same_data() {
		$this->make_docs_in_every_state();
		$this->act_as( 'editor' );

		add_filter(
			'wedocs_dashboard_stats',
			static function ( $data ) {
				return $data + [ 'top_tags' => [ 'added' ] ];
			},
			9
		);

		$calls = $this->record( 'wedocs_dashboard_stats' );

		$this->rest( 'GET', '/wp/v2/docs/dashboard-stats' );
		$new = $this->rest( 'GET', '/wedocs/v1/analytics' )->get_data();

		$this->assertCount( 2, $calls );
		$this->assertEquals( $calls[0], [ $this->as_old_stats( $calls[1][0] ) ] );
		$this->assertSame( [ 'added' ], $new['top_tags'] );
	}
}
