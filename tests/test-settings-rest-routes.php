<?php
/**
 * What wedocs/v1/settings takes, stores and gives.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-settings-api-testcase.php';

/**
 * Input, stored shapes, secrets and hooks.
 */
class WeDocs_Settings_Rest_Routes_Test extends WeDocs_Settings_Api_TestCase {

	/**
	 * Values of a site whose settings were never saved.
	 *
	 * @var array
	 */
	private $defaults = [
		'general.docs_home'                     => 0,
		'general.email'                         => 'on',
		'general.email_to'                      => '',
		'general.enable_search'                 => 'on',
		'general.helpful'                       => 'on',
		'general.comments'                      => 'off',
		'general.print'                         => 'on',
		'general.markdown'                      => 'on',
		'general.show_faq'                      => 'off',
		'general.single_doc_template'           => '',
		'templates.home'                        => 'cards',
		'templates.show_heading'                => 'on',
		'templates.heading'                     => '',
		'templates.popular'                     => 'on',
		'templates.pattern'                     => 'on',
		'templates.trending'                    => 'off',
		'templates.recent'                      => 'off',
		'templates.products'                    => 'on',
		'templates.dark_topics'                 => 'off',
		'templates.categories'                  => 'off',
		'templates.columns'                     => 3,
		'templates.icons'                       => 'on',
		'templates.text'                        => 'on',
		'templates.count'                       => 'on',
		'templates.new_tab'                     => 'off',
		'templates.article'                     => 'classic',
		'templates.resize'                      => 'off',
		'templates.width'                       => 'full',
		'templates.max_width'                   => 1440,
		'templates.page_title'                  => 'on',
		'templates.site_header'                 => 'on',
		'templates.site_footer'                 => 'on',
		'templates.theme_color'                 => 'off',
		'ai.default_provider'                   => 'openai',
		'ai.providers.openai.selected_model'    => 'gpt-4o',
		'ai.providers.anthropic.selected_model' => 'claude-opus-4-5-20251101',
		'ai.providers.google.selected_model'    => 'gemini-2.5-flash',
	];

	public function set_up() {
		parent::set_up();

		$this->act_as( 'administrator' );
	}

	public function test_never_saved_settings_give_the_defaults() {
		$settings = $this->read();

		$this->assertSame( $this->defaults, $settings['values'] );
		$this->assertSame(
			[
				'ai.providers.openai.api_key'    => false,
				'ai.providers.anthropic.api_key' => false,
				'ai.providers.google.api_key'    => false,
			],
			$settings['secrets']
		);
		$this->assertFalse( get_option( 'wedocs_settings' ), 'Reading stores nothing.' );

		// The defaults are the ones the templates fall back to.
		foreach ( [ 'email' => 'on', 'helpful' => 'on', 'print' => 'on', 'enable_search' => 'on', 'comments' => 'off', 'show_faq' => 'off' ] as $key => $fallback ) {
			$this->assertSame( wedocs_get_general_settings( $key, $fallback ), $settings['values'][ "general.$key" ], $key );
		}
	}

	/**
	 * Stored options in the shapes that exist, and values that differ from the defaults.
	 */
	public function data_shapes() {
		return [
			'empty text'                     => [ '', [] ],
			'empty array'                    => [ [], [] ],
			'flat, before 2.0'               => [
				[ 'print' => 'off', 'email' => 'off', 'helpful' => 'off', 'comments' => 'on', 'email_to' => 'a@b.org', 'docs_home' => '7' ],
				[ 'general.print' => 'off', 'general.email' => 'off', 'general.helpful' => 'off', 'general.comments' => 'on', 'general.email_to' => 'a@b.org', 'general.docs_home' => 7 ],
			],
			'flat and nested: nested wins'   => [
				[ 'print' => 'on', 'email' => 'off', 'general' => [ 'print' => 'off', 'email' => '' ] ],
				[ 'general.print' => 'off', 'general.email' => 'off' ],
			],
			'nested, a few keys'             => [ [ 'general' => [ 'show_faq' => 'on' ] ], [ 'general.show_faq' => 'on' ] ],
			'nested, group is no array'      => [ [ 'general' => '', 'ai' => 'x' ], [] ],
			'values that make no sense'      => [ [ 'general' => [ 'print' => [ 'on' ], 'docs_home' => 'x', 'email' => null ], 'ai' => [ 'providers' => '' ] ], [] ],
			'template flag before 2.2.7'     => [ [ 'general' => [ 'use_legacy_template' => 'on' ] ], [ 'general.single_doc_template' => 'legacy' ] ],
			'template flag off'              => [ [ 'general' => [ 'use_legacy_template' => 'off' ] ], [ 'general.single_doc_template' => 'block' ] ],
			'template chosen beside the flag' => [ [ 'general' => [ 'use_legacy_template' => 'off', 'single_doc_template' => 'elementor' ] ], [ 'general.single_doc_template' => 'elementor' ] ],
			'a model of the live list'       => [ [ 'ai' => [ 'providers' => [ 'google' => [ 'selected_model' => 'gemini-9' ] ] ] ], [ 'ai.providers.google.selected_model' => 'gemini-9' ] ],
		];
	}

