<?php

namespace WeDevs\WeDocs\Core;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Keeps weDocs and weDocs Pro running only as a matching pair.
 *
 * A site updates the two plugins at different times. A Pro written for an
 * older weDocs (every release up to 1.4.4: it declares no
 * WEDOCS_PRO_PLATFORM_VERSION) is not started. weDocs then runs as the free
 * plugin, and one notice offers to update Pro. Pro does the mirror check
 * against weDocs.
 *
 * @since WEDOCS_SINCE
 */
class ProGuard implements Hookable {

    /**
     * The lowest Pro platform version this version of weDocs can run with.
     */
    const MIN_PRO_PLATFORM = '1.0';

    /**
     * The Pro release that brings MIN_PRO_PLATFORM, for the notice. Raise both together.
     */
    const MIN_PRO_VERSION = '2.0.0';

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'admin_notices', [ $this, 'pro_update_notice' ] );
        add_action( 'admin_post_wedocs_update_pro_now', [ $this, 'update_pro_now' ] );
        add_action( 'wp_loaded', [ $this, 'drop_pro_rewrite_rules' ] );
    }

    /**
     * Rebuild the rewrite rules once when Pro is gone and left its own behind.
     *
     * Pro drops them when it is deactivated. It cannot when its folder was
     * deleted or when it is paused, and WordPress then answers /changelog/ with
     * the blog posts.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function drop_pro_rewrite_rules(): void {
        if ( post_type_exists( 'wedocs_changelog' ) || ! in_array( 'index.php?post_type=wedocs_changelog', (array) get_option( 'rewrite_rules' ), true ) ) {
            return;
        }

        // Pro's note that its rules are stored. With it gone this never runs
        // twice, also when somebody else adds the same rule.
        if ( delete_option( 'wedocs_changelog_cpt_rewrite_v2' ) ) {
            flush_rewrite_rules( false );
        }
    }

    /**
     * Whether a Pro with this platform version is too old for this weDocs.
     *
     * @since WEDOCS_SINCE
     *
     * @param bool        $pro_loaded   Whether the Pro plugin file is loaded.
     * @param string|null $pro_platform Pro's platform version, null when it declares none.
     *
     * @return bool
     */
    public static function is_outdated( $pro_loaded, $pro_platform ): bool {
        return $pro_loaded && ( null === $pro_platform || version_compare( $pro_platform, self::MIN_PRO_PLATFORM, '<' ) );
    }

    /**
     * Whether the Pro on this site is too old for this weDocs.
     *
     * Nothing is translated here: it runs on plugins_loaded, before init.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public static function pro_needs_update(): bool {
        return self::is_outdated(
            class_exists( 'WeDocs_Pro', false ),
            defined( 'WEDOCS_PRO_PLATFORM_VERSION' ) ? WEDOCS_PRO_PLATFORM_VERSION : null
        );
    }

    /**
     * Do not start an older Pro.
     *
     * Runs on plugins_loaded priority 1. Every Pro release builds its classes
     * in WeDocs_Pro::init_plugin() on plugins_loaded, up to 1.4.4 at priority
     * 10 and later at 20, so removing that one callback wherever it is leaves
     * none of them running. Pro's licence check on
     * init stays: it starts Pro's updater and licence page, which the site
     * needs to get the newer Pro.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public static function stop_outdated_pro(): void {
        if ( ! self::pro_needs_update() ) {
            return;
        }

        $pro = \WeDocs_Pro::init();

        remove_action( 'plugins_loaded', [ $pro, 'init_plugin' ], (int) has_action( 'plugins_loaded', [ $pro, 'init_plugin' ] ) );

        // Since Pro 1.4.0 the abilities are hooked when the Pro file loads.
        // They would run without the access rules init_plugin() adds.
        if ( isset( $pro->abilities ) ) {
            remove_action( 'wp_abilities_api_categories_init', [ $pro->abilities, 'register_category' ] );
            remove_action( 'wp_abilities_api_init', [ $pro->abilities, 'register_abilities' ] );
        }
    }

    /**
     * What to tell the current user about a Pro that is paused.
     *
     * The app of weDocs shows it as well: its page prints no admin notices.
     *
     * @since WEDOCS_SINCE
     *
     * @return array{title: string, text: string, url: string}|null Null without a paused Pro, and for users who cannot update plugins.
     */
    public function update_offer(): ?array {
        if ( ! self::pro_needs_update() || ! current_user_can( 'update_plugins' ) ) {
            return null;
        }

        return [
            'title' => __( 'weDocs Pro needs an update.', 'wedocs' ),
            'text'  => sprintf(
                /* translators: 1: installed weDocs version, 2: required weDocs Pro version, 3: installed weDocs Pro version. */
                __( 'weDocs %1$s needs weDocs Pro %2$s or newer, and version %3$s is installed. Pro features are paused until weDocs Pro is updated. Your docs and settings are safe.', 'wedocs' ),
                WEDOCS_VERSION,
                self::MIN_PRO_VERSION,
                WEDOCS_PRO_VERSION
            ),
            // Not wp_nonce_url(): it escapes the URL for HTML, and the app needs it as it is.
            'url'   => add_query_arg(
                [
                    'action'   => 'wedocs_update_pro_now',
                    '_wpnonce' => wp_create_nonce( 'wedocs_update_pro_now' ),
                ],
                admin_url( 'admin-post.php' )
            ),
        ];
    }

    /**
     * Tell users who can update plugins that Pro is paused, with a way to update it.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function pro_update_notice() {
        $offer = $this->update_offer();

        if ( ! $offer ) {
            return;
        }

        printf(
            '<div class="notice notice-warning"><p><strong>%1$s</strong></p><p>%2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a></p>%5$s</div>',
            esc_html( $offer['title'] ),
            esc_html( $offer['text'] ),
            esc_url( $offer['url'] ),
            esc_html__( 'Update now', 'wedocs' ),
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a flag set by update_pro_now(), it only picks a text.
            isset( $_GET['wedocs_pro_update'] ) ? '<p>' . esc_html__( 'No update for weDocs Pro was offered. Check that your license is active on the weDocs license page, then try again.', 'wedocs' ) . '</p>' : ''
        );
    }

    /**
     * The "Update now" button: ask for a fresh update offer, then hand over to
     * the plugin update of WordPress.
     *
     * Without an offer (no active license, no connection) the user is sent
     * back with the reason. Nothing is updated without this click.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function update_pro_now() {
        check_admin_referer( 'wedocs_update_pro_now' );

        if ( ! self::pro_needs_update() || ! current_user_can( 'update_plugins' ) ) {
            wp_die( esc_html__( 'Sorry, you are not allowed to update plugins for this site.', 'wedocs' ), 403 );
        }

        $plugin = plugin_basename( WEDOCS_PRO_FILE );

        // Pro is not on WordPress.org; its own updater, still running, answers this check.
        delete_site_transient( 'update_plugins' );
        wp_update_plugins();

        $updates = get_site_transient( 'update_plugins' );

        if ( empty( $updates->response[ $plugin ] ) ) {
            wp_safe_redirect( add_query_arg( 'wedocs_pro_update', 'none', self_admin_url( 'plugins.php' ) ) );
            exit;
        }

        // Not wp_nonce_url(): it escapes the URL for HTML, which breaks a redirect.
        wp_safe_redirect(
            add_query_arg(
                [
                    'action'   => 'upgrade-plugin',
                    'plugin'   => rawurlencode( $plugin ),
                    '_wpnonce' => wp_create_nonce( 'upgrade-plugin_' . $plugin ),
                ],
                self_admin_url( 'update.php' )
            )
        );
        exit;
    }
}
