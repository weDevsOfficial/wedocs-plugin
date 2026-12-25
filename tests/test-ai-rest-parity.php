<?php
/**
 * The AI routes of wedocs/v1 against the old ones.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-ai-testcase.php';

/**
 * The same request to both. Where the two differ on purpose, the test says so.
 */
class WeDocs_Ai_Rest_Parity_Test extends WeDocs_Ai_TestCase {

	public function data_roles() {
		return [
			'guest'         => [ 'guest' ],
			'subscriber'    => [ 'subscriber' ],
			'author'        => [ 'author' ],
			'editor'        => [ 'editor' ],
			'administrator' => [ 'administrator' ],
		];
	}

	public function data_providers() {
		return [
			'openai'    => [ 'openai' ],
			'anthropic' => [ 'anthropic' ],
			'google'    => [ 'google' ],
		];
	}

	/**
	 * Hosts of the providers, written out: no test may take them from the code.
	 *
	 * @var string[]
	 */
	private $hosts = [
		'openai'    => 'api.openai.com',
		'anthropic' => 'api.anthropic.com',
		'google'    => 'generativelanguage.googleapis.com',
	];

	/**
	 * Ask a route and give its answer with the requests it was about to send.
	 */
	private function asked( $method, $route, $params = [] ) {
		$this->http_calls = [];

		$result = $this->ask( $method, $route, $params );

		// The order of the headers means nothing.
		foreach ( $this->http_calls as &$call ) {
			ksort( $call['args']['headers'] );
		}

		return $result + [ 'sent' => $this->http_calls ];
	}

	/**
	 * Have a text written by both, and assert that both sent the same and gave the same.
	 *
	 * @param array $params Parameters of the new route.
	 *
	 * @return array What the new route did.
	 */
	private function written_by_both( $params ) {
		$names = [
			'max_tokens'    => 'maxTokens',
			'system_prompt' => 'systemPrompt',
		];
		$old   = [];

		foreach ( $params as $name => $value ) {
			$old[ $names[ $name ] ?? $name ] = $value;
		}

		$old = $this->asked( 'POST', '/wp/v2/docs/ai/generate', $old );
		$new = $this->asked( 'POST', '/wedocs/v1/ai/generate', $params );

		$this->assertSame( 200, $new['status'], $new['text'] );
		$this->assertCount( 1, $new['sent'] );
		$this->assertSame( $old, $new );

		return $new;
	}

	/**
	 * Host, path, headers, body and timeout, for every provider.
	 *
	 * @dataProvider data_providers
	 */
	public function test_the_request_for_a_text( $provider ) {
		$this->configure_ai( 'openai' );
		$this->act_as( 'editor' );
		$this->provider_answers( $this->text_from( $provider, '<h2 onclick="x()">Über</h2><script>x</script><p class="a">é</p><img src="a.png" onerror="x">', true ) );

		$new  = $this->written_by_both( [ 'prompt' => 'Write', 'provider' => $provider ] );
		$sent = $new['sent'][0];
		$url  = wp_parse_url( $sent['url'] );
		$body = json_decode( $sent['args']['body'], true );

		$this->assertSame( [ 'https', $this->hosts[ $provider ] ], [ $url['scheme'], $url['host'] ] );
		$this->assertSame( 'POST', $sent['args']['method'] );
		$this->assertSame( 60, $sent['args']['timeout'] );
		$this->assertTrue( $new['data']['truncated'] );
		$this->assertStringNotContainsString( 'THOUGHT', $new['data']['content'] );
		$this->assertStringNotContainsString( 'onclick', $new['data']['content'] );
		$this->assertStringNotContainsString( '<script', $new['data']['content'] );
		$this->assertStringContainsString( '<h2>Über</h2>', $new['data']['content'] );

		$expected = [
			'openai'    => [
				'path'    => '/v1/chat/completions',
				'headers' => [
					'Authorization' => 'Bearer sk-OPENAI-KEY-1',
					'Content-Type'  => 'application/json',
				],
				'body'    => [ 'gpt-4o-mini', 2000, 0.7 ],
			],
			'anthropic' => [
				'path'    => '/v1/messages',
				'headers' => [
					'x-api-key'         => 'sk-ANTHROPIC-KEY-2',
					'anthropic-version' => '2023-06-01',
					'Content-Type'      => 'application/json',
				],
				'body'    => [ 'claude-3-5-haiku-20241022', 2000, 0.7 ],
			],
			'google'    => [
				'path'    => '/v1beta/models/gemini-2.5-flash:generateContent',
				'headers' => [ 'Content-Type' => 'application/json' ],
				// 1024 more for thinking.
				'body'    => [ null, 3024, 0.7 ],
			],
		][ $provider ];

		$this->assertSame( $expected['path'], $url['path'] );
		$this->assertSame( 'google' === $provider ? 'key=GOOGLE-KEY-3' : null, $url['query'] ?? null );
		$this->assertEquals( $expected['headers'], $sent['args']['headers'] );
		$this->assertSame(
			$expected['body'],
			[
				$body['model'] ?? null,
				$body['max_tokens'] ?? $body['generationConfig']['maxOutputTokens'],
				$body['temperature'] ?? $body['generationConfig']['temperature'],
			]
		);
	}

