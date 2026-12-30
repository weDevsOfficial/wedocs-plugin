<?php

namespace WeDevs\WeDocs\Admin;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\Settings;

/**
 * WeDocs Admin Menu class.
 *
 * We are setting admin page and submenu from here.
 *
 * @since 2.0.0
 */
class Menu implements Hookable {

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_menu', array( $this, 'add_admin_submenu' ) );
        add_action( 'admin_head', array( $this, 'premium_menu_styles' ) );
    }

    /**
     * Add menu to Admin Dashboard.
     *
     * @since 2.0.0
     *
     * @return void
     */
    public function add_admin_menu() {
        add_menu_page(
            __( 'weDocs', 'wedocs' ),
            __( 'weDocs', 'wedocs' ),
            wedocs_get_publish_cap(),
            App::SLUG,
            array( wedocs_get_container()->get( App::class ), 'render' ),
            $this->get_menu_icon(),
            $this->get_menu_position()
        );
    }

    /**
     * Get the weDocs admin menu icon.
     *
     * WordPress renders a base64 SVG data URI as a background image and only
     * sets its size, so the colour has to be baked in. Paint it with the icon
     * colour of the active admin colour scheme, otherwise the mark disappears
     * on the light schemes. Falls back to a dashicon if the asset is missing.
     *
     * @since 2.5.0
     *
     * @return string
     */
    public function get_menu_icon() {
        static $icon_uri = null;

        if ( null !== $icon_uri ) {
            return $icon_uri;
        }

        $icon_path = WEDOCS_PATH . '/assets/img/wedocs-menu-icon.svg';

        if ( ! is_readable( $icon_path ) ) {
            $icon_uri = 'dashicons-media-document';

            return $icon_uri;
        }

        $icon = file_get_contents( $icon_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

        if ( empty( $icon ) ) {
            $icon_uri = 'dashicons-media-document';

            return $icon_uri;
        }

        $icon = str_replace( '#fff', $this->get_menu_icon_color(), $icon );

        $icon_uri = 'data:image/svg+xml;base64,' . base64_encode( $icon ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

        return $icon_uri;
    }

    /**
     * Resolve the icon colour of the active admin colour scheme.
     *
     * Mirrors what core paints dashicons with, so the weDocs mark sits at the
     * same weight as its neighbours on every scheme.
     *
     * @since 2.5.0
     *
     * @return string
     */
    protected function get_menu_icon_color() {
        global $_wp_admin_css_colors;

        $default = '#a7aaad';
        $scheme  = get_user_option( 'admin_color' );

        if ( empty( $scheme ) ) {
            $scheme = 'fresh';
        }

        if ( empty( $_wp_admin_css_colors[ $scheme ]->icon_colors['base'] ) ) {
            return $default;
        }

        return $_wp_admin_css_colors[ $scheme ]->icon_colors['base'];
    }

    /**
     * Add submenu to Admin Dashboard.
     *
     * @since 2.0.0
     *
     * @return void
     */
    public function add_admin_submenu() {
        global $submenu;

        if ( ! ( current_user_can( 'manage_options' ) || current_user_can( wedocs_get_publish_cap() ) ) )  {
            return;
        }

        $settings_cap = apply_filters( 'wedocs_settings_management_capabilities', wedocs_get_publish_cap() );

        // The routes of the settings decide who gets in; the capability can only keep more users out.
        if ( ! wedocs_get_container()->get( Settings::class )->current_user_can_manage() ) {
            $settings_cap = 'do_not_allow';
        }

        // First what is written, then what runs the site: the order of the app, in src/admin/shared/nav.
        // The capability of the menu can let in more users than these screens do.
        $all_submenus = array(
            array(
                __( 'Dashboard', 'wedocs' ),
                current_user_can( 'edit_docs' ) ? 'edit_docs' : 'manage_categories',
                App::url( '/dashboard' ),
            ),
            array(
                __( 'Docs', 'wedocs' ),
                wedocs_get_container()->get( DocAccess::class )->can_list() ? wedocs_get_publish_cap() : 'do_not_allow',
                App::url( '/docs' ),
            ),
            array(
                __( 'Tags', 'wedocs' ),
                'manage_categories',
                'edit-tags.php?taxonomy=doc_tag&post_type=docs',
            ),
            array(
                __( 'FAQ', 'wedocs' ),
                'edit_docs',
                App::url( '/faq' ),
            ),
            array(
                __( 'Migration', 'wedocs' ),
                apply_filters( 'wedocs_migration_management_capabilities', 'manage_options' ),
                App::url( '/migrate' ),
            ),
            array(
                __( 'Settings', 'wedocs' ),
                $settings_cap,
                App::url( '/settings' ),
            ),
        );

        $lock = wedocs_pro_lock();

        // Only administrators can do something about a license that is missing.
        if ( ! wedocs_is_pro_active() && ( '' === $lock || current_user_can( 'manage_options' ) ) ) {
            // Where Pro has them, with a preview of each.
            array_splice(
                $all_submenus,
                4,
                0,
                array(
                    array( __( 'Glossaries', 'wedocs' ) . $this->get_pro_badge(), wedocs_get_publish_cap(), App::url( '/glossaries' ) ),
                    array( __( 'Changelogs', 'wedocs' ) . $this->get_pro_badge(), wedocs_get_publish_cap(), App::url( '/changelogs' ) ),
                )
            );

            // Who has Pro already does not have to buy it.
            if ( '' === $lock ) {
                $all_submenus[] = array(
                    $this->get_premium_menu_title(),
                    wedocs_get_publish_cap(),
                    App::url( '/premium' ),
                );
            }
        }

        $all_submenus = apply_filters( 'wedocs_submenu', $all_submenus );

        // Rebuild the submenu in our own order, dropping the duplicate of the
        // parent that WordPress generates and the entries we are about to add
        // again, but keeping anything another plugin registered under us.
        $own_slugs = array_merge( array( 'wedocs' ), wp_list_pluck( $all_submenus, 2 ) );
        $existing  = empty( $submenu['wedocs'] ) ? array() : $submenu['wedocs'];

        $foreign = array_values(
            array_filter(
                $existing,
                function ( $item ) use ( $own_slugs ) {
                    return isset( $item[2] ) && ! in_array( $item[2], $own_slugs, true );
                }
            )
        );

        $submenu['wedocs'] = array_merge( $all_submenus, $foreign ); // phpcs:ignore.
    }

    /**
     * Build the Premium submenu title with its crown icon.
     *
     * WordPress prints submenu titles unescaped, so markup is allowed here. The
     * crown is inlined rather than enqueued so it costs no extra request, and the
     * glow itself is handled in CSS — see premium_menu_styles().
     *
     * @since 2.4.0
     *
     * @return string
     */
    public function get_premium_menu_title() {
        $crown = '<svg class="wedocs-premium-menu__crown" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 16L3 6l5.5 4L12 4l3.5 6L21 6l-2 10H5zm14 3a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-1h14v1z"/></svg>';

        return '<span class="wedocs-premium-menu">' . esc_html__( 'Premium', 'wedocs' ) . $crown . '</span>';
    }

    /**
     * Get the badge of an entry that needs weDocs Pro.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    private function get_pro_badge() {
        return ' <span class="wedocs-pro-badge">' . esc_html__( 'Pro', 'wedocs' ) . '</span>';
    }

    /**
     * Print the styles of the Premium entry and the Pro badges.
     *
     * Lives in admin_head because the admin menu renders on every screen, while
     * the plugin stylesheet is only enqueued on weDocs pages.
     *
     * @since 2.4.0
     *
     * @return void
     */
    public function premium_menu_styles() {
        if ( wedocs_is_pro_active() ) {
            return;
        }
        ?>
        <style id="wedocs-premium-menu-style">
            #adminmenu .wedocs-premium-menu {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                font-weight: 600;
                color: #ffb900;
            }

            #adminmenu .wedocs-pro-badge {
                display: inline-block;
                margin-inline-start: 6px;
                padding: 0 7px;
                border-radius: 9999px;
                background: #4f46e5;
                color: #fff;
                font-size: 9px;
                font-weight: 600;
                line-height: 16px;
                text-transform: uppercase;
                vertical-align: middle;
            }

            #adminmenu .wedocs-premium-menu__crown {
                width: 14px;
                height: 14px;
                flex-shrink: 0;
                fill: currentColor;
                animation: wedocs-premium-glow 2.4s ease-in-out infinite;
            }

            #adminmenu a:hover .wedocs-premium-menu,
            #adminmenu a:focus .wedocs-premium-menu,
            #adminmenu .current .wedocs-premium-menu {
                color: #ffc83d;
            }

            @keyframes wedocs-premium-glow {
                0%, 100% {
                    filter: drop-shadow( 0 0 0 rgba( 255, 185, 0, 0 ) );
                    transform: scale( 1 );
                }

                50% {
                    filter: drop-shadow( 0 0 5px rgba( 255, 185, 0, .9 ) );
                    transform: scale( 1.12 );
                }
            }

            @media ( prefers-reduced-motion: reduce ) {
                #adminmenu .wedocs-premium-menu__crown {
                    animation: none;
                    filter: drop-shadow( 0 0 3px rgba( 255, 185, 0, .7 ) );
                }
            }
        </style>
        <?php
    }

    /**
     * Get the admin menu position.
     *
     * @since 2.0.0
     *
     * @return int the position of the menu
     */
    public function get_menu_position() {
        return apply_filters( 'wedocs_menu_position', 48 );
    }
}
