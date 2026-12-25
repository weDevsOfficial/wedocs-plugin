<?php

namespace WeDevs\WeDocs\Admin;

use WeDevs\WeDocs\API\SettingsApi;
use WeDevs\WeDocs\Core\Plugin;
use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * The page of the new admin app (src/admin, built to assets/dist).
 *
 * It sits beside the current app until its last screen is replaced; then the
 * weDocs menu opens this page and the old one goes.
 *
 * @since WEDOCS_SINCE
 */
class App implements Hookable {

    const SLUG = 'wedocs-app';

    const HANDLE = 'wedocs-app';

    /**
     * Hook suffix of the page, empty until the menu is built.
     *
     * @var string
     */
    private $hook_suffix = '';

    /**
     * Register the hooks of the page.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'admin_menu', [ $this, 'add_page' ], 20 );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
    }

    /**
     * Add the page under the weDocs menu.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function add_page() {
        $title = __( 'New design', 'wedocs' );

        $this->hook_suffix = (string) add_submenu_page( 'wedocs', $title, $title, wedocs_get_publish_cap(), self::SLUG, [ $this, 'render' ] );

        // The app fills the page: a notice would be printed behind it.
        add_action(
            'load-' . $this->hook_suffix,
            static function () {
                remove_all_actions( 'admin_notices' );
                remove_all_actions( 'all_admin_notices' );
            }
        );
    }

    /**
     * Print the element the app mounts on.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function render() {
        echo '<div id="wedocs-app"></div>';

        if ( ! is_readable( WEDOCS_PATH . '/assets/dist/app.asset.php' ) ) {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'The files of the weDocs app are missing. Install weDocs again from the Plugins screen.', 'wedocs' ) . '</p></div>';
        }
    }

    /**
     * Enqueue the app on its own page only.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $hook_suffix The current admin page.
     *
     * @return void
     */
    public function enqueue( $hook_suffix ) {
        $dist = WEDOCS_PATH . '/assets/dist/';

        if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix || ! is_readable( $dist . 'app.asset.php' ) ) {
            return;
        }

        // For the picture of a FAQ group.
        wp_enqueue_media();

        $app    = require $dist . 'app.asset.php';
        $vendor = require $dist . 'vendor.asset.php';

        wp_enqueue_script( self::HANDLE . '-vendor', WEDOCS_ASSETS . '/dist/vendor.js', $vendor['dependencies'], $vendor['version'], true );
        wp_enqueue_script( self::HANDLE, WEDOCS_ASSETS . '/dist/app.js', array_merge( $app['dependencies'], [ self::HANDLE . '-vendor' ] ), $app['version'], true );
        wp_set_script_translations( self::HANDLE, 'wedocs', WEDOCS_PATH . '/languages' );
        wp_add_inline_script( self::HANDLE, 'window.wedocsBoot = ' . wp_json_encode( $this->boot_data(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );

        wp_enqueue_style( self::HANDLE, WEDOCS_ASSETS . '/dist/app' . ( is_rtl() ? '-rtl' : '' ) . '.css', [], $app['version'] );
    }

    /**
     * What the app needs before its first request. src/admin/shared/hooks/useBoot.ts
     * holds the same shape.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    private function boot_data() {
        $user      = wp_get_current_user();
        $docs_home = (int) wedocs_get_general_settings( 'docs_home' );

        return [
            'restRoot' => esc_url_raw( rest_url() ),
            'nonce'    => wp_create_nonce( 'wp_rest' ),
            'version'  => WEDOCS_VERSION,
            'isPro'    => Plugin::instance()->is_pro_exists(),
            'isDokan'  => function_exists( 'dokan' ),
            'siteName' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
            'user'     => [
                'id'   => $user->ID,
                'name' => $user->display_name,
                'caps' => $this->app_capabilities(),
            ],
            'urls'     => [
                'admin'    => esc_url_raw( admin_url() ),
                'docsHome' => esc_url_raw( $docs_home ? (string) get_permalink( $docs_home ) : home_url( '/' ) ),
                'assets'   => esc_url_raw( WEDOCS_ASSETS ),
            ],
            'locale'   => get_user_locale(),
            'isRtl'    => is_rtl(),
        ];
    }

    /**
     * What the current user may open. The app hides the rest; the REST routes
     * do the checking.
     *
     * @since WEDOCS_SINCE
     *
     * @return string[]
     */
    private function app_capabilities() {
        $allowed = [
            'wedocs_manage_docs'      => current_user_can( wedocs_get_publish_cap() ),
            'wedocs_manage_settings'  => SettingsApi::current_user_can_manage_settings(),
            'wedocs_manage_migration' => current_user_can( apply_filters( 'wedocs_migration_management_capabilities', 'manage_options' ) ),
        ];

        return array_keys( array_filter( $allowed ) );
    }
}