	/**
	 * @dataProvider data_shapes
	 */
	public function test_every_stored_shape_is_read( $stored, $differs ) {
		update_option( 'wedocs_settings', $stored );

		$this->assertSame( array_replace( $this->defaults, $differs ), $this->read()['values'] );
		$this->assertSame( $stored, get_option( 'wedocs_settings' ) );
	}

	/**
	 * @dataProvider data_shapes
	 */
	public function test_every_stored_shape_can_be_saved_over( $stored, $differs ) {
		update_option( 'wedocs_settings', $stored );

		$result = $this->save( [ 'general.helpful' => 'off', 'ai.default_provider' => 'google' ] );

		$this->assertSame( 200, $result['status'], $result['text'] );
		$this->assertSame(
			array_replace( $this->defaults, $differs, [ 'general.helpful' => 'off', 'ai.default_provider' => 'google' ] ),
			$this->read()['values']
		);
		$this->assertSame( 'off', wedocs_get_general_settings( 'helpful', 'on' ) );
	}

	public function test_a_save_changes_the_keys_it_names_and_no_other() {
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );

		$result = $this->save( [ 'general.print' => 'off' ] );

		$expected                     = $this->stored_by_pro_site();
		$expected['general']['print'] = 'off';

		$this->assertSame( 200, $result['status'] );
		$this->assertSame( $expected, get_option( 'wedocs_settings' ) );

		$this->save( [ 'ai.providers.openai.selected_model' => 'gpt-4' ] );
		$expected['ai']['providers']['openai']['selected_model'] = 'gpt-4';

