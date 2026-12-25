<?php
/**
 * Base test case for the settings and housekeeping routes of wedocs/v1.
 *
 * @package WeDocs
 */

/**
 * Stored options in every shape, and a stand-in for weDocs Pro.
 */
abstract class WeDocs_Settings_Api_TestCase extends WeDocs_Security_TestCase {

	/**
	 * Values no response may hold.
	 *
	 * @var string[]
	 */
	protected $secret_values = [ 'sk-OPENAI-1', 'sk-ANTHROPIC-2', 'ai-pass-3', 'not-described-4' ];

	/**
	 * Addresses asked over HTTP. None is really asked.
	 *
	 * @var string[]
	 */
	protected $http_calls = [];

	/**
	 * What the promotion file answers: a body, or an error.
	 *
	 * @var string|WP_Error
	 */
	protected $promotion_file = '[]';

	public function set_up() {
		parent::set_up();

		$this->http_calls = [];

		delete_option( 'wedocs_settings' );
		delete_transient( WEDOCS_PROMO_KEY );
		add_filter( 'pre_http_request', [ $this, 'answer_http' ], 10, 3 );
	}

	/**
	 * Answer in place of another server.
	 */
	public function answer_http( $response, $args, $url ) {
		$this->http_calls[] = $url;

		return is_wp_error( $this->promotion_file ) ? $this->promotion_file : [
			'headers'  => [],
			'body'     => $this->promotion_file,
			'response' => [
				'code'    => 200,
				'message' => 'OK',
			],
			'cookies'  => [],
			'filename' => null,
		];
	}

	/**
	 * A site that uses free and Pro, with a key of a version to come.
	 *
	 * @return array
	 */
	protected function stored_by_pro_site() {
		return [
			'general'      => [
				'docs_home'          => '12',
				'email'              => 'off',
				'email_to'           => 'docs@example.org',
				'print'              => 'on',
				'docs_url_structure' => 'after_doc',
				'later'              => [ 'deep' => 1 ],
			],
			'ai'           => [
				'default_provider' => 'anthropic',
				'providers'        => [
					'openai'    => [
						'api_key'        => 'sk-OPENAI-1',
						'selected_model' => 'gpt-4o-mini',
						'models'         => [ 'gpt-4o', 'gpt-4o-mini' ],
					],
					'anthropic' => [
						'api_key'        => 'sk-ANTHROPIC-2',
						'selected_model' => 'claude-from-the-live-list',
					],
				],
				'image_analysis'   => [
					'enabled'  => true,
					'max_size' => 2048,
				],
			],
			'permission'   => [
				'role_wise_permission' => [ 'administrator', 'author' ],
				'global_permission'    => [ 'administrator', 'editor' ],
			],
			'assistant'    => [ 'message' => [ 'turnstile_site_key' => 'not-described-4' ] ],
			'integrate_ai' => [ 'ai_password' => 'ai-pass-3' ],
			'later'        => [ 'x' => 'y' ],
		];
	}

	/**
	 * Save through the new route.
	 *
	 * @param array $values Values by key.
	 *
	 * @return array See rest_result().
	 */
	protected function save( $values ) {
		return $this->rest_result( $this->rest( 'POST', '/wedocs/v1/settings', [ 'values' => $values ] ) );
	}

	/**
	 * What the new route gives now.
	 *
	 * @return array
	 */
	protected function read() {
		$result = $this->rest_result( $this->rest( 'GET', '/wedocs/v1/settings' ) );

		$this->assertSame( 200, $result['status'], $result['text'] );

		return $result['data'];
	}

	/**
	 * Assert that a response names no secret.
	 *
	 * @param string $text JSON of the response.
	 */
	protected function assertNoSecret( $text ) {
		foreach ( $this->secret_values as $secret ) {
			$this->assertStringNotContainsString( $secret, $text );
		}
	}

	/**
	 * Describe Pro's permission settings, as Pro can do with the filter.
	 *
	 * @param string $panel Group to put them in.
	 */
	protected function describe_permissions( $panel = 'permission' ) {
		add_filter(
			'wedocs_settings_groups',
			static function ( $groups ) use ( $panel ) {
				$groups[ $panel ]['fields']['permission.role_wise_permission'] = [
					'type'    => 'roles',
					'label'   => 'Who can manage weDocs Settings?',
					'schema'  => [
						'type'  => 'array',
						'items' => [ 'type' => 'string' ],
					],
					'default' => [],
				];

				return $groups;
			}
		);
	}

	/**
	 * Load the function weDocs Pro checks its settings roles with.
	 *
	 * A function cannot be taken out of a PHP process again, so every test that
	 * calls this runs in a process of its own.
	 *
	 * @param bool $running Whether Pro has booted too.
	 */
	protected function load_pro( $running ) {
		require_once __DIR__ . '/fake-pro-settings-access.php';

		if ( $running ) {
			add_filter( 'wedocs_is_pro_exists', '__return_true' );
		}
	}
}
