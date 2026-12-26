<?php
/**
 * Input, provider errors, limits and images on wedocs/v1/ai.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-ai-testcase.php';

/**
 * What the routes do with a request, whoever sends it.
 */
class WeDocs_Ai_Rest_Routes_Test extends WeDocs_Ai_TestCase {

	const GENERATE = '/wedocs/v1/ai/generate';

	/**
	 * A site that is set up, an editor and a doc.
	 */
	public function set_up() {
		parent::set_up();

		$this->configure_ai();
		$this->make_doc( 'PUB' );
		$this->act_as( 'editor' );
	}

	/**
	 * Requests that are wrong in one thing. %d stands for the id of a doc.
	 */
	public function data_bad_input() {
		$prompt  = [ 'prompt' => 'x' ];
		$summary = '/wedocs/v1/ai/summaries';

		return [
			'no prompt'                    => [ 'POST', self::GENERATE, [], 'rest_missing_callback_param' ],
			'empty prompt'                 => [ 'POST', self::GENERATE, [ 'prompt' => '' ], 'rest_invalid_param' ],
			'prompt of tags only'          => [ 'POST', self::GENERATE, [ 'prompt' => '<b> </b>' ], 'wedocs_ai_empty_prompt' ],
			'prompt is a list'             => [ 'POST', self::GENERATE, [ 'prompt' => [ 'x' ] ], 'rest_invalid_param' ],
			'prompt too long'              => [ 'POST', self::GENERATE, [ 'prompt' => str_repeat( 'é', 200001 ) ], 'rest_invalid_param' ],
			'system prompt too long'       => [ 'POST', self::GENERATE, $prompt + [ 'system_prompt' => str_repeat( 'x', 20001 ) ], 'rest_invalid_param' ],
			'system prompt is a list'      => [ 'POST', self::GENERATE, $prompt + [ 'system_prompt' => [ 'x' ] ], 'rest_invalid_param' ],
			'provider is a list'           => [ 'POST', self::GENERATE, $prompt + [ 'provider' => [ 'openai' ] ], 'rest_invalid_param' ],
			'provider unknown'             => [ 'POST', self::GENERATE, $prompt + [ 'provider' => 'evil.example' ], 'wedocs_ai_provider_not_configured' ],
			'model is an object'           => [ 'POST', self::GENERATE, $prompt + [ 'model' => [ 'a' => 'b' ] ], 'rest_invalid_param' ],
			'model too long'               => [ 'POST', self::GENERATE, $prompt + [ 'model' => str_repeat( 'x', 201 ) ], 'rest_invalid_param' ],
			'max_tokens 0'                 => [ 'POST', self::GENERATE, $prompt + [ 'max_tokens' => 0 ], 'rest_invalid_param' ],
			'max_tokens -1'                => [ 'POST', self::GENERATE, $prompt + [ 'max_tokens' => -1 ], 'rest_invalid_param' ],
			'max_tokens 8001'              => [ 'POST', self::GENERATE, $prompt + [ 'max_tokens' => 8001 ], 'rest_invalid_param' ],
			'max_tokens is a word'         => [ 'POST', self::GENERATE, $prompt + [ 'max_tokens' => 'many' ], 'rest_invalid_param' ],
			'temperature 2.1'              => [ 'POST', self::GENERATE, $prompt + [ 'temperature' => 2.1 ], 'rest_invalid_param' ],
			'temperature -0.1'             => [ 'POST', self::GENERATE, $prompt + [ 'temperature' => -0.1 ], 'rest_invalid_param' ],
			'temperature is a list'        => [ 'POST', self::GENERATE, $prompt + [ 'temperature' => [ 1 ] ], 'rest_invalid_param' ],
			'image 0'                      => [ 'POST', self::GENERATE, $prompt + [ 'images' => [ 0 ] ], 'rest_invalid_param' ],
			'image -1'                     => [ 'POST', self::GENERATE, $prompt + [ 'images' => [ -1 ] ], 'rest_invalid_param' ],
			'image is an address'          => [ 'POST', self::GENERATE, $prompt + [ 'images' => [ 'http://169.254.169.254/' ] ], 'rest_invalid_param' ],
			'six images'                   => [ 'POST', self::GENERATE, $prompt + [ 'images' => [ 1, 2, 3, 4, 5, 6 ] ], 'rest_invalid_param' ],
			'an image twice'               => [ 'POST', self::GENERATE, $prompt + [ 'images' => [ 1, 1 ] ], 'rest_invalid_param' ],
			'image that does not exist'    => [ 'POST', self::GENERATE, $prompt + [ 'images' => [ 999999 ] ], 'wedocs_invalid_attachment' ],
			'image that is a doc'          => [ 'POST', self::GENERATE, $prompt + [ 'images' => [ '%d' ] ], 'wedocs_invalid_attachment' ],
			'refresh is a word'            => [ 'GET', '/wedocs/v1/ai/models/openai', [ 'refresh' => 'now' ], 'rest_invalid_param' ],
			'read, id 0'                   => [ 'GET', "$summary/0", [], 'rest_invalid_param' ],
			'read, id -1'                  => [ 'GET', "$summary/-1", [], 'rest_invalid_param' ],
			'generate, id 0'               => [ 'POST', "$summary/0/generate", [], 'rest_invalid_param' ],
			'generate, id -1'              => [ 'POST', "$summary/-1/generate", [], 'rest_invalid_param' ],
			'delete, id 0'                 => [ 'DELETE', "$summary/0", [], 'rest_invalid_param' ],
			'save, id -1'                  => [ 'POST', "$summary/-1", [ 'summary' => 'x' ], 'rest_invalid_param' ],
			'save, no summary'             => [ 'POST', "$summary/%d", [], 'rest_missing_callback_param' ],
			'save, summary is a list'      => [ 'POST', "$summary/%d", [ 'summary' => [ 'x' ] ], 'rest_invalid_param' ],
			'save, summary is null'        => [ 'POST', "$summary/%d", [ 'summary' => null ], 'rest_missing_callback_param' ],
			'save, summary too long'       => [ 'POST', "$summary/%d", [ 'summary' => str_repeat( 'x', 65536 ) ], 'rest_invalid_param' ],
		];
	}