	/**
	 * Requests that change what is sent.
	 */
	public function data_prompts() {
		return [
			'everything set'         => [ [ 'provider' => 'openai', 'model' => 'gpt-4', 'max_tokens' => 8000, 'temperature' => 2, 'system_prompt' => "Use <p> tags.\nBe \"brief\" \\ é" ] ],
			'model from live list'   => [ [ 'provider' => 'anthropic', 'model' => 'claude-new', 'max_tokens' => 1 ] ],
			'gemini 2.5 pro'         => [ [ 'provider' => 'google', 'model' => 'gemini-2.5-pro' ] ],
			'gemini alias'           => [ [ 'provider' => 'google', 'model' => 'gemini-flash-latest' ] ],
			'gemini 1.5'             => [ [ 'provider' => 'google', 'model' => 'gemini-1.5-pro' ] ],
			'gemini 2.0, retired'    => [ [ 'provider' => 'google', 'model' => 'gemini-2.0-flash' ] ],
			'text the filter cleans' => [ [ 'provider' => 'openai', 'prompt' => "<b>Bold</b> 100%\n\n  next <script>x</script>" ] ],
		];
	}

	/**
	 * @dataProvider data_prompts
	 */
	public function test_the_options_of_a_request( $params ) {
		$this->configure_ai();
		$this->act_as( 'editor' );
		$this->provider_answers( $this->text_from( $params['provider'], '<p>x</p>' ) );

		$this->written_by_both( $params + [ 'prompt' => 'Write' ] );
	}

	/**
	 * On purpose: the old route takes a temperature of 0 for none and sends 0.7.
	 */
	public function test_a_temperature_of_zero_is_sent() {
		$this->configure_ai();
		$this->act_as( 'editor' );
		$this->provider_answers( $this->text_from( 'openai', 'x' ) );

		$params = [ 'prompt' => 'x', 'temperature' => 0 ];
		$old    = $this->asked( 'POST', '/wp/v2/docs/ai/generate', $params );
		$new    = $this->asked( 'POST', '/wedocs/v1/ai/generate', $params );

		$this->assertEquals( 0.7, json_decode( $old['sent'][0]['args']['body'], true )['temperature'] );
		$this->assertEquals( 0, json_decode( $new['sent'][0]['args']['body'], true )['temperature'] );
	}

