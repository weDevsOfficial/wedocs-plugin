<?php
/**
 * The routes of wedocs/v1 against the ajax actions they replace.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\REST\Manager;

/**
 * Both run inside an admin-ajax request here, so the comparison is between the
 * two codes and also shows what an action gives once it calls the services.
 *
 * The actions answer a refusal with 200 and `success: false`; the routes with
 * the status that fits.
 */
class WeDocs_Engagement_Ajax_Parity_Test extends WeDocs_Ajax_TestCase {

	/**
	 * A doc in every state.
	 */
	public function set_up() {
		parent::set_up();

		$GLOBALS['wp_rest_server'] = null;

		// The harness starts only what an admin-ajax request starts, which has no routes.
		wedocs_get_container()->get( Manager::class )->register_hooks();

		$this->make_visibility_tree();
		$this->make_password_doc( [ 'post_title' => 'Locked doc' ] );
		$this->make_vendor_doc();
		$this->make_doc( 'PENDING', 'pending' );
		$this->make_doc( 'NESTED', 'publish', $this->docs['PUB_S'], [ 'menu_order' => 3 ] );
	}

	/**
	 * Drop the REST server of the test.
	 */
	public function tear_down() {
		$GLOBALS['wp_rest_server'] = null;

		parent::tear_down();
	}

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
	 * Data of a route as JSON gives it to a client.
	 *
	 * @param string $method Method.
	 * @param string $path   Path below /wedocs/v1/.
	 * @param array  $params Parameters.
	 *
	 * @return mixed
	 */
	private function route( $method, $path, $params = [] ) {
		$response = $this->rest( $method, '/wedocs/v1/' . $path, $params );

		$this->assertSame( 200, $response->get_status(), $path );

		return json_decode( wp_json_encode( $response->get_data() ), true );
	}

	/**
	 * The action wedocs_get_docs and GET search/modal.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_search_modal( $role ) {
		$this->act_as( $role );

		$old = $this->ajax( 'wedocs_get_docs', [ '_ajax_nonce' => $this->nonce() ] )['json']['data'];

		$this->assertSame( $old, $this->route( 'GET', 'search/modal' ) );
	}

	/**
	 * The action wedocs_get_vendor_docs and GET search/vendor-modal.
	 */
	public function test_vendor_search_modal() {
		$user = self::factory()->user->create_and_get( [ 'role' => 'subscriber' ] );
		$user->add_cap( 'dokandar' );

		foreach ( [ $user->ID, $this->user_id( 'administrator' ) ] as $user_id ) {
			wp_set_current_user( $user_id );

			$old = $this->ajax( 'wedocs_get_vendor_docs', [ '_ajax_nonce' => $this->nonce() ] )['json']['data'];

			$this->assertSame( [ $this->docs['V'] ], array_column( $old['all_docs'], 'ID' ) );
			$this->assertSame( $old, $this->route( 'GET', 'search/vendor-modal' ) );
		}
	}

	/**
	 * The action wedocs_quick_search and GET search/quick.
	 *
	 * Both show vendor docs to a visitor here, because this is an admin-ajax
	 * request: gap 1 of docs/audit/2026-12-25-gaps-found-by-regression-tests.md.
	 * Over REST they are left out, see WeDocs_Engagement_Rest_Roles_Test.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_quick_search( $role ) {
		$this->act_as( $role );

		foreach ( [ 'doc', 'section', 'Secret', 'Vendor', 'Locked', 'nothing has this' ] as $query ) {
			$old = $this->ajax( 'wedocs_quick_search', [ '_ajax_nonce' => $this->nonce(), 'query' => $query ] )['json'];

			$this->assertTrue( $old['success'] );
			$this->assertSame( $old['data'], $this->route( 'GET', 'search/quick', [ 'query' => $query ] ), $query );
		}
	}

	/**
	 * The block's vote action and POST feedback/{id}/vote: the same data, the
	 * same records, and each knows the voters of the other.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_vote( $role ) {
		$user  = $this->act_as( $role );
		$twins = [ $this->docs['PUB'], $this->docs['PUB_S'] ];
		$new   = $this->route( 'POST', "feedback/{$twins[1]}/vote", [ 'vote' => 'no' ] );
		$old   = $this->block_vote( $twins[0], 'no' );

		$this->assertSame( $old['data'], $new );
		$this->assertSame( get_post_meta( $twins[0] ), get_post_meta( $twins[1] ) );

		foreach ( $twins as $id ) {
			$this->assertTrue( $this->block_vote( $id )['data']['already_voted'] );
			$this->assertSame( 409, $this->rest( 'POST', "/wedocs/v1/feedback/$id/vote", [ 'vote' => 'yes' ] )->get_status() );
			$this->assertSame( [ '1' ], get_post_meta( $id, 'negative' ) );
			$this->assertSame( [], get_post_meta( $id, 'positive' ) );
			$this->assertSame( $user ? false : 'no', wedocs_has_anonymous_voted( $id, '203.0.113.7' ) );
		}
	}

	/**
	 * Vote with the action of the Helpful Feedback block.
	 *
	 * @param int    $id   Post ID.
	 * @param string $vote yes or no.
	 *
	 * @return array JSON of the answer.
	 */
	private function block_vote( $id, $vote = 'yes' ) {
		return $this->ajax(
			'wedocs_helpful_feedback_vote',
			[
				'nonce'   => $this->nonce( 'wedocs_helpful_feedback_nonce' ),
				'post_id' => $id,
				'vote'    => $vote,
			]
		)['json'];
	}