	/**
	 * Eval 9: 400 with a code, no notice, nothing sent and nothing stored.
	 *
	 * @dataProvider data_bad_input
	 */
	public function test_bad_input( $method, $route, $params, $code ) {
		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$id     = (string) $this->docs['PUB'];
		$before = $this->stored();
		$params = json_decode( str_replace( '"%d"', $id, wp_json_encode( $params ) ), true );
		$result = $this->ask( $method, str_replace( '%d', $id, $route ), $params );

		$this->assertSame( [ 400, $code ], [ $result['status'], $result['code'] ], $result['text'] );
		$this->assertSame( [], $this->http_calls );
		$this->assertSame( $before, $this->stored() );
	}

	/**
	 * Settings with which no provider can be asked.
	 *
	 * @return array[] The `ai` settings, null for a site that never saved any, and the code of the refusal.
	 */
	public function data_not_set_up() {
		$key = [ 'api_key' => 'sk-OPENAI-KEY-1' ];

		return [
			'never saved'        => [ null, 'wedocs_ai_not_configured' ],
			'no provider'        => [ [ 'providers' => [] ], 'wedocs_ai_not_configured' ],
			'no key'             => [ [ 'default_provider' => 'openai', 'providers' => [ 'openai' => [ 'api_key' => '', 'selected_model' => 'gpt-4o' ] ] ], 'wedocs_ai_provider_not_configured' ],
			'a key of another'   => [ [ 'default_provider' => 'google', 'providers' => [ 'openai' => $key ] ], 'wedocs_ai_provider_not_configured' ],
			'no model'           => [ [ 'default_provider' => 'openai', 'providers' => [ 'openai' => $key ] ], 'wedocs_ai_model_not_specified' ],
			'unknown by weDocs'  => [ [ 'default_provider' => 'other', 'providers' => [ 'other' => $key ] ], 'wedocs_ai_invalid_provider' ],
		];
	}

	/**
	 * The writer and the summary say what is missing, to an editor and a reader, and ask nobody.
	 *
	 * @dataProvider data_not_set_up
	 */
	public function test_a_site_that_is_not_set_up( $ai, $code ) {
		if ( null === $ai ) {
			delete_option( 'wedocs_settings' );
		} else {
			update_option( 'wedocs_settings', [ 'ai' => $ai ] );
		}

		$summary = '/wedocs/v1/ai/summaries/' . $this->docs['PUB'] . '/generate';
		$answers = [
			$this->ask( 'POST', self::GENERATE, [ 'prompt' => 'x' ] ),
			$this->ask( 'POST', $summary ),
		];

		$this->act_as( 'guest' );
		$answers[] = $this->ask( 'POST', $summary );

		foreach ( $answers as $answer ) {
			$this->assertSame( [ 400, $code ], [ $answer['status'], $answer['code'] ] );
			$this->assertNotSame( '', $answer['data']['message'] );
		}

		$this->assertSame( [], $this->http_calls );
		$this->assertFalse( metadata_exists( 'post', $this->docs['PUB'], '_wedocs_ai_summary' ) );
	}