		$this->assertSame( $expected, get_option( 'wedocs_settings' ) );
	}

	/**
	 * A flat key stops counting for the templates once the group has a value, but
	 * not when that value is empty.
	 */
	public function test_a_flat_setting_can_be_emptied() {
		update_option( 'wedocs_settings', [ 'email_to' => 'old@b.org', 'docs_home' => 5, 'print' => 'off', 'later' => 1 ] );

		$this->assertSame( 200, $this->save( [ 'general.email_to' => '', 'general.docs_home' => 0 ] )['status'] );

		$this->assertSame( 'fallback', wedocs_get_general_settings( 'email_to', 'fallback' ) );
		$this->assertSame( 'off', wedocs_get_general_settings( 'print', 'on' ) );
		$this->assertSame( 1, get_option( 'wedocs_settings' )['later'] );
		$values = $this->read()['values'];
		$this->assertSame( [ '', 0, 'off' ], [ $values['general.email_to'], $values['general.docs_home'], $values['general.print'] ] );
	}

	public function test_the_template_setting_suggests_what_suits_the_theme() {
		$advice = function () {
			foreach ( $this->read()['groups'] as $group ) {
				foreach ( $group['fields'] as $field ) {
					if ( 'general.single_doc_template' === $field['key'] ) {
						return array_map( static fn( $one ) => $one['set'] ?? 'link', (array) $field['advice'] );
					}
				}
			}
		};
		$theme  = get_stylesheet();

		$this->assertSame( wp_is_block_theme() ? [ 'legacy' => 'block', 'block' => 'link' ] : [ 'block' => 'legacy' ], $advice() );

		if ( function_exists( 'register_block_template' ) && wp_get_theme( 'twentytwentyfive' )->exists() ) {
			switch_theme( 'twentytwentyfive' );
			$this->assertSame( [ 'legacy' => 'block', 'block' => 'link' ], $advice() );
			switch_theme( $theme );
		}
	}

	public function test_the_old_template_flag_follows_the_template() {
		foreach ( [ 'legacy' => 'on', 'block' => 'off', 'elementor' => 'off' ] as $template => $flag ) {
			$this->save( [ 'general.single_doc_template' => $template ] );

			$this->assertSame( $flag, get_option( 'wedocs_settings' )['general']['use_legacy_template'], $template );
		}

		// Automatic: the flag would still decide if it stayed.
		$this->save( [ 'general.single_doc_template' => '' ] );
		$this->assertArrayNotHasKey( 'use_legacy_template', get_option( 'wedocs_settings' )['general'] );
		$this->assertSame( '', $this->read()['values']['general.single_doc_template'] );
	}

	public function test_a_secret_never_leaves_the_server() {
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );

		$read = $this->rest_result( $this->rest( 'GET', '/wedocs/v1/settings' ) );
		$save = $this->save( [ 'ai.providers.google.api_key' => 'sk-GOOGLE-5' ] );

		foreach ( [ $read, $save ] as $result ) {
			$this->assertNoSecret( $result['text'] );
			$this->assertStringNotContainsString( 'sk-GOOGLE-5', $result['text'] );
			$this->assertSame( [], preg_grep( '/api_key/', array_keys( $result['data']['values'] ) ) );
		}

		$this->assertSame(
			[
				'ai.providers.openai.api_key'    => true,
				'ai.providers.anthropic.api_key' => true,
				'ai.providers.google.api_key'    => false,
			],
			$read['data']['secrets']
		);
		$this->assertTrue( $save['data']['secrets']['ai.providers.google.api_key'] );
		$this->assertSame( 'sk-GOOGLE-5', get_option( 'wedocs_settings' )['ai']['providers']['google']['api_key'] );

		// Nor in a refusal of the key itself.
		$refused = $this->save( [ 'ai.providers.google.api_key' => 'sk-GOOGLE-5' . str_repeat( 'x', 600 ) ] );
		$this->assertSame( 400, $refused['status'] );
		$this->assertStringNotContainsString( 'sk-GOOGLE-5', $refused['text'] );
	}

	public function test_a_secret_goes_only_when_it_is_sent_as_null() {
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );

		foreach ( [ [ 'ai.default_provider' => 'openai' ], [ 'ai.providers.openai.api_key' => '' ], [ 'ai.providers.openai.api_key' => "  \n" ] ] as $values ) {
			$result = $this->save( $values );

			$this->assertSame( 200, $result['status'] );
			$this->assertTrue( $result['data']['secrets']['ai.providers.openai.api_key'] );
			$this->assertSame( 'sk-OPENAI-1', get_option( 'wedocs_settings' )['ai']['providers']['openai']['api_key'] );
		}

		$result = $this->save( [ 'ai.providers.openai.api_key' => null ] );

		$this->assertSame( 200, $result['status'] );
		$this->assertFalse( $result['data']['secrets']['ai.providers.openai.api_key'] );
		$this->assertTrue( $result['data']['secrets']['ai.providers.anthropic.api_key'] );
		$this->assertEmpty( get_option( 'wedocs_settings' )['ai']['providers']['openai']['api_key'] );
	}

	/**
	 * The AI features refuse to work without a stored model, and the panel shows
	 * the default as if it were chosen.
	 */
	public function test_the_first_key_of_a_provider_brings_its_model() {
		$this->save( [ 'ai.providers.openai.api_key' => ' sk-new ' ] );
		$this->assertSame(
			[ 'api_key' => 'sk-new', 'selected_model' => 'gpt-4o' ],
			get_option( 'wedocs_settings' )['ai']['providers']['openai']
		);

		$this->save( [ 'ai.providers.openai.selected_model' => 'gpt-4' ] );
		$this->save( [ 'ai.providers.openai.api_key' => 'sk-newer' ] );
		$this->assertSame( 'gpt-4', get_option( 'wedocs_settings' )['ai']['providers']['openai']['selected_model'] );

		$this->save( [ 'ai.providers.google.api_key' => 'k', 'ai.providers.google.selected_model' => 'gemini-x' ] );
		$this->assertSame( 'gemini-x', get_option( 'wedocs_settings' )['ai']['providers']['google']['selected_model'] );

		$this->save( [ 'ai.providers.anthropic.api_key' => null ] );
		$this->assertSame( [ 'api_key' => '' ], get_option( 'wedocs_settings' )['ai']['providers']['anthropic'] );
	}

	/**
	 * Eval 9.
	 */
	public function data_bad_input() {
		$values = [
			'unknown setting'                => [ 'general.nothing' => 'on' ],
			'a whole group'                  => [ 'general' => [ 'print' => 'off' ] ],
			'setting of Pro, not described'  => [ 'permission.role_wise_permission' => [ 'editor' ] ],
			'stored secret, not described'   => [ 'integrate_ai.ai_password' => 'x' ],
			'outside the set'                => [ 'general.print' => 'maybe' ],
			'boolean for on or off'          => [ 'general.print' => true ],
			'list for a text'                => [ 'general.print' => [ 'on' ] ],
			'null for a setting, no secret'  => [ 'general.print' => null ],
			'text for a page'                => [ 'general.docs_home' => 'home' ],
			'page -1'                        => [ 'general.docs_home' => -1 ],
			'page that does not exist'       => [ 'general.docs_home' => 99999999 ],
			'list for a page'                => [ 'general.docs_home' => [ 1 ] ],
			'no e-mail address'              => [ 'general.email_to' => 'nobody' ],
			'one bad e-mail address of two'  => [ 'general.email_to' => 'a@b.org, nobody' ],
			'header in an e-mail address'    => [ 'general.email_to' => "a@b.org\nBcc: c@d.org" ],
			'e-mail address too long'        => [ 'general.email_to' => str_repeat( 'a', 500 ) . '@b.org' ],
			'unknown provider'               => [ 'ai.default_provider' => 'evil' ],
			'key of an unknown provider'     => [ 'ai.providers.evil.api_key' => 'x' ],
			'list for a key'                 => [ 'ai.providers.openai.api_key' => [ 'x' ] ],
			'number for a key'               => [ 'ai.providers.openai.api_key' => 5 ],
			'key too long'                   => [ 'ai.providers.openai.api_key' => str_repeat( 'x', 501 ) ],
			'empty model'                    => [ 'ai.providers.openai.selected_model' => '' ],
			'model too long'                 => [ 'ai.providers.openai.selected_model' => str_repeat( 'x', 201 ) ],
			'template that does not exist'   => [ 'general.single_doc_template' => '../wp-config' ],
			'one bad value beside a good'    => [ 'general.email' => 'off', 'general.print' => 'maybe' ],
			'image size, a setting for Pro'  => [ 'ai.image_analysis.max_size' => 500 ],
		];
		$cases  = [
			'nothing'           => [ [] ],
			'no values'         => [ [ 'values' => [] ] ],
			'values is a text'  => [ [ 'values' => 'x' ] ],
			'values is a list'  => [ [ 'values' => [ 'a', 'b' ] ] ],
			'values is null'    => [ [ 'values' => null ] ],
		];

		foreach ( $values as $name => $value ) {
			$cases[ $name ] = [ [ 'values' => $value ] ];
		}

		return $cases;
	}

	/**
	 * @dataProvider data_bad_input
	 */
	public function test_bad_input_is_refused_and_changes_nothing( $params ) {
		$stored = $this->stored_by_pro_site();
		update_option( 'wedocs_settings', $stored );

		$result = $this->rest_result( $this->rest( 'POST', '/wedocs/v1/settings', $params ) );

		$this->assertSame( 400, $result['status'], $result['text'] );
		$this->assertNotSame( '', $result['code'] );
		$this->assertSame( $stored, get_option( 'wedocs_settings' ) );
		$this->assertNoSecret( $result['text'] );
	}

	public function test_a_refused_value_is_named() {
		$result = $this->save( [ 'general.email_to' => 'nobody' ] );

		$this->assertSame( 'wedocs_invalid_email', $result['code'] );
		$this->assertSame( [ 'general.email_to' => 'Enter a valid email address.' ], $result['data']['data']['params'] );
	}

	public function test_good_input_is_cleaned() {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );

		$result = $this->save(
			[
				'general.docs_home'                  => (string) $page,
				'general.email_to'                   => ' a@b.org ,c@d.org, ',
				'ai.providers.openai.selected_model' => 'gpt<script>x</script>-9',
			]
		);

		$this->assertSame( 200, $result['status'], $result['text'] );
		$this->assertSame( $page, $result['data']['values']['general.docs_home'] );
		$this->assertSame( 'a@b.org, c@d.org', $result['data']['values']['general.email_to'] );
		$this->assertSame( 'gpt-9', $result['data']['values']['ai.providers.openai.selected_model'] );
	}

	/**
	 * Eval 5: the hooks of the old route, once each and in its order.
	 */
	public function test_a_save_fires_the_hooks_of_the_old_route_once() {
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );

		$calls = [];

		add_filter(
			'wedocs_settings_data',
			static function ( ...$args ) use ( &$calls ) {
				$calls[] = [ 'data', $args ];

				$args[0]['general']['docs_url_structure'] = 'before_doc';

				return $args[0];
			},
			10,
			5
		);
		add_filter(
			'wedocs_settings_data_rest_response',
			static function ( ...$args ) use ( &$calls ) {
				$calls[] = [ 'response', $args ];

				$args[0]['general']['email_to'] = 'from-the-filter@b.org';

				return $args[0];
			},
			10,
			5
		);
		add_action(
			'wedocs_settings_data_updated',
			static function ( ...$args ) use ( &$calls ) {
				$calls[] = [ 'updated', $args ];
			},
			10,
			5
		);

		$result = $this->save( [ 'general.print' => 'off' ] );

		$sent             = [ 'general' => $this->stored_by_pro_site()['general'] ];
		$sent['general']['print'] = 'off';

		$saved                                  = $this->stored_by_pro_site();
		$saved['general']['print']              = 'off';
		$saved['general']['docs_url_structure'] = 'before_doc';

		$this->assertSame(
			[
				[ 'data', [ $sent ] ],
				[ 'response', [ $saved, $sent ] ],
				[ 'updated', [ $saved ] ],
			],
			$calls
		);
		$this->assertSame( $saved, get_option( 'wedocs_settings' ) );
		$this->assertSame( 'from-the-filter@b.org', $result['data']['values']['general.email_to'] );
	}

	public function test_a_save_that_did_not_reach_the_database_says_so() {
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );
		add_filter(
			'pre_update_option_wedocs_settings',
			static function ( $value, $old ) {
				return $old;
			},
			10,
			2
		);

		$result = $this->save( [ 'general.print' => 'off' ] );

		$this->assertSame( [ 500, 'wedocs_settings_not_saved' ], [ $result['status'], $result['code'] ] );
		$this->assertSame( 0, did_action( 'wedocs_settings_data_updated' ) );
	}

	/**
	 * This request has read the settings, then another one saves, then this one does.
	 */
	public function test_a_save_keeps_what_another_request_saved_meanwhile() {
		global $wpdb;

		update_option( 'wedocs_settings', [ 'general' => [ 'print' => 'on', 'helpful' => 'on' ] ] );
		$this->read();

		// Past the cache of this request, as the other one is.
		$wpdb->update( $wpdb->options, [ 'option_value' => serialize( [ 'general' => [ 'print' => 'off', 'helpful' => 'on' ] ] ) ], [ 'option_name' => 'wedocs_settings' ] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize

		$this->assertSame( 200, $this->save( [ 'general.helpful' => 'off' ] )['status'] );

		$general = get_option( 'wedocs_settings' )['general'];
		$this->assertSame( [ 'off', 'off' ], [ $general['print'], $general['helpful'] ] );
	}

	/**
	 * While somebody else saves, a save waits, and says so when that takes too long.
	 */
	public function test_a_save_waits_for_another_one() {
		global $wpdb;

		$other = new mysqli();
		list( $host, $port, $socket ) = $wpdb->parse_db_host( DB_HOST );
		$other->real_connect( $host, DB_USER, DB_PASSWORD, null, (int) $port, $socket );

		$lock = 'wedocs_' . md5( DB_NAME . $wpdb->prefix );
		$other->query( "SELECT GET_LOCK( '$lock', 0 )" );

		$busy = $this->save( [ 'general.print' => 'off' ] );
		$this->assertSame( [ 503, 'wedocs_settings_busy' ], [ $busy['status'], $busy['code'] ] );
		$this->assertFalse( get_option( 'wedocs_settings' ) );

		$other->close();
		$this->assertSame( 200, $this->save( [ 'general.print' => 'off' ] )['status'] );
		$this->assertSame( '1', $wpdb->get_var( $wpdb->prepare( 'SELECT IS_FREE_LOCK( %s )', $lock ) ), 'The lock is given back.' );
	}

	public function test_saving_what_is_stored_already_is_no_error() {
		$this->assertSame( 200, $this->save( [ 'general.print' => 'off' ] )['status'] );
		$this->assertSame( 200, $this->save( [ 'general.print' => 'off' ] )['status'] );
	}

	/**
	 * A panel of Pro: described with the filter, then read, checked, cleaned and
	 * stored like one of weDocs.
	 */
	public function test_a_group_added_with_the_filter_is_read_and_saved() {
		update_option( 'wedocs_settings', $this->stored_by_pro_site() );
		add_filter(
			'wedocs_settings_groups',
			static function ( $groups ) {
				$groups['general']['fields']['general.docs_url_structure'] = [
					'schema' => [
						'type' => 'string',
						'enum' => [ 'before_doc', 'after_doc' ],
					],
				];
				$groups['widget'] = [
					'label'  => 'Widget',
					'fields' => [
						'assistant.preference.colors'          => [
							'type'    => 'colors',
							'schema'  => [
								'type'                 => 'object',
								'additionalProperties' => [ 'type' => [ 'string', 'integer' ] ],
							],
							'default' => [ 'bg' => '#fff' ],
						],
						'assistant.message.turnstile_site_key' => [ 'type' => 'secret' ],
					],
				];

				return $groups;
			}
		);

		$read = $this->read();

		$this->assertSame( [ 'general', 'templates', 'ai', 'widget' ], array_column( $read['groups'], 'id' ) );
		$this->assertSame( 'after_doc', $read['values']['general.docs_url_structure'] );
		$this->assertSame( [ 'bg' => '#fff' ], $read['values']['assistant.preference.colors'] );
		$this->assertTrue( $read['secrets']['assistant.message.turnstile_site_key'] );
		$this->assertNoSecret( wp_json_encode( $read ) );

		$this->assertSame( 400, $this->save( [ 'general.docs_url_structure' => 'x' ] )['status'] );
		$this->assertSame( 200, $this->save( [ 'assistant.preference.colors' => [ 'bg' => '<b>#000</b>', 'size' => 4 ] ] )['status'] );

		$assistant = get_option( 'wedocs_settings' )['assistant'];

		$this->assertSame( [ 'bg' => '#000', 'size' => 4 ], $assistant['preference']['colors'] );
		$this->assertSame( 'not-described-4', $assistant['message']['turnstile_site_key'] );
	}

	/**
	 * A value that is stored in another shape than the app works with, and what a
	 * field can tell the app beside the usual.
	 */
	public function test_a_field_can_be_stored_in_a_shape_of_its_own() {
		add_filter(
			'wedocs_settings_groups',
			static function ( $groups ) {
				$groups['look'] = [
					'fields' => [
						'layout.size' => [
							'schema'   => [ 'type' => 'integer' ],
							'default'  => 5,
							'read'     => static function ( $stored ) {
								return is_array( $stored ) ? $stored['px'] : null;
							},
							'sanitize' => static function ( $size ) {
								return [ 'px' => $size ];
							},
							'section'  => 'Size',
							'show_if'  => [ 'general.print' => [ 'on' ] ],
							'unknown'  => 'stays here',
						],
					],
				];

				return $groups;
			}
		);

		$settings = $this->read();
		$group    = end( $settings['groups'] );

		$this->assertSame( [ 'Size', [ 'general.print' => [ 'on' ] ] ], [ $group['fields'][0]['section'], $group['fields'][0]['show_if'] ] );
		$this->assertSame( [], array_intersect( [ 'read', 'sanitize', 'unknown', 'sets' ], array_keys( $group['fields'][0] ) ) );
		$this->assertSame( 5, $settings['values']['layout.size'] );

		$saved = $this->save( [ 'layout.size' => 8 ] );

		$this->assertSame( 8, $saved['data']['values']['layout.size'] );
		$this->assertSame( [ 'px' => 8 ], get_option( 'wedocs_settings' )['layout']['size'] );

		update_option( 'wedocs_settings', [ 'layout' => [ 'size' => [ 'px' => 'big' ] ] ] );
		$this->assertSame( 5, $this->read()['values']['layout.size'], 'What does not fit after reading counts as not saved.' );
	}

	public function test_image_settings_are_there_while_pro_runs() {
		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$this->assertSame( [ false, 1024 ], [ $this->read()['values']['ai.image_analysis.enabled'], $this->read()['values']['ai.image_analysis.max_size'] ] );

		foreach ( [ 99, 5121, 'big' ] as $size ) {
			$this->assertSame( 400, $this->save( [ 'ai.image_analysis.max_size' => $size ] )['status'], $size );
		}

		$on = [ 'ai.image_analysis.max_size' => 5120, 'ai.image_analysis.enabled' => true ];
		$this->assertSame( 400, $this->save( $on )['status'], 'No provider has a key.' );
		$this->assertFalse( get_option( 'wedocs_settings' ) );

		$this->save( [ 'ai.providers.openai.api_key' => 'KEY' ] );
		$this->assertSame( 200, $this->save( $on )['status'] );
		$this->assertSame( [ 'max_size' => 5120, 'enabled' => true ], get_option( 'wedocs_settings' )['ai']['image_analysis'] );
	}

	/**
	 * Only the key and the model of the chosen provider show, and only a stored key can be tested.
	 */
	public function test_ai_fields_belong_to_their_provider() {
		update_option( 'wedocs_settings', [ 'ai' => [ 'providers' => [ 'google' => [ 'api_key' => 'sk-GOOGLE-1' ] ] ] ] );

		$fields = array_column( array_merge( ...array_column( $this->read()['groups'], 'fields' ) ), null, 'key' );

		foreach ( [ 'openai', 'anthropic', 'google' ] as $id ) {
			foreach ( [ 'api_key', 'selected_model' ] as $name ) {
				$field = $fields[ "ai.providers.$id.$name" ];

				$this->assertSame( [ 'ai.default_provider' => [ $id ] ], $field['show_if'], $field['key'] );
				$this->assertSame( 'google' === $id ? $id : null, $field['source'] ?? null, $field['key'] );
			}

			$this->assertStringStartsWith( 'https://', $fields[ "ai.providers.$id.api_key" ]['link'] );
		}

		$this->assertStringNotContainsString( 'sk-GOOGLE-1', wp_json_encode( $this->read() ) );
	}

	/**
	 * What the app draws a panel from.
	 */
	public function test_every_field_is_described() {
		foreach ( $this->read()['groups'] as $group ) {
			$this->assertSame( [ 'id', 'label', 'description', 'fields' ], array_keys( $group ) );

			foreach ( $group['fields'] as $field ) {
				$this->assertSame( [ 'key', 'type', 'label', 'description', 'schema', 'default', 'choices', 'readonly' ], array_slice( array_keys( $field ), 0, 8 ) );
				$this->assertContains( $field['type'], [ 'switch', 'select', 'text', 'number', 'page', 'providers', 'secret', 'template' ], $field['key'] );
				$this->assertNotSame( $field['key'], $field['label'] );
				$this->assertSame( in_array( $field['type'], [ 'providers', 'select', 'template' ], true ), [] !== $field['choices'], $field['key'] );
				$this->assertFalse( $field['readonly'] );

				if ( 'secret' !== $field['type'] ) {
					$this->assertTrue( rest_validate_value_from_schema( $field['default'], $field['schema'] ), $field['key'] );
				}

				if ( [] !== $field['choices'] && isset( $field['schema']['enum'] ) ) {
					$this->assertSame( $field['schema']['enum'], array_column( $field['choices'], 'value' ), $field['key'] );
				}
			}
		}
	}
}
