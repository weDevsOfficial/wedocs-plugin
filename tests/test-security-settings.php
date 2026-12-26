<?php
/**
 * Security of the settings as they are handled outside wedocs/v1.
 *
 * @package WeDocs
 */

/**
 * Invariant 37: no script data of a page holds the key of an AI provider.
 */
class WeDocs_Settings_Security_Test extends WeDocs_Security_TestCase {

	public function set_up() {
		parent::set_up();

		update_option(
			'wedocs_settings',
			[
				'ai' => [
					'default_provider' => 'openai',
					'providers'        => [
						'openai'    => [
							'api_key'        => 'sk-TESTKEY123',
							'api_secret'     => 'sk-TESTKEY123',
							'secret_key'     => 'sk-TESTKEY123',
							'access_token'   => 'sk-TESTKEY123',
							'selected_model' => 'gpt-4o',
						],
						'anthropic' => [ 'selected_model' => 'claude-3-opus-20240229' ],
					],
				],
			]
		);
	}

	public function tear_down() {
		$GLOBALS['wp_scripts'] = null;

		parent::tear_down();
	}

	public function test_ai_settings_for_scripts_say_only_whether_a_key_is_set() {
		$this->assertSame(
			[
				'openai'    => [
					'selected_model' => 'gpt-4o',
					'has_api_key'    => true,
				],
				'anthropic' => [
					'selected_model' => 'claude-3-opus-20240229',
					'has_api_key'    => false,
				],
			],
			wedocs_get_ai_settings_for_frontend()['providers']
		);
	}

	public function test_no_script_of_wedocs_carries_a_key() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		foreach ( [ 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$GLOBALS['wp_scripts'] = null;
			( new WeDevs\WeDocs\Assets() )->register();
			wedocs_get_container()->get( WeDevs\WeDocs\Admin\App::class )->enqueue( WeDevs\WeDocs\Admin\App::HOOK_SUFFIX );

			$data = '';

			foreach ( wp_scripts()->registered as $script ) {
				$data .= wp_json_encode( $script->extra );
			}

			// Both screens the inventory names: the block editor and the admin app.
			$this->assertStringContainsString( 'weDocsEditorVars', $data, $role );
			$this->assertStringContainsString( 'wedocsBoot', $data, $role );
			$this->assertStringContainsString( 'has_api_key', $data, $role );
			$this->assertStringNotContainsString( 'sk-TESTKEY123', $data, $role );
		}
	}
}
