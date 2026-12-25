<?php
/**
 * Base test case for the AI routes, old and new.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/class-wedocs-docs-api-testcase.php';

/**
 * AI providers that answer from the test, and never over the network.
 */
abstract class WeDocs_Ai_TestCase extends WeDocs_Docs_Api_TestCase {

	/**
	 * API keys of the test site, by provider. No answer of weDocs may hold one.
	 *
	 * @var string[]
	 */
	protected $keys = [
		'openai'    => 'sk-OPENAI-KEY-1',
		'anthropic' => 'sk-ANTHROPIC-KEY-2',
		'google'    => 'GOOGLE-KEY-3',
	];

	/**
	 * Requests that were about to leave, each with its url and args.
	 *
	 * @var array[]
	 */
	protected $http_calls = [];

	/**
	 * Requests that left without an answer from the test.
	 *
	 * @var string[]
	 */
	private $unanswered = [];

	/**
	 * What the providers answer: a list of answers used one by one, or one for all.
	 *
	 * @var array|WP_Error|null
	 */
	private $answer = null;

	/**
	 * Uploads folder of the test.
	 *
	 * @var string
	 */
	private $uploads = '';

	/**
	 * Files made by a test.
	 *
	 * @var string[]
	 */
	private $files = [];

	/**
	 * A site without settings, whose requests all end here.
	 */
	public function set_up() {
		parent::set_up();

		$this->http_calls = [];
		$this->unanswered = [];
		$this->answer     = null;

		delete_option( 'wedocs_settings' );
		add_filter( 'pre_http_request', [ $this, 'answer_http' ], PHP_INT_MAX, 3 );

		// Runs side by side share the uploads folder of the test site.
		$this->uploads = realpath( get_temp_dir() ) . '/wedocs-ai-uploads-' . wp_generate_password( 12, false );
		add_filter( 'upload_dir', [ $this, 'use_own_uploads_folder' ] );
	}

	/**
	 * Keep the uploads of a test apart.
	 */
	public function use_own_uploads_folder( $dirs ) {
		$dirs['path']    = $this->uploads . $dirs['subdir'];
		$dirs['basedir'] = $this->uploads;

		return $dirs;
	}

	/**
	 * The guard: a request no test has planned for fails the test.
	 *
	 * It cannot fail inside the filter, where the code under test may catch it.
	 */
	protected function assert_post_conditions() {
		$this->assertSame( [], $this->unanswered, 'A request left that the test does not answer.' );

		parent::assert_post_conditions();
	}

	/**
	 * Remove files and uploads.
	 */
	public function tear_down() {
		array_map( 'unlink', array_filter( $this->files, 'is_file' ) );

		if ( is_dir( $this->uploads ) ) {
			$this->rmdir( $this->uploads );
			$this->delete_folders( $this->uploads );
		}

		unset( $_FILES['image'] );

		parent::tear_down();
	}

	/**
	 * Answer in place of a provider.
	 */
	public function answer_http( $response, $args, $url ) {
		$this->http_calls[] = [
			'url'  => $url,
			'args' => $args,
		];

		if ( null === $this->answer ) {
			$this->unanswered[] = $url;

			return new WP_Error( 'http_blocked', 'No outbound HTTP in tests.' );
		}

		return $this->answer;
	}

	/**
	 * Set what every provider answers from now on.
	 *
	 * @param mixed $body   Body: an array is sent as JSON.
	 * @param int   $status HTTP status.
	 */
	protected function provider_answers( $body, $status = 200 ) {
		$this->answer = is_wp_error( $body ) ? $body : [
			'headers'  => [],
			'body'     => is_string( $body ) ? $body : wp_json_encode( $body ),
			'response' => [
				'code'    => $status,
				'message' => 'x',
			],
			'cookies'  => [],
			'filename' => null,
		];
	}

	/**
	 * A good answer, in the shape of a provider.
	 *
	 * @param string $provider  Provider.
	 * @param string $text      Generated text.
	 * @param bool   $truncated Whether the model ran out of length.
	 *
	 * @return array
	 */
	protected function text_from( $provider, $text, $truncated = false ) {
		$answers = [
			'openai'    => [
				'choices' => [
					[
						'message'       => [ 'content' => $text ],
						'finish_reason' => $truncated ? 'length' : 'stop',
					],
				],
				'usage'   => [ 'total_tokens' => 12 ],
			],
			'anthropic' => [
				'content'     => [ [ 'text' => $text ] ],
				'stop_reason' => $truncated ? 'max_tokens' : 'end_turn',
				'usage'       => [ 'output_tokens' => 12 ],
			],
			'google'    => [
				'candidates'    => [
					[
						'content'      => [
							'parts' => [
								[
									'text'    => 'THOUGHT',
									'thought' => true,
								],
								[ 'text' => $text ],
							],
						],
						'finishReason' => $truncated ? 'MAX_TOKENS' : 'STOP',
					],
				],
				'usageMetadata' => [ 'totalTokenCount' => 12 ],
			],
		];

		return $answers[ $provider ];
	}

