<?php
/**
 * Texts of the files a script loads later.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Core\Localization;

/**
 * A plugin in a temporary folder with a script, a screen it loads later, and a
 * German translation of each.
 */
class WeDocs_Localization_Test extends WP_UnitTestCase {

	/**
	 * Folder of the plugin.
	 *
	 * @var string
	 */
	private $path = '';

	/**
	 * Write the files and be on a German site.
	 */
	public function set_up() {
		parent::set_up();

		$this->path = get_temp_dir() . 'wedocs-texts-' . wp_generate_password( 12, false );
		wp_mkdir_p( $this->path . '/dist' );
		wp_mkdir_p( $this->path . '/languages' );

		$texts = [
			'app.js'      => [ 'Docs' => 'Dokumente' ],
			'app-lazy.js' => [ 'Settings' => 'Einstellungen' ],
			'other.js'    => [ 'Other' => 'Andere' ],
		];

		foreach ( $texts as $script => $messages ) {
			file_put_contents( "{$this->path}/dist/$script", '' );
			file_put_contents(
				"{$this->path}/languages/wedocs-de_DE-" . md5( "dist/$script" ) . '.json',
				wp_json_encode( [ 'locale_data' => [ 'messages' => array_map( static fn( $text ) => [ $text ], $messages ) ] ] )
			);
		}

		$GLOBALS['wp_scripts'] = null;
		add_filter( 'pre_determine_locale', [ $this, 'locale' ] );
	}

	/**
	 * Remove the files.
	 */
	public function tear_down() {
		$this->rmdir( $this->path );
		$this->delete_folders( $this->path );
		$GLOBALS['wp_scripts'] = null;

		parent::tear_down();
	}

	/**
	 * Locale of the site.
	 *
	 * @return string
	 */
	public function locale() {
		return 'de_DE';
	}

	/**
	 * What WordPress prints before a script.
	 *
	 * @param string $handle Handle.
	 *
	 * @return string
	 */
	private function printed_texts( $handle ) {
		wp_enqueue_script( $handle, "https://example.org/dist/$handle.js", [], '1', true );
		wp_set_script_translations( $handle, 'wedocs', $this->path . '/languages' );

		return (string) wp_scripts()->print_translations( $handle, false );
	}

	/**
	 * A screen that loads when it is opened has its texts by then.
	 */
	public function test_a_script_brings_the_texts_of_the_files_it_loads_later() {
		wedocs_get_container()->get( Localization::class )->cover( 'app', $this->path, 'dist/app*.js' );

		$texts = $this->printed_texts( 'app' );

		$this->assertStringContainsString( '"Docs":["Dokumente"]', $texts );
		$this->assertStringContainsString( '"Settings":["Einstellungen"]', $texts );
		$this->assertStringNotContainsString( 'Andere', $texts );
		$this->assertStringNotContainsString( 'Einstellungen', $this->printed_texts( 'uncovered' ) );
	}

	/**
	 * A translation plugin changes a text of a lazy file as it does one of any script.
	 */
	public function test_a_translation_plugin_has_its_say_on_a_lazy_file() {
		wedocs_get_container()->get( Localization::class )->cover( 'app', $this->path, 'dist/app*.js' );

		add_filter(
			'load_script_translations',
			static function ( $texts ) {
				return str_replace( 'Einstellungen', 'Optionen', (string) $texts );
			}
		);

		$this->assertStringContainsString( '"Settings":["Optionen"]', $this->printed_texts( 'app' ) );
	}
}