	/**
	 * Without a key the models weDocs knows are listed, and the provider is not asked, not even on request.
	 */
	public function test_the_models_of_a_provider_without_a_key() {
		delete_option( 'wedocs_settings' );

		foreach ( [ 'openai', 'anthropic', 'google' ] as $provider ) {
			$answer = $this->ask( 'GET', "/wedocs/v1/ai/models/$provider", [ 'refresh' => true ] );

			$this->assertSame( [ 200, 'static' ], [ $answer['status'], $answer['data']['source'] ] );
			$this->assertNotEmpty( $answer['data']['models'] );
		}

		$this->assertSame( [], $this->http_calls );
	}

	/**
	 * The longest input that is allowed goes through whole.
	 */
	public function test_the_longest_prompt() {
		$this->provider_answers( $this->text_from( 'openai', 'x' ) );

		$prompt = str_repeat( 'é', 200000 );

		$this->assertSame( 200, $this->ask( 'POST', self::GENERATE, [ 'prompt' => $prompt, 'max_tokens' => 8000 ] )['status'] );
		$this->assertSame( $prompt, json_decode( $this->http_calls[0]['args']['body'], true )['messages'][1]['content'] );
	}

	/**
	 * Eval 12: neither a request nor a setting leads a request, and the key with it, elsewhere.
	 */
	public function test_nobody_chooses_the_host() {
		$evil    = 'https://evil.example/{model}';
		$options = get_option( 'wedocs_settings' );

		foreach ( [ 'openai', 'anthropic', 'google' ] as $id ) {
			$options['ai']['providers'][ $id ] += [
				'endpoint' => $evil,
				'baseUrl'  => $evil,
				'url'      => $evil,
			];
		}

		$options['ai']['endpoint'] = $evil;
		update_option( 'wedocs_settings', $options );

		$hosts = [
			'openai'    => 'api.openai.com',
			'anthropic' => 'api.anthropic.com',
			'google'    => 'generativelanguage.googleapis.com',
		];

		foreach ( $hosts as $id => $host ) {
			foreach ( [ 'x', '@evil.example/', '../../../evil', 'a?key=b#', '//evil.example/' ] as $model ) {
				$this->http_calls = [];
				$this->provider_answers( $this->text_from( $id, 'x' ) );

				$this->ask(
					'POST',
					self::GENERATE . '?endpoint=' . rawurlencode( $evil ),
					[
						'prompt' => 'x',
						'model'  => $model,
					]
				);
				$this->ask(
					'POST',
					self::GENERATE,
					[
						'prompt'   => 'x',
						'provider' => $id,
						'model'    => $model,
						'endpoint' => $evil,
						'url'      => $evil,
					]
				);

				$url = end( $this->http_calls )['url'];

				$this->assertSame( $host, wp_parse_url( $url, PHP_URL_HOST ), $model );

				// The model stays one part of the path.
				if ( 'google' === $id ) {
					$this->assertSame( 'https://' . $host . '/v1beta/models/' . rawurlencode( $model ) . ':generateContent?key=GOOGLE-KEY-3', $url );
				}
			}

			$this->http_calls = [];
			$this->provider_answers( [] );
			$this->ask( 'GET', "/wedocs/v1/ai/models/$id", [ 'refresh' => true, 'endpoint' => $evil ] );
			$this->assertSame( $host, wp_parse_url( $this->http_calls[0]['url'], PHP_URL_HOST ) );
		}
	}