	/**
	 * With Pro. The constant the old route goes by stays for the rest of the
	 * PHP process, so this runs in one of its own.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_the_request_with_images() {
		define( 'WEDOCS_PRO_VERSION', '0.0.0-tests' );
		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$this->configure_ai();

		$images = [ $this->attachment_of( 'editor', 'png' ), $this->attachment_of( 'editor', 'jpeg' ), $this->attachment_of( 'editor', 'webp' ) ];

		$this->act_as( 'editor' );

		foreach ( array_keys( $this->hosts ) as $provider ) {
			$this->provider_answers( $this->text_from( $provider, '<p>x</p>' ) );

			$sent = $this->written_by_both( [ 'prompt' => 'Look', 'provider' => $provider, 'images' => $images ] )['sent'][0]['args'];

			$this->assertSame( 120, $sent['timeout'] );

			foreach ( [ 'png', 'jpeg', 'webp' ] as $index => $type ) {
				$this->assertStringContainsString( 'image\/' . $type, $sent['body'] );
				$this->assertStringContainsString( str_replace( '/', '\/', base64_encode( file_get_contents( get_attached_file( $images[ $index ] ) ) ) ), $sent['body'] );
			}
		}

		// A model that reads no images, and the images of another user.
		foreach ( [ [ $images, 'gpt-4', 400, 'wedocs_ai_vision_not_supported' ], [ [ $this->attachment_of( 'administrator' ) ], 'gpt-4o', 403, 'wedocs_attachment_permission_denied' ] ] as list( $ids, $model, $status, $code ) ) {
			foreach ( [ '/wp/v2/docs/ai/generate', '/wedocs/v1/ai/generate' ] as $route ) {
				$refused = $this->asked( 'POST', $route, [ 'prompt' => 'x', 'images' => $ids, 'provider' => 'openai', 'model' => $model ] );

				$this->assertSame( [ $status, $code, [] ], [ $refused['status'], $refused['code'], $refused['sent'] ], $route );
			}
		}
	}

	/**
	 * What a site that is not set up, or only in part, answers.
	 */
	public function test_a_site_that_is_not_set_up() {
		$this->act_as( 'editor' );
		$this->make_doc( 'PUB' );

		$options = [
			'never saved'          => [ null, 'wedocs_ai_not_configured' ],
			'other settings only'  => [ [ 'general' => [ 'print' => 'on' ] ], 'wedocs_ai_not_configured' ],
			'no providers'         => [ [ 'ai' => [ 'default_provider' => 'openai' ] ], 'wedocs_ai_not_configured' ],
			'empty key'            => [ [ 'ai' => [ 'providers' => [ 'openai' => [ 'api_key' => '', 'selected_model' => 'gpt-4o' ] ] ] ], 'wedocs_ai_provider_not_configured' ],
			'key of another one'   => [ [ 'ai' => [ 'default_provider' => 'google', 'providers' => [ 'openai' => [ 'api_key' => 'k' ] ] ] ], 'wedocs_ai_provider_not_configured' ],
			'unknown provider'     => [ [ 'ai' => [ 'default_provider' => 'other', 'providers' => [ 'other' => [ 'api_key' => 'k', 'selected_model' => 'm' ] ] ] ], 'wedocs_ai_invalid_provider' ],
			'no model'             => [ [ 'ai' => [ 'providers' => [ 'openai' => [ 'api_key' => 'k' ] ] ] ], 'wedocs_ai_model_not_specified' ],
		];

		foreach ( $options as $name => list( $option, $code ) ) {
			delete_option( 'wedocs_settings' );

			if ( $option ) {
				update_option( 'wedocs_settings', $option );
			}

			foreach (
				[
					[ '/wp/v2/docs/ai/generate', '/wedocs/v1/ai/generate', [ 'prompt' => 'x' ] ],
					[ '/wp/v2/docs/' . $this->docs['PUB'] . '/ai-summary/generate', '/wedocs/v1/ai/summaries/' . $this->docs['PUB'] . '/generate', [] ],
				] as list( $old, $new, $params )
			) {
				$old = $this->asked( 'POST', $old, $params );
				$new = $this->asked( 'POST', $new, $params );

				$this->assertSame( [ 400, $code, [] ], [ $new['status'], $new['code'], $new['sent'] ], $name );
				$this->assertSame( $old, $new, $name );
			}
		}
	}

