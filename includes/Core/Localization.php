<?php

namespace WeDevs\WeDocs\Core;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Loads the plugin's translations.
 *
 * @since WEDOCS_SINCE
 */
class Localization implements Hookable {

    /**
     * Scripts that load other files later: plugin folder and file pattern, by handle.
     *
     * @var array<string, string[]>
     */
    private $lazy = [];

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'init', [ $this, 'localization_setup' ] );
        add_filter( 'pre_load_script_translations', [ $this, 'add_lazy_texts' ], 10, 4 );
    }

    /**
     * Initialize plugin for localization.
     *
     * @uses load_plugin_textdomain()
     *
     * @return void
     */
    public function localization_setup() {
        load_plugin_textdomain( 'wedocs', false, dirname( plugin_basename( WEDOCS_FILE ) ) . '/languages' );
    }

    /**
     * Translate the files a script loads later together with that script.
     *
     * WordPress looks for the texts of the file it prints. A screen that loads
     * when it is opened is a file of its own, which WordPress knows nothing of.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $handle      Script handle.
     * @param string $plugin_path Folder of the plugin.
     * @param string $files       Pattern of the script and its files, from that folder.
     *
     * @return void
     */
    public function cover( string $handle, string $plugin_path, string $files ): void {
        $this->lazy[ $handle ] = [ untrailingslashit( $plugin_path ), $files ];
    }

    /**
     * Get the texts of a script and of the files it loads later.
     *
     * For `pre_load_script_translations`.
     *
     * @since WEDOCS_SINCE
     *
     * @param string|false|null $translations Texts as JSON, null to let WordPress look.
     * @param string|false      $file         File WordPress is about to read.
     * @param string            $handle       Script handle.
     * @param string            $domain       Text domain.
     *
     * @return string|false|null
     */
    public function add_lazy_texts( $translations, $file, $handle, $domain ) {
        $locale = determine_locale();

        if ( null !== $translations || ! isset( $this->lazy[ $handle ] ) || 'en_US' === $locale ) {
            return $translations;
        }

        list( $path, $files ) = $this->lazy[ $handle ];
        $messages             = [];

        // Read by WordPress below, so that a translation plugin has its say on each file.
        unset( $this->lazy[ $handle ] );

        foreach ( (array) glob( "$path/$files" ) as $script ) {
            $name = "/$domain-$locale-" . md5( substr( $script, strlen( $path ) + 1 ) ) . '.json';

            foreach ( [ WP_LANG_DIR . '/plugins', "$path/languages" ] as $folder ) {
                $texts = json_decode( (string) load_script_translations( $folder . $name, $handle, $domain ), true );

                if ( ! empty( $texts['locale_data']['messages'] ) ) {
                    $messages += $texts['locale_data']['messages'];
                    break;
                }
            }
        }

        return $messages ? wp_json_encode( [ 'locale_data' => [ 'messages' => $messages ] ] ) : $translations;
    }
}
