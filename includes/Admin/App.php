<?php

namespace WeDevs\WeDocs\Admin;

use WeDevs\WeDocs\Core\Localization;
use WeDevs\WeDocs\Core\Plugin;
use WeDevs\WeDocs\Core\ProGuard;
use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\Migration;
use WeDevs\WeDocs\Services\Settings;
use WeDevs\WeDocs\Services\Upgrader;

/**
 * The weDocs page in the WordPress admin: one app (src/admin, built to
 * assets/dist) with every screen. Menu adds it to the WordPress menu.
 *
 * @since WEDOCS_SINCE
 */
class App implements Hookable {

    const SLUG = 'wedocs';

    const HANDLE = 'wedocs-app';

    /**
     * What WordPress calls the page.
     *
     * @var string
     */
    const HOOK_SUFFIX = 'toplevel_page_wedocs';

    /**
     * Register the hooks of the page.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'load-' . self::HOOK_SUFFIX, [ $this, 'open' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
        // After the pages are registered and before WordPress refuses one it does not know.
        add_action( 'admin_menu', [ $this, 'redirect_old_page' ], PHP_INT_MAX );
    }

    /**
     * Get the address of a screen of the app.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $path Path of the screen, for example `/settings`.
     *
     * @return string
     */
    public static function url( string $path = '/' ): string {
        return admin_url( 'admin.php?page=' . self::SLUG ) . '#' . $path;
    }

    /**
     * Prepare the page.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function open() {
        // The app fills the page: a notice would be printed behind it.
        remove_all_actions( 'admin_notices' );
        remove_all_actions( 'all_admin_notices' );

        // Fires for add-ons: the FAQ is a screen of this page now.
        do_action( 'wedocs_load_faq_page' );
    }

    /**
     * Send a link to a page of an earlier version on to its screen.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function redirect_old_page() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which page was asked for.
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

        /**
         * Filters the screens that took the place of admin pages.
         *
         * @since WEDOCS_SINCE
         *
         * @param array<string, string> $pages Path of the screen by the slug of the page.
         */
        $pages = apply_filters(
            'wedocs_replaced_admin_pages',
            [
                'wedocs-faq'        => '/faq',
                'wedocs-changelog'  => '/changelogs',
                'wedocs-glossaries' => '/glossaries',
            ]
        );

        if ( isset( $pages[ $page ] ) && current_user_can( wedocs_get_publish_cap() ) ) {
            wp_safe_redirect( self::url( $pages[ $page ] ) );
            exit;
        }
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

        if ( self::HOOK_SUFFIX !== $hook_suffix || ! is_readable( $dist . 'app.asset.php' ) ) {
            return;
        }

        // For the picture of a FAQ group.
        wp_enqueue_media();

        $app    = require $dist . 'app.asset.php';
        $vendor = require $dist . 'vendor.asset.php';

        wp_enqueue_script( self::HANDLE . '-vendor', WEDOCS_ASSETS . '/dist/vendor.js', $vendor['dependencies'], $vendor['version'], true );
        wp_enqueue_script( self::HANDLE, WEDOCS_ASSETS . '/dist/app.js', array_merge( $app['dependencies'], [ self::HANDLE . '-vendor' ] ), $app['version'], true );
        wedocs_get_container()->get( Localization::class )->cover( self::HANDLE, WEDOCS_PATH, 'assets/dist/app*.js' );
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
        $is_pro    = Plugin::instance()->is_pro_exists();
        $lock      = wedocs_pro_lock();

        return [
            'restRoot' => esc_url_raw( rest_url() ),
            'nonce'    => wp_create_nonce( 'wp_rest' ),
            'version'  => WEDOCS_VERSION,
            'isPro'    => $is_pro,
            // Pro is here and waits for its license. Who cannot enter one is told nothing.
            'proLock'  => '' === $lock || current_user_can( 'manage_options' ) ? $lock : 'hidden',
            // Pro is here and too old for this weDocs. Null for who cannot update it.
            'proUpdate' => wedocs_get_container()->get( ProGuard::class )->update_offer(),
            'isDokan'  => function_exists( 'dokan' ),
            // Another documentation plugin runs here, so its docs can be brought over.
            'canMigrate' => wedocs_get_container()->get( Migration::class )->is_source_on(),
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
            // What the screens of weDocs Pro say while it is not there.
            'offer'    => $is_pro || $lock ? null : wedocs_get_upgrade_popup_content(),
            // How far an update of the database is, for who can start it.
            'upgrade'  => current_user_can( 'manage_options' ) ? wedocs_get_container()->get( Upgrader::class )->state() : null,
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
        $access    = wedocs_get_container()->get( DocAccess::class );
        $edit_docs = current_user_can( 'edit_docs' );
        $allowed   = [
            'wedocs_manage_docs'      => $access->can_list(),
            'wedocs_create_docs'      => $access->can_create(),
            'wedocs_edit_docs'        => $edit_docs,
            'wedocs_publish_docs'     => current_user_can( get_post_type_object( Doc::POST_TYPE )->cap->publish_posts ),
            // wedocs_get_publish_cap() lets more users into the page than into the numbers.
            'wedocs_view_dashboard'   => $edit_docs || current_user_can( 'manage_categories' ),
            'wedocs_manage_settings'  => wedocs_get_container()->get( Settings::class )->current_user_can_manage(),
            // What the settings give to administrators only.
            'wedocs_administer'       => current_user_can( 'manage_options' ),
            'wedocs_manage_migration' => current_user_can( apply_filters( 'wedocs_migration_management_capabilities', 'manage_options' ) ),
        ];

        return array_keys( array_filter( $allowed ) );
    }
}