	/**
	 * The vote actions of the Elementor widget and of the classic buttons know
	 * a voter of the new route: the first by its records, the second by the cookie.
	 */
	public function test_the_other_vote_actions_know_a_vote_of_the_route() {
		$id = $this->docs['PUB'];
		$this->route( 'POST', "feedback/$id/vote", [ 'vote' => 'yes' ] );

		$widget  = $this->ajax( 'wedocs_helpful_vote', [ 'nonce' => $this->nonce( 'wedocs_helpful_vote' ), 'post_id' => $id, 'vote' => 'yes' ] );
		$classic = $this->ajax( 'wedocs_ajax_feedback', [ '_ajax_nonce' => $this->nonce(), 'post_id' => $id, 'type' => 'positive' ], [ 'wedocs_response' => (string) $id ] );

		$this->assertTrue( $widget['json']['data']['already_voted'] );
		$this->assertFalse( $classic['json']['success'] );
		$this->assertSame( [ '1' ], get_post_meta( $id, 'positive' ) );
	}

	/**
	 * The action wedocs_helpful_feedback and POST feedback/{id}/comment write
	 * the same row, into the same list, and share one allowance.
	 */
	public function test_comment() {
		$id = $this->docs['PUB'];

		for ( $i = 0; $i < 3; $i++ ) {
			$this->ajax( 'wedocs_helpful_feedback', [ 'nonce' => $this->nonce( 'wedocs_helpful_vote' ), 'post_id' => $id, 'feedback' => "Some <b>text</b>\nhere" ] );
			$status = $this->rest( 'POST', "/wedocs/v1/feedback/$id/comment", [ 'feedback' => "Some <b>text</b>\nhere" ] )->get_status();
		}

		$rows = get_post_meta( $id, '_wedocs_helpful_feedback', true );

		$this->assertSame( 429, $status );
		$this->assertCount( 5, $rows );
		$this->assertSame( [ "Some text\nhere" ], array_values( array_unique( array_column( $rows, 'feedback' ) ) ) );
		$this->assertSame( [ '203.0.113.7' ], array_values( array_unique( array_column( $rows, 'ip' ) ) ) );
		$this->assertSame( array_keys( $rows[0] ), array_keys( $rows[1] ) );
	}

	/**
	 * The action wedocs_contact_feedback and POST feedback/{id}/mail send the
	 * same mail.
	 */
	public function test_contact() {
		$id   = $this->docs['PUB'];
		$form = [ 'name' => 'Reader', 'email' => 'reader@example.org', 'subject' => 'A question', 'message' => 'Hello' ];

		$this->assertTrue( $this->ajax( 'wedocs_contact_feedback', $form + [ '_ajax_nonce' => $this->nonce(), 'doc_id' => $id ] )['json']['success'] );
		$this->route( 'POST', "feedback/$id/mail", $form );

		$this->assertSameMails();
	}

	/**
	 * Invariant 29: the action and the route share one allowance of five mails.
	 */
	public function test_the_contact_form_and_the_route_share_one_allowance() {
		$id   = $this->docs['PUB'];
		$form = [ 'name' => 'Reader', 'email' => 'reader@example.org', 'subject' => 'A question', 'message' => 'Hello' ];
		$ajax = function () use ( $id, $form ) {
			return $this->ajax( 'wedocs_contact_feedback', $form + [ '_ajax_nonce' => $this->nonce(), 'doc_id' => $id ] )['json']['success'];
		};

		$this->assertTrue( $ajax() );
		$this->assertTrue( $ajax() );

		foreach ( [ 200, 200, 200, 429 ] as $status ) {
			$this->assertSame( $status, $this->rest( 'POST', "/wedocs/v1/feedback/$id/mail", $form )->get_status() );
		}

		$this->assertFalse( $ajax() );
		$this->assertCount( 5, $this->sent_mails() );
	}

	/**
	 * The action wedocs_need_help_submit and POST feedback/help send the same mail.
	 */
	public function test_help() {
		$form = [
			'widget_id'  => 'abc123',
			'nonce'      => $this->nonce( 'wedocs_need_help_abc123' ),
			'post_id'    => $this->docs['PUB'],
			'name'       => 'Reader',
			'email'      => 'reader@example.org',
			'subject'    => 'It is "broken"',
			'message'    => "One\ntwo",
			'page_url'   => 'https://example.org/page/?a=1&b=2',
			'page_title' => 'A page',
		];

		$this->assertTrue( $this->ajax( 'wedocs_need_help_submit', wp_slash( $form ) )['json']['success'] );
		$this->route( 'POST', 'feedback/help', $form );

		$this->assertSameMails();
	}

	/**
	 * Assert that two mails were sent and that they are the same.
	 */
	private function assertSameMails() {
		$mails = array_map(
			static function ( $mail ) {
				return [ $mail['to'], $mail['subject'], $mail['body'], preg_replace( '/^(Date|Message-ID): .*$/m', '', $mail['header'] ) ];
			},
			$this->sent_mails()
		);

		$this->assertCount( 2, $mails );
		$this->assertSame( $mails[0], $mails[1] );
	}
}