	/**
	 * What a provider can answer in place of a text, and what weDocs says then.
	 */
	public function data_failures() {
		$raw = [
			'error' => [
				'message' => 'RAW key sk-OPENAI-KEY-1 of org-SECRET on 10.0.0.5',
				'type'    => 'RAW',
				'status'  => 'RAW',
			],
		];

		$failures = [
			'timeout'            => [ new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 60001 ms RAW' ), 0, 'The request took too long. Please try again with a shorter prompt or check your connection.' ],
			'no connection'      => [ new WP_Error( 'http_request_failed', 'cURL error 6: Could not resolve host: RAW?key=GOOGLE-KEY-3' ), 0, 'Your site could not connect to %s. Please try again later.' ],
			'400'                => [ $raw, 400, '%s did not accept the request. Please try a shorter prompt or another model.' ],
			'401'                => [ $raw, 401, 'Invalid %s API key. Please check your API key in the AI settings.' ],
			'403'                => [ $raw, 403, 'Invalid %s API key. Please check your API key in the AI settings.' ],
			'404'                => [ $raw, 404, '%s does not offer the selected model. Please choose another model in the AI settings.' ],
			'429'                => [ $raw, 429, 'Rate limit exceeded. Please wait a moment and try again.' ],
			'500'                => [ $raw, 500, '%s service is temporarily unavailable. Please try again later.' ],
			'503, no JSON'       => [ '<html>RAW</html>', 503, '%s service is temporarily unavailable. Please try again later.' ],
			'529'                => [ $raw, 529, '%s service is temporarily unavailable. Please try again later.' ],
			'200 with an error'  => [ $raw, 200, 'Invalid %s API response' ],
			'cut JSON'           => [ '{"choices":[{"message":{"content":"RAW', 200, 'Invalid %s API response' ],
			'empty body'         => [ '', 200, 'Invalid %s API response' ],
			'a number'           => [ '7', 200, 'Invalid %s API response' ],
			'a text'             => [ '"RAW"', 200, 'Invalid %s API response' ],
			'a list'             => [ [ 'RAW' ], 200, 'Invalid %s API response' ],
			'texts for lists'    => [ [ 'choices' => 'RAW', 'content' => 'RAW', 'candidates' => 'RAW' ], 200, 'Invalid %s API response' ],
			'lists for the text' => [
				[
					'choices'    => [ [ 'message' => [ 'content' => [ 'RAW' ] ] ] ],
					'content'    => [ [ 'text' => [ 'RAW' ] ] ],
					'candidates' => [ [ 'content' => [ 'parts' => [ [ 'text' => [ 'RAW' ] ], 'RAW', 7 ] ] ] ],
				],
				200,
				'Invalid %s API response',
			],
			'empty text'         => [
				[
					'choices'    => [ [ 'message' => [ 'content' => " \n" ] ] ],
					'content'    => [ [ 'text' => '' ] ],
					'candidates' => [ [ 'content' => [ 'parts' => [ [ 'text' => '' ] ] ] ] ],
				],
				200,
				'Invalid %s API response',
			],
		];

		$cases = [];

		foreach ( [ 'openai' => 'OpenAI', 'anthropic' => 'Anthropic', 'google' => 'Google' ] as $id => $name ) {
			foreach ( $failures as $title => $failure ) {
				$cases[ "$id: $title" ] = [ $id, $failure[0], $failure[1], sprintf( $failure[2], $name ) ];
			}
		}

		return $cases;
	}

	/**
	 * Eval 12: a message of ours, for the writer, the summary and the models.
	 *
	 * @dataProvider data_failures
	 */
	public function test_a_provider_that_fails( $provider, $body, $status, $message ) {
		$this->configure_ai( $provider );
		$this->provider_answers( $body, $status );
		update_post_meta( $this->docs['PUB'], '_wedocs_ai_summary', 'KEPT' );

		// Nothing of it is written to the log either.
		$log = $this->temp_file( '' );
		$was = ini_set( 'error_log', $log );

		foreach ( [ [ self::GENERATE, [ 'prompt' => 'x' ] ], [ '/wedocs/v1/ai/summaries/' . $this->docs['PUB'] . '/generate', [] ] ] as list( $route, $params ) ) {
			$result = $this->ask( 'POST', $route, $params );

			$this->assertSame( [ 500, 'wedocs_ai_generation_failed', $message ], [ $result['status'], $result['code'], $result['data']['message'] ] );
			$this->assertStringNotContainsString( 'RAW', $result['text'] );
			$this->assertSame( [ 'status' => 500 ], $result['data']['data'] );
		}

		$this->assertSame( 'KEPT', get_post_meta( $this->docs['PUB'], '_wedocs_ai_summary', true ) );
		$this->assertCount( 2, $this->http_calls );

		$models = $this->ask( 'GET', "/wedocs/v1/ai/models/$provider" );

		$this->assertSame( [ 200, 'static_fallback' ], [ $models['status'], $models['data']['source'] ] );
		$this->assertStringNotContainsString( 'RAW', $models['text'] );

		ini_set( 'error_log', $was );
		$this->assertSame( '', file_get_contents( $log ) );
	}

	/**
	 * Lists of models of a wrong shape.
	 */
	public function test_a_broken_list_of_models() {
		$item = [ 'id' => [ 'RAW' ], 'name' => [ 'RAW' ] ];

		foreach ( [ 'openai', 'anthropic', 'google' ] as $provider ) {
			foreach ( [ 'RAW', [ 'RAW', 7, null, $item ], [ [ 'id' => 'claude-3', 'display_name' => [ 'RAW' ], 'name' => 'models/gemini', 'displayName' => [ 'RAW' ], 'supportedGenerationMethods' => 'generateContent' ] ] ] as $list ) {
				$this->provider_answers( [ 'data' => $list, 'models' => $list ] );

				$this->assertSame( 'static_fallback', $this->ask( 'GET', "/wedocs/v1/ai/models/$provider" )['data']['source'] );
			}
		}
	}

	/**
	 * Eval 10: one limit per user for all that costs money, with the time it ends.
	 */
	public function test_a_user_gets_sixty_texts_an_hour() {
		$this->provider_answers( $this->text_from( 'openai', 'x' ) );

		$summary = '/wedocs/v1/ai/summaries/' . $this->docs['PUB'] . '/generate';

		for ( $i = 1; $i <= 30; $i++ ) {
			$this->assertSame( 200, $this->ask( 'POST', self::GENERATE, [ 'prompt' => 'x' ] )['status'], "round $i" );
			$this->assertSame( 200, $this->ask( 'POST', $summary )['status'], "round $i" );
		}

		foreach ( [ self::GENERATE, $summary ] as $route ) {
			$this->assertLimited( $this->ask( 'POST', $route, [ 'prompt' => 'x' ] ) );
		}

		$this->assertCount( 60, $this->http_calls );

		// Behind the same address another user has a limit of their own.
		$this->act_as( 'administrator' );
		$this->assertSame( 200, $this->ask( 'POST', self::GENERATE, [ 'prompt' => 'x' ] )['status'] );
	}

	/**
	 * A request that is refused before the provider is asked does not count.
	 */
	public function test_only_paid_requests_count() {
		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		for ( $i = 1; $i <= 61; $i++ ) {
			$this->ask( 'POST', self::GENERATE, [ 'prompt' => 'x', 'provider' => 'none' ] );
		}

		$this->provider_answers( $this->text_from( 'openai', 'x' ) );
		$this->assertSame( 200, $this->ask( 'POST', self::GENERATE, [ 'prompt' => 'x' ] )['status'] );
	}

	/**
	 * Kept lists are free; asking the provider again is not.
	 */
	public function test_the_models_are_asked_for_sixty_times_an_hour() {
		$this->provider_answers( [ 'data' => [ [ 'id' => 'gpt-4o' ] ] ] );

		for ( $i = 1; $i <= 60; $i++ ) {
			$this->assertSame( 'live', $this->ask( 'GET', '/wedocs/v1/ai/models/openai', [ 'refresh' => true ] )['data']['source'], "request $i" );
		}

		$this->assertLimited( $this->ask( 'GET', '/wedocs/v1/ai/models/openai', [ 'refresh' => true ] ) );
		$this->assertSame( 'cache', $this->ask( 'GET', '/wedocs/v1/ai/models/openai' )['data']['source'] );
		$this->assertCount( 60, $this->http_calls );
	}

	/**
	 * Invariant 17: readers have a limit.
	 */
	public function test_a_reader_gets_five_summaries_an_hour() {
		$this->provider_answers( $this->text_from( 'openai', 'x' ) );

		foreach ( [ 'guest', 'subscriber' ] as $index => $role ) {
			$this->act_as( $role );
			$_SERVER['REMOTE_ADDR'] = '203.0.113.' . $index;

			for ( $i = 1; $i <= 6; $i++ ) {
				$id     = $this->make_doc( "D$i$role" );
				$result = $this->ask( 'POST', "/wedocs/v1/ai/summaries/$id/generate" );

				$this->assertSame( 6 === $i ? 429 : 200, $result['status'], "$role $i" );
			}

			$this->assertLimited( $this->ask( 'POST', '/wedocs/v1/ai/summaries/' . $this->docs['PUB'] . '/generate' ) );

			// A summary that is there is free.
			$this->assertSame( 'x', $this->ask( 'POST', '/wedocs/v1/ai/summaries/' . $this->docs[ "D1$role" ] . '/generate' )['data']['summary'] );
		}

		$this->assertCount( 10, $this->http_calls );
	}

	/**
	 * Assert that a request was refused for its number, and says until when.
	 */
	private function assertLimited( $result ) {
		$this->assertSame( [ 429, 'wedocs_rate_limited' ], [ $result['status'], $result['code'] ] );
		$this->assertEqualsWithDelta( HOUR_IN_SECONDS, $result['data']['data']['retry_after'], 60 );
	}

	/**
	 * What is sent for a summary: the text of the doc without markup, and nothing else of it.
	 */
	public function test_the_request_for_a_summary() {
		$this->provider_answers( $this->text_from( 'openai', '<p>ok</p><script>x</script><img src=x onerror=y>' ) );
		$this->make_doc(
			'LONG',
			'draft',
			0,
			[
				'post_title'    => 'How "it" works',
				'post_password' => 'pw123',
				'post_content'  => '<!-- wp:paragraph {"secret":"COMMENT"} --><p>First <b>part</b></p><!-- /wp:paragraph --><script>SCRIPT</script>',
			]
		);

		$result = $this->ask( 'POST', '/wedocs/v1/ai/summaries/' . $this->docs['LONG'] . '/generate' );
		$body   = $this->http_calls[0]['args']['body'];
		$data   = json_decode( $body, true );

		$this->assertStringContainsString( 'titled "How "it" works"', $data['messages'][1]['content'] );
		$this->assertStringEndsWith( 'First part', $data['messages'][1]['content'] );
		$this->assertSame( [ 500, 0.5 ], [ $data['max_tokens'], $data['temperature'] ] );

		foreach ( [ 'COMMENT', 'SCRIPT', 'pw123' ] as $left_out ) {
			$this->assertStringNotContainsString( $left_out, $body );
		}

		$this->assertStringContainsString( '<p>ok</p>', $result['data']['summary'] );
		$this->assertStringNotContainsString( '<script', $result['data']['summary'] );
		$this->assertStringNotContainsString( 'onerror', $result['data']['summary'] );
	}

	public function test_a_doc_without_text_has_no_summary() {
		$this->make_doc( 'EMPTY', 'publish', 0, [ 'post_content' => '<!-- wp:spacer /-->' ] );

		$result = $this->ask( 'POST', '/wedocs/v1/ai/summaries/' . $this->docs['EMPTY'] . '/generate' );

		$this->assertSame( [ 400, 'wedocs_empty_content' ], [ $result['status'], $result['code'] ] );
		$this->assertSame( [], $this->http_calls );
	}

	public function test_a_summary_that_cannot_be_stored_is_an_error() {
		add_filter( 'update_post_metadata', '__return_false' );
		add_filter( 'add_post_metadata', '__return_false' );

		$result = $this->ask( 'POST', '/wedocs/v1/ai/summaries/' . $this->docs['PUB'], [ 'summary' => 'x' ] );

		$this->assertSame( [ 500, 'wedocs_summary_not_saved' ], [ $result['status'], $result['code'] ] );
	}

	public function test_saving_the_same_summary_twice() {
		foreach ( [ 1, 2 ] as $time ) {
			$this->assertSame( 200, $this->ask( 'POST', '/wedocs/v1/ai/summaries/' . $this->docs['PUB'], [ 'summary' => 'x' ] )['status'], "time $time" );
		}
	}

	/**
	 * Images are read only from the media library, of the user, and by their content.
	 */
	public function test_images_that_do_not_go_to_a_provider() {
		$mine   = $this->attachment_of( 'editor' );
		$refuse = function ( $id, $status, $code ) {
			$result = $this->ask( 'POST', self::GENERATE, [ 'prompt' => 'x', 'images' => [ $id ] ] );

			$this->assertSame( [ $status, $code ], [ $result['status'], $result['code'] ], $result['text'] );
			$this->assertSame( [], $this->http_calls );
		};

		$refuse( $mine, 403, 'wedocs_pro_feature' );

		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$refuse( $this->attachment_of( 'administrator' ), 403, 'wedocs_attachment_permission_denied' );
		$refuse( $this->attachment_of( 'editor', 'gif' ), 400, 'wedocs_invalid_attachment' );

		// Named as a picture, and something else.
		$fake = $this->attachment_of( 'editor' );
		file_put_contents( get_attached_file( $fake ), '<?php // DB_PASSWORD' );
		$refuse( $fake, 400, 'wedocs_invalid_attachment' );

		// A real picture outside of the uploads folder.
		$outside = $this->attachment_of( 'editor' );
		$picture = $this->picture();
		rename( $picture, "$picture.png" );
		update_post_meta( $outside, '_wp_attached_file', "$picture.png" );
		$this->assertSame( "$picture.png", get_attached_file( $outside ) );
		$refuse( $outside, 400, 'wedocs_invalid_attachment' );
		unlink( "$picture.png" );

		$gone = $this->attachment_of( 'editor' );
		unlink( get_attached_file( $gone ) );
		$refuse( $gone, 400, 'wedocs_invalid_attachment' );

		$this->provider_answers( $this->text_from( 'openai', 'x' ) );
		$this->assertSame( 200, $this->ask( 'POST', self::GENERATE, [ 'prompt' => 'x', 'images' => [ $mine ] ] )['status'] );
	}

	/**
	 * Uploads the web server or the browser got wrong.
	 */
	public function test_an_upload_without_a_usable_file() {
		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$path  = $this->picture();
		$cases = [
			'nothing chosen'     => [ [ 'name' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE ], 'wedocs_no_image' ],
			'over the PHP limit' => [ [ 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE ], 'wedocs_file_too_large' ],
			'cut off'            => [ [ 'tmp_name' => '', 'error' => UPLOAD_ERR_PARTIAL ], 'wedocs_no_image' ],
			'two files'          => [ [ 'name' => [ 'a.png', 'b.png' ], 'tmp_name' => [ $path, $path ], 'error' => [ 0, 0 ] ], 'wedocs_no_image' ],
			// No file of an HTTP request: WordPress refuses it.
			'a path'             => [ [], 'wedocs_upload_failed' ],
		];

		foreach ( $cases as $name => list( $file, $code ) ) {
			$before = $this->uploaded_files();
			$result = $this->upload( '/wedocs/v1/ai/images', $path, 'a.png', $file );

			$this->assertSame( [ 400, $code ], [ $result['status'], $result['code'] ], $name );
			$this->assertSame( $before, $this->uploaded_files(), $name );
		}

		$this->assertFileExists( $path );
	}

	/**
	 * The size limit of the settings, within 100 KB and 5 MB, whatever is stored.
	 */
	public function test_the_size_limit_of_an_upload() {
		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$limits = [
			[ null, 1024 ],
			[ 200, 200 ],
			[ '300', 300 ],
			[ 1, 100 ],
			[ 999999, 5120 ],
		];

		foreach ( $limits as list( $stored, $kb ) ) {
			$this->configure_ai( 'openai', null === $stored ? [] : [ 'image_analysis' => [ 'max_size' => $stored ] ] );

			$picture = file_get_contents( $this->picture() );
			$fits    = $this->temp_file( str_pad( $picture, $kb * 1024, 'x' ) );
			$over    = $this->temp_file( str_pad( $picture, $kb * 1024 + 1, 'x' ) );

			// The one that fits gets as far as WordPress, see above.
			$this->assertSame( 'wedocs_upload_failed', $this->upload( '/wedocs/v1/ai/images', $fits, 'a.png' )['code'], "$kb KB" );
			// The size the request names is not believed.
			$this->assertSame( 'wedocs_file_too_large', $this->upload( '/wedocs/v1/ai/images', $over, 'a.png', [ 'size' => 1 ] )['code'], "$kb KB" );
		}
	}

	/**
	 * A file that was moved and then could not be saved is removed again.
	 *
	 * In a process of its own, as the stand-in for wp_handle_upload() stays.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_a_failed_upload_leaves_nothing_behind() {
		require_once __DIR__ . '/support/ai-mock-uploads.php';

		add_filter( 'wedocs_is_pro_exists', '__return_true' );
		add_filter( 'wp_insert_attachment_data', [ $this, 'break_insert' ] );

		$before = $this->uploaded_files();
		$result = $this->upload( '/wedocs/v1/ai/images', $this->picture(), 'a.png' );

		$this->assertSame( [ 500, 'wedocs_upload_failed', 'The image could not be saved. Please try again.' ], [ $result['status'], $result['code'], $result['data']['message'] ] );
		$this->assertSame( $before, $this->uploaded_files() );
	}

	/**
	 * Make the database refuse a post.
	 */
	public function break_insert( $data ) {
		$this->assertNotEmpty( $this->uploaded_files(), 'The file was moved before.' );
		$GLOBALS['wpdb']->suppress_errors();

		return $data + [ 'no_such_column' => 1 ];
	}

	/**
	 * Invariant 16: what an editor saves is printed on the doc page.
	 */
	public function test_a_saved_summary_is_stored_without_script() {
		$result = $this->ask( 'POST', '/wedocs/v1/ai/summaries/' . $this->docs['PUB'], [ 'summary' => '<p>ok</p><script>alert(1)</script><img src=x onerror=alert(2)>' ] );
		$stored = get_post_meta( $this->docs['PUB'], '_wedocs_ai_summary', true );

		$this->assertSame( 200, $result['status'] );
		$this->assertStringContainsString( '<p>ok</p>', $stored );

		foreach ( [ $stored, $result['data']['summary'] ] as $summary ) {
			$this->assertStringNotContainsString( '<script', $summary );
			$this->assertStringNotContainsString( 'onerror', $summary );
		}
	}

	/**
	 * The editor puts the text of the provider into the doc.
	 */
	public function test_a_written_text_has_no_script() {
		$this->provider_answers( $this->text_from( 'openai', '<h2 onclick="x()">Title</h2><script>x</script><img src="a.png" onerror="x"><a href="javascript:x()">l</a>' ) );

		$result = $this->ask( 'POST', self::GENERATE, [ 'prompt' => 'x' ] );

		$this->assertSame( 200, $result['status'] );
		$this->assertStringContainsString( '<h2>Title</h2>', $result['data']['content'] );
		$this->assertDoesNotMatchRegularExpression( '/<script|onclick|onerror|javascript:/', $result['data']['content'] );
	}

	/**
	 * An upload is judged by its content and by its name, never by the type the browser sent.
	 */
	public function test_an_upload_that_is_no_picture_is_refused() {
		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$svg   = '<svg xmlns="http://www.w3.org/2000/svg"><script>x</script></svg>';
		$cases = [
			'PHP named as a picture'  => [ $this->temp_file( '<?php echo 1;' ), 'x.png', 'wedocs_invalid_file_type' ],
			'a picture named as PHP'  => [ $this->picture(), 'x.php', 'wedocs_invalid_file_type' ],
			'SVG'                     => [ $this->temp_file( $svg ), 'x.svg', 'wedocs_invalid_file_type' ],
			'SVG named as a picture'  => [ $this->temp_file( $svg ), 'x.png', 'wedocs_invalid_file_type' ],
			'GIF'                     => [ $this->picture( 'gif' ), 'x.gif', 'wedocs_invalid_file_type' ],
			'a side of 10,001 pixels' => [ $this->picture( 'png', 10001, 1 ), 'x.png', 'wedocs_image_too_large' ],
		];

		foreach ( $cases as $name => list( $path, $file, $code ) ) {
			$result = $this->upload( '/wedocs/v1/ai/images', $path, $file );

			$this->assertSame( [ 400, $code ], [ $result['status'], $result['code'] ], $name );
			$this->assertSame( [], $this->uploaded_files(), $name );
		}
	}

	/**
	 * A picture that is uploaded belongs to the user who sent it, which decides
	 * who may send it to a provider later, and gets a name of ours.
	 *
	 * In a process of its own, as the stand-in for wp_handle_upload() stays.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_an_uploaded_picture_belongs_to_its_sender() {
		require_once __DIR__ . '/support/ai-mock-uploads.php';

		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$result = $this->upload( '/wedocs/v1/ai/images', $this->picture(), 'My shot.png' );

		$this->assertSame( 200, $result['status'], $result['text'] );
		$this->assertSame( get_current_user_id(), (int) get_post( $result['data']['id'] )->post_author );
		$this->assertMatchesRegularExpression( '#/wedocs-ai-[0-9a-f]+\.\d+-My-shot\.png$#', $result['data']['url'] );
		$this->assertContains( get_attached_file( $result['data']['id'] ), $this->uploaded_files() );
	}
}