	/**
	 * Requests and answers of the models routes, for each source of the list.
	 *
	 * @dataProvider data_providers
	 */
	public function test_models( $provider ) {
		$this->act_as( 'editor' );

		$old_route = "/wp/v2/docs/ai/models/$provider";
		$new_route = "/wedocs/v1/ai/models/$provider";
		$live      = [
			'openai'    => [ 'data' => [ [ 'id' => 'gpt-4' ], [ 'id' => 'gpt-4o' ], [ 'id' => 'o1-mini' ], [ 'id' => 'chatgpt-4o-latest' ], [ 'id' => 'dall-e-3' ], [ 'id' => '' ], [ 'object' => 'x' ] ] ],
			'anthropic' => [ 'data' => [ [ 'id' => 'claude-opus-4-5', 'display_name' => 'Opus' ], [ 'id' => 'claude-2' ], [ 'id' => 'other' ] ] ],
			'google'    => [
				'models' => [
					[ 'name' => 'models/gemini-3', 'displayName' => 'Gemini 3', 'supportedGenerationMethods' => [ 'generateContent' ] ],
					[ 'name' => 'models/gemini-aqa', 'supportedGenerationMethods' => [ 'generateContent' ] ],
					[ 'name' => 'models/gemini-embedding', 'supportedGenerationMethods' => [ 'embedContent' ] ],
					[ 'name' => 'models/gemma', 'supportedGenerationMethods' => [ 'generateContent' ] ],
				],
			],
		][ $provider ];

		$compare = function ( $source, $params = [] ) use ( $old_route, $new_route ) {
			$old = $this->asked( 'GET', $old_route, $params );

			// Each finds what the other kept, so the second one starts without it.
			if ( 'live' === $source ) {
				$this->forget_models();
			}

			$new = $this->asked( 'GET', $new_route, $params );

			$this->assertSame( [ 200, $source ], [ $new['status'], $new['data']['source'] ] );
			$this->assertSame( $old, $new );

			return $new;
		};

		// No key, never saved.
		$this->assertSame( [], $compare( 'static' )['sent'] );

		$this->configure_ai();
		$this->provider_answers( $live );

		$new = $compare( 'live' );
		$url = wp_parse_url( $new['sent'][0]['url'] );

		$this->assertSame( [ 'https', $this->hosts[ $provider ] ], [ $url['scheme'], $url['host'] ] );
		$this->assertSame( 'GET', $new['sent'][0]['args']['method'] );
		$this->assertCount( [ 'openai' => 4, 'anthropic' => 2, 'google' => 2 ][ $provider ], $new['data']['models'] );
		$this->assertSame( [], $compare( 'cache' )['sent'] );
		$this->assertCount( 1, $compare( 'live', [ 'refresh' => true ] )['sent'] );

		$this->forget_models();
		$this->provider_answers( [ 'error' => [ 'message' => 'RAW' ] ], 500 );
		$this->assertStringNotContainsString( 'RAW', $compare( 'static_fallback' )['text'] );

		// A new key starts with an empty list.
		$this->provider_answers( $live );
		$compare( 'live' );
		$this->keys[ $provider ] = 'ANOTHER-KEY';
		$this->configure_ai();
		$this->assertSame( 'live', $this->asked( 'GET', $new_route )['data']['source'] );
	}

	/**
	 * Drop the model lists that are kept.
	 */
	private function forget_models() {
		foreach ( $this->keys as $provider => $key ) {
			delete_transient( "wedocs_ai_models_{$provider}_" . substr( md5( $key ), 0, 8 ) );
		}
	}

	public function test_models_of_an_unknown_provider() {
		$this->act_as( 'editor' );

		foreach ( [ '/wp/v2/docs/ai/models/other', '/wedocs/v1/ai/models/other' ] as $route ) {
			$result = $this->asked( 'GET', $route );

			$this->assertSame( [ 404, 'wedocs_ai_invalid_provider' ], [ $result['status'], $result['code'] ], $route );
		}
	}

	/**
	 * The writer and the models as every role. On purpose: the old routes
	 * answer a visitor with 403, the new ones with 401.
	 *
	 * @dataProvider data_roles
	 */
	public function test_who_may_use_the_writer( $role ) {
		$this->configure_ai();
		$this->provider_answers( $this->text_from( 'openai', 'x' ) );
		$this->act_as( $role );

		foreach (
			[
				[ $this->asked( 'POST', '/wp/v2/docs/ai/generate', [ 'prompt' => 'x' ] ), $this->asked( 'POST', '/wedocs/v1/ai/generate', [ 'prompt' => 'x' ] ) ],
				[ $this->asked( 'GET', '/wp/v2/docs/ai/models/openai' ), $this->asked( 'GET', '/wedocs/v1/ai/models/openai' ) ],
			] as list( $old, $new )
		) {
			$this->assertSame( 'guest' === $role ? 401 : $old['status'], $new['status'] );
			$this->assertSame( [ $old['code'], $old['sent'] ], [ $new['code'], $new['sent'] ] );
		}
	}