	/**
	 * Set the site up with all three providers.
	 *
	 * @param string $provider Default provider.
	 * @param array  $ai       Changes to the `ai` settings.
	 */
	protected function configure_ai( $provider = 'openai', $ai = [] ) {
		$models    = [
			'openai'    => 'gpt-4o-mini',
			'anthropic' => 'claude-3-5-haiku-20241022',
			'google'    => 'gemini-2.5-flash',
		];
		$providers = [];

		foreach ( $this->keys as $id => $key ) {
			$providers[ $id ] = [
				'api_key'        => $key,
				'selected_model' => $models[ $id ],
			];
		}

		update_option(
			'wedocs_settings',
			[
				'ai' => $ai + [
					'default_provider' => $provider,
					'providers'        => $providers,
				],
			]
		);
	}

	/**
	 * Assert that a text names no API key.
	 *
	 * @param string $text Text.
	 */
	protected function assertNoKey( $text ) {
		foreach ( $this->keys as $key ) {
			$this->assertStringNotContainsString( $key, $text );
		}
	}

	/**
	 * Send a request and give what the client receives; the answer holds no key.
	 *
	 * @return array See rest_result().
	 */
	protected function ask( $method, $route, $params = [] ) {
		$result = $this->rest_result( $this->rest( $method, $route, $params ) );

		$this->assertNoKey( $result['text'] );

		return $result;
	}

	/**
	 * Write a picture to a temporary file.
	 *
	 * @param string $type   png, jpeg, webp or gif.
	 * @param int    $width  Width.
	 * @param int    $height Height.
	 *
	 * @return string Path.
	 */
	protected function picture( $type = 'png', $width = 20, $height = 10 ) {
		$image = imagecreatetruecolor( $width, $height );
		$path  = $this->temp_file( '' );

		( 'image' . $type )( $image, $path );

		return $path;
	}

	/**
	 * Write a temporary file.
	 *
	 * @param string $content Content.
	 *
	 * @return string Path.
	 */
	protected function temp_file( $content ) {
		$path          = tempnam( get_temp_dir(), 'wedocs-ai' );
		$this->files[] = $path;

		file_put_contents( $path, $content );

		return $path;
	}

	/**
	 * Upload a file to a route, as a browser form does.
	 *
	 * @param string $route Route.
	 * @param string $path  File, gone after a successful upload.
	 * @param string $name  Its name on the computer of the user.
	 * @param array  $file  Changes to the entry in $_FILES.
	 *
	 * @return array See rest_result().
	 */
	protected function upload( $route, $path, $name, $file = [] ) {
		$this->start_new_request();

		// The old route stores the file from here.
		$_FILES['image'] = $file + [
			'name'     => $name,
			'type'     => 'image/png',
			'tmp_name' => $path,
			'error'    => UPLOAD_ERR_OK,
			'size'     => is_file( $path ) ? filesize( $path ) : 0,
		];

		$request = new WP_REST_Request( 'POST', $route );
		$request->set_file_params( $_FILES );

		return $this->rest_result( rest_get_server()->dispatch( $request ) );
	}

	/**
	 * Put a picture into the media library.
	 *
	 * @param string $role  Role of the owner.
	 * @param string $type  See picture().
	 *
	 * @return int Attachment ID.
	 */
	protected function attachment_of( $role, $type = 'png' ) {
		$upload = wp_upload_bits( "picture-$role.$type", null, file_get_contents( $this->picture( $type ) ) );

		return self::factory()->attachment->create(
			[
				'file'           => $upload['file'],
				'post_mime_type' => "image/$type",
				'post_author'    => $this->user_id( $role ),
			]
		);
	}

	/**
	 * Every file in the uploads folder.
	 *
	 * @return string[]
	 */
	protected function uploaded_files() {
		return is_dir( $this->uploads ) ? array_filter( list_files( $this->uploads ), 'is_file' ) : [];
	}
}
