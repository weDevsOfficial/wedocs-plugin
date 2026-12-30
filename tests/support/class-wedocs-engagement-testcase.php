<?php
/**
 * Base test case for votes, feedback mail, search and analytics of wedocs/v1.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/class-wedocs-docs-api-testcase.php';

/**
 * Helpers to look at votes, mails and rate limits.
 */
abstract class WeDocs_Engagement_TestCase extends WeDocs_Docs_Api_TestCase {

	/**
	 * What no answer of these routes may hold: bodies, the post password, the
	 * login name and address of the author, the address of the administrator.
	 *
	 * @var string[]
	 */
	protected $secrets = [ '_BODY', 'pw123', 'secretlogin', 'owner@secret.test', 'admin@example.org' ];

	/**
	 * Start with no mail sent.
	 */
	public function set_up() {
		parent::set_up();

		reset_phpmailer_instance();
	}

	/**
	 * Start without the headers a test sent.
	 */
	public function tear_down() {
		unset( $_SERVER['HTTP_USER_AGENT'], $_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_CLIENT_IP'] );
		$_POST = [];

		parent::tear_down();
	}

	/**
	 * Send a request and return the answer as the client gets it.
	 *
	 * A path such as `service:modal` asks the service instead, for what has no
	 * route: only the ajax actions offer it. See test-security-ajax.php for those.
	 *
	 * @param string $method Method.
	 * @param string $path   Path below /wedocs/v1/.
	 * @param array  $params Parameters.
	 *
	 * @return array{status:int, code:string, data:mixed, text:string}
	 */
	protected function v1( $method, $path, $params = [] ) {
		$result = 0 === strpos( $path, 'service:' )
			? $this->ask_service( substr( $path, 8 ), $params )
			: $this->rest_result( $this->rest( $method, '/wedocs/v1/' . $path, $params ) );

		foreach ( $this->secrets as $secret ) {
			$this->assertStringNotContainsString( $secret, $result['text'], "$method $path" );
		}

		return $result;
	}

	/**
	 * Ask a service, and give its answer the shape rest_result() gives one.
	 *
	 * @param string $name   What to ask for. The ID of a doc can follow, after a slash.
	 * @param array  $params Values of the form.
	 *
	 * @return array{status:int, code:string, data:mixed, text:string}
	 */
	private function ask_service( $name, $params ) {
		$this->start_new_request();

		list( $name, $id ) = explode( '/', $name ) + [ 1 => 0 ];

		$search = wedocs_get_container()->get( \WeDevs\WeDocs\Services\Search::class );
		$voting = wedocs_get_container()->get( \WeDevs\WeDocs\Services\Voting::class );
		$mail   = wedocs_get_container()->get( \WeDevs\WeDocs\Services\FeedbackMail::class );

		switch ( $name ) {
			case 'modal':
				$answer = $search->modal_docs();
				break;
			case 'vendor-modal':
				$answer = $search->vendor_modal_docs();
				break;
			case 'most-helpful':
				$answer = $voting->most_helpful();
				break;
			case 'comment':
				$answer = $voting->comment( (int) $id, $params['feedback'] );
				break;
			case 'help':
				$form   = array_fill_keys( [ 'widget_id', 'name', 'email', 'subject', 'message', 'page_url', 'page_title' ], '' );
				$answer = $mail->send_help( $params + $form + [ 'post_id' => 0, 'save_to_elementor' => false ] );
				break;
		}

		if ( is_wp_error( $answer ) ) {
			$answer = rest_convert_error_to_response( $answer );
		}

		return $this->rest_result( rest_ensure_response( true === $answer ? [ 'success' => true ] : $answer ) );
	}

	/**
	 * Mails sent since the test started, as text with plain line feeds and
	 * without the headers that differ from mail to mail.
	 *
	 * @return array[] Each with to, cc, bcc, subject, body and header.
	 */
	protected function mails() {
		return array_map(
			static function ( $mail ) {
				$mail['body']   = str_replace( "\r\n", "\n", $mail['body'] );
				$mail['header'] = preg_replace( '/^(Date|Message-ID): .*\n/m', '', str_replace( "\r\n", "\n", $mail['header'] ) );

				return $mail;
			},
			tests_retrieve_phpmailer_instance()->mock_sent
		);
	}

	/**
	 * Everything the feedback of a doc is stored under.
	 *
	 * @param int $id Post ID.
	 *
	 * @return array Meta values by key, without what is not feedback.
	 */
	protected function feedback_meta( $id ) {
		return array_filter(
			(array) get_post_meta( $id ),
			static function ( $key ) {
				return in_array( $key, [ 'positive', 'negative', '_wedocs_helpful_feedback' ], true ) || 0 === strpos( $key, 'wedocs_helpful_vote' );
			},
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Fill the window of a rate limit but for some calls.
	 *
	 * @param string $bucket Bucket.
	 * @param int    $max    Calls the window allows.
	 * @param int    $left   Calls still allowed.
	 *
	 * @return void
	 */
	protected function use_up( $bucket, $max, $left = 0 ) {
		set_transient(
			'wedocs_rl_' . $bucket . '_' . md5( $_SERVER['REMOTE_ADDR'] ),
			[
				'count' => $max - $left,
				'start' => time() - 10,
			],
			600
		);
	}

	/**
	 * Record the arguments a hook is called with.
	 *
	 * @param string $hook Hook name.
	 *
	 * @return ArrayObject One entry per call.
	 */
	protected function record( $hook ) {
		$calls = new ArrayObject();

		add_filter(
			$hook,
			static function ( ...$args ) use ( $calls ) {
				$calls[] = $args;

				return $args[0];
			},
			10,
			9
		);

		return $calls;
	}
}