	/**
	 * The summary of a doc in every state, as every role.
	 *
	 * On purpose, for a reader who may not read the doc: the old routes answer
	 * 403 or 404, by the reason, and the new ones always 404. And the old route
	 * makes a summary of a doc below a private one, which the new one refuses.
	 *
	 * On purpose, for all: the new routes answer with the summary and whether
	 * there is one, where the old ones add `success`, `message` and `usage`.
	 *
	 * @dataProvider data_roles
	 */
	public function test_the_summary_of_a_doc_in_every_state( $role ) {
		$this->configure_ai();
		$this->provider_answers( $this->text_from( 'openai', '<p>Made</p><script>x</script>' ) );
		$this->make_docs_in_every_state();

		$is_editor = in_array( $role, [ 'editor', 'administrator' ], true );

		foreach ( $this->states as $state ) {
			$id        = $this->docs[ $state ];
			$old_route = "/wp/v2/docs/$id/ai-summary";
			$new_route = "/wedocs/v1/ai/summaries/$id";

			foreach (
				[
					'read, none'   => [ 'GET', '', [], '' ],
					'generate'     => [ 'POST', '/generate', [], '' ],
					'read'         => [ 'GET', '', [], 'STORED' ],
					'save'         => [ 'POST', '', [ 'summary' => '<p>ok</p><script>x</script><img src=x onerror=y>' ], 'STORED' ],
					'save nothing' => [ 'POST', '', [ 'summary' => '' ], 'STORED' ],
					'delete'       => [ 'DELETE', '', [], 'STORED' ],
				] as $name => list( $method, $path, $params, $stored )
			) {
				$results = [];

				foreach ( [ $old_route, $new_route ] as $route ) {
					delete_post_meta( $id, '_wedocs_ai_summary' );

					if ( $stored ) {
						update_post_meta( $id, '_wedocs_ai_summary', $stored );
					}

					// Two docs are generated by a reader with both routes, within the limit they share.
					$this->act_as( $role );
					$results[] = $this->asked( $method, $route . $path, $params ) + [ 'meta' => get_post_meta( $id, '_wedocs_ai_summary', true ) ];
				}

				list( $old, $new ) = $results;

				$where = "$name $state for $role";

				if ( 'CHILD' === $state && 'generate' === $name && ! $is_editor ) {
					$this->assertSame( [ 200, 404 ], [ $old['status'], $new['status'] ], $where );
					$this->assertSame( [ [], '' ], [ $new['sent'], $new['meta'] ], $where );
					continue;
				}

				$this->assertSame( [ $old['sent'], $old['meta'] ], [ $new['sent'], $new['meta'] ], $where );

				if ( ! $is_editor && 'GET' === $method || 'generate' === $name ) {
					$this->assertSame( 200 === $old['status'] ? 200 : 404, $new['status'], $where );
				} else {
					$this->assertSame( $old['status'], $new['status'], $where );
				}

				if ( 200 === $new['status'] ) {
					$this->assertSame( $new['meta'], $new['data']['summary'], $where );
					$this->assertSame( '' !== $new['meta'], $new['data']['exists'], $where );
					$this->assertSame( $old['data']['summary'] ?? $new['data']['summary'], $new['data']['summary'], $where );
				}
			}
		}
	}

	/**
	 * On purpose: a visitor's click on the old route pays again and replaces a
	 * summary an editor wrote. The new one gives the visitor what is there.
	 */
	public function test_a_reader_does_not_replace_a_stored_summary() {
		$this->configure_ai();
		$this->provider_answers( $this->text_from( 'openai', 'Made' ) );
		$this->make_doc( 'PUB' );

		foreach ( [ "/wp/v2/docs/{$this->docs['PUB']}/ai-summary/generate" => [ 1, 'Made' ], "/wedocs/v1/ai/summaries/{$this->docs['PUB']}/generate" => [ 0, 'By an editor' ] ] as $route => list( $calls, $stored ) ) {
			update_post_meta( $this->docs['PUB'], '_wedocs_ai_summary', 'By an editor' );

			$result = $this->asked( 'POST', $route );

			$this->assertSame( [ 200, $stored ], [ $result['status'], $result['data']['summary'] ], $route );
			$this->assertCount( $calls, $result['sent'], $route );
			$this->assertSame( $stored, get_post_meta( $this->docs['PUB'], '_wedocs_ai_summary', true ), $route );
		}
	}

	/**
	 * On purpose: the old route loses the backslashes of a summary.
	 */
	public function test_a_summary_keeps_its_backslashes() {
		$this->act_as( 'editor' );
		$this->make_doc( 'PUB' );

		$text = 'In C:\new "a" \\\\ é';

		$this->assertSame( $text, $this->asked( 'POST', '/wedocs/v1/ai/summaries/' . $this->docs['PUB'], [ 'summary' => $text ] )['data']['summary'] );
		$this->assertSame( $text, get_post_meta( $this->docs['PUB'], '_wedocs_ai_summary', true ) );
	}

	/**
	 * Eval 5: a listener cannot tell the two routes apart.
	 */
	public function test_the_hooks() {
		$this->configure_ai( 'google' );
		$this->provider_answers( $this->text_from( 'google', 'x' ) );
		$this->make_doc( 'PUB' );
		$this->act_as( 'editor' );
		rest_get_server();

		$fired  = [];
		$record = static function ( ...$args ) use ( &$fired ) {
			$fired[] = [ current_filter(), $args ];

			return $args[0];
		};

		add_filter( 'wedocs_ai_provider_configs', $record, 10, 5 );
		add_filter( 'wedocs_ai_google_thinking_budget', $record, 10, 5 );

		$id     = $this->docs['PUB'];
		$routes = [
			[ 'POST', '/wp/v2/docs/ai/generate', '/wedocs/v1/ai/generate', [ 'prompt' => 'x' ], 2 ],
			[ 'POST', '/wp/v2/docs/ai/generate', '/wedocs/v1/ai/generate', [ 'prompt' => 'x', 'model' => 'gemini-pro-latest' ], 2 ],
			[ 'POST', "/wp/v2/docs/$id/ai-summary/generate", "/wedocs/v1/ai/summaries/$id/generate", [], 2 ],
			[ 'GET', '/wp/v2/docs/ai/models/openai', '/wedocs/v1/ai/models/openai', [], 1 ],
		];

		foreach ( $routes as list( $method, $old_route, $new_route, $params, $count ) ) {
			$fired = [];
			$this->asked( $method, $old_route, $params );
			$old   = $fired;
			$fired = [];
			$this->asked( $method, $new_route, $params );

			$this->assertCount( $count, $old, $old_route );
			$this->assertSame( $old, $fired, $new_route );
		}
	}

	/**
	 * What a filter returns is used: the room to think, and the address of a proxy.
	 */
	public function test_the_filters_change_the_request() {
		$this->configure_ai( 'google' );
		$this->provider_answers( $this->text_from( 'google', 'x' ) );
		$this->act_as( 'editor' );

		add_filter(
			'wedocs_ai_google_thinking_budget',
			static function () {
				return -5;
			}
		);
		add_filter(
			'wedocs_ai_provider_configs',
			static function ( $configs ) {
				$configs['google']['endpoint'] = 'https://proxy.example.org/{model}';

				return $configs;
			}
		);

		$sent = $this->written_by_both( [ 'prompt' => 'x', 'model' => 'gemini-2.5-pro' ] )['sent'][0];

		$this->assertSame( 'https://proxy.example.org/gemini-2.5-pro?key=GOOGLE-KEY-3', $sent['url'] );
		$this->assertSame(
			[
				'maxOutputTokens' => 2000,
				'temperature'     => 0.7,
				'thinkingConfig'  => [ 'thinkingBudget' => 128 ],
			],
			json_decode( $sent['args']['body'], true )['generationConfig']
		);
	}

	/**
	 * Files to upload, and what both routes answer.
	 *
	 * With Pro, in a process of its own; see test_the_request_with_images().
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_uploads() {
		define( 'WEDOCS_PRO_VERSION', '0.0.0-tests' );
		add_filter( 'wedocs_is_pro_exists', '__return_true' );
		require_once __DIR__ . '/support/ai-mock-uploads.php';

		$fired = [];

		foreach ( [ 'wp_handle_upload_prefilter', 'wp_handle_upload', 'add_attachment', 'wp_generate_attachment_metadata' ] as $hook ) {
			add_filter(
				$hook,
				static function ( $value ) use ( &$fired, $hook ) {
					$fired[] = $hook;

					return $value;
				}
			);
		}

		$this->act_as( 'editor' );

		$cases = [
			'png'               => [ $this->picture( 'png', 700, 650 ), 'My shot.png', 200, '' ],
			'small jpeg'        => [ $this->picture( 'jpeg', 700, 10 ), 'a.JPG', 200, '' ],
			'webp'              => [ $this->picture( 'webp' ), 'a.webp', 200, '' ],
			'png named jpg'     => [ $this->picture( 'png' ), 'a.jpg', 200, '' ],
			'php named png'     => [ $this->temp_file( '<?php echo 1;' ), 'x.png', 400, 'type' ],
			'png named php'     => [ $this->picture( 'png' ), 'x.php', 400, 'type' ],
			'svg'               => [ $this->temp_file( '<svg xmlns="http://www.w3.org/2000/svg"><script>x</script></svg>' ), 'x.svg', 400, 'type' ],
			'svg named png'     => [ $this->temp_file( '<svg xmlns="http://www.w3.org/2000/svg"/>' ), 'x.png', 400, 'type' ],
			'gif'               => [ $this->picture( 'gif' ), 'x.gif', 400, 'type' ],
			'over 1 MB'         => [ $this->temp_file( file_get_contents( $this->picture( 'png' ) ) . str_repeat( 'x', 1024 * 1024 ) ), 'x.png', 400, 'wedocs_file_too_large' ],
			'10001 pixels wide' => [ $this->picture( 'png', 10001, 1 ), 'x.png', 400, 'wedocs_image_too_large' ],
		];

		foreach ( $cases as $name => list( $path, $file, $status, $code ) ) {
			$answers = [];

			foreach ( [ '/wp/v2/docs/ai/upload-image', '/wedocs/v1/ai/images' ] as $route ) {
				$copy   = $this->temp_file( file_get_contents( $path ) );
				$fired  = [];
				$before = $this->uploaded_files();
				$result = $this->upload( $route, $copy, $file );

				$this->assertSame( $status, $result['status'], "$name on $route " . $result['text'] );

				if ( 200 !== $status ) {
					$this->assertSame( $before, $this->uploaded_files(), "$name on $route" );
					// On purpose: two codes for one thing became one.
					$this->assertContains( $result['code'], 'type' === $code ? [ 'wedocs_file_type_mismatch', 'wedocs_invalid_file_type' ] : [ $code ], "$name on $route" );
					continue;
				}

				$id   = $result['data']['id'];
				$post = get_post( $id );

				$this->assertMatchesRegularExpression( '#/wedocs-ai-[0-9a-f]+\.\d+-(My-shot|a)(-1)?\.(png|jpe?g|webp)$#i', $result['data']['url'], $name );
				$this->assertSame( get_current_user_id(), (int) $post->post_author );
				$this->assertFileExists( get_attached_file( $id ) );

				$answers[] = [
					$result['data']['width'],
					$result['data']['height'],
					$result['data']['low_resolution'],
					$post->post_mime_type,
					$post->post_status,
					pathinfo( get_attached_file( $id ), PATHINFO_EXTENSION ),
					array_keys( wp_get_attachment_metadata( $id )['sizes'] ),
					$fired,
				];
			}

			if ( $answers ) {
				$this->assertSame( $answers[0], $answers[1], $name );
				$this->assertNotEmpty( $answers[1][7], $name );
			}
		}

		// On purpose: `attachment_id`, the same as `id`, is gone.
		$this->assertSame( [ 'id', 'url', 'width', 'height', 'low_resolution' ], array_keys( $this->upload( '/wedocs/v1/ai/images', $this->picture(), 'a.png' )['data'] ) );
	}
}
