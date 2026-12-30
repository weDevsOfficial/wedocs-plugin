<?php

namespace WeDevs\WeDocs\Admin;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\Promotion as Promotions;

/**
 * Admin Class.
 */
class Admin implements Hookable {

    /**
     * Menu.
     *
     * @var Menu
     */
    private $menu;

    /**
     * Notice with the promotion.
     *
     * @var Promotion
     */
    private $notice;

    /**
     * Promotions.
     *
     * @var Promotions
     */
    private $promotions;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE Takes the services.
     *
     * @param Menu       $menu       Menu.
     * @param Promotion  $notice     Notice with the promotion.
     * @param Promotions $promotions Promotions.
     */
    public function __construct( Menu $menu, Promotion $notice, Promotions $promotions ) {
        $this->menu       = $menu;
        $this->notice     = $notice;
        $this->promotions = $promotions;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        $this->menu->register_hooks();

        add_filter( 'parent_file', [ $this, 'fix_tag_menu' ], 15 );
        add_filter( 'submenu_file', [ $this, 'highlight_admin_submenu' ] );
        add_filter( 'admin_footer_text', [ $this, 'admin_footer_text' ], 1 );

		if ( ! wedocs_pro_exists() ) {
			$this->notice->register_hooks();
		}
    }

    /**
     * highlight the proper top level menu.
     *
     * @see http://wordpress.org/support/topic/moving-taxonomy-ui-to-another-main-menu?replies=5#post-2432769
     *
     * @global obj $current_screen
     *
     * @param string $parent_file
     *
     * @return string
     */
    public function fix_tag_menu( $parent_file ) {
        global $current_screen;

        if ( 'doc_tag' === $current_screen->taxonomy ) {
            $parent_file = 'wedocs';
        }

        return $parent_file;
    }

    /**
     * Highlight the proper top level submenu.
     *
     * @global obj $current_screen
     *
     * @param string $submenu_file
     *
     * @return string
     */
    public function highlight_admin_submenu( $submenu_file ) {
        global $current_screen;

        if ( $current_screen->id === 'edit-doc_tag' ) {
            $submenu_file = 'edit-tags.php?taxonomy=doc_tag&post_type=docs';
        }

        return $submenu_file;
    }


    /**
     * Change the admin footer text on weDocs admin pages.
     *
     * @param string $footer_text
     *
     * @return string
     */
    public function admin_footer_text( $footer_text ) {
        $footer_text    = '';
        $current_screen = get_current_screen();
        $pages          = [ 'toplevel_page_wedocs', 'edit-docs' ];

        // Check to make sure we're on a wedocs admin page
        if ( isset( $current_screen->id ) && apply_filters( 'wedocs_display_admin_footer_text', in_array( $current_screen->id, $pages ) ) ) {
            if ( ! $this->promotions->is_rated() ) {
                $footer_text .= ' ' . sprintf( __( 'Thank you for using <strong>weDocs</strong>. Please leave us a %s&#9733;&#9733;&#9733;&#9733;&#9733;%s rating.', 'wedocs' ), '<a href="https://wordpress.org/support/view/plugin-reviews/wedocs?filter=5#postform" target="_blank" class="wedocs-rating-link" data-rated="' . esc_attr__( 'Thanks :)', 'wedocs' ) . '">', '</a>' );
                $script = '<script type="text/javascript">
                    jQuery(function($){$( "a.wedocs-rating-link" ).click( function() {
                        $.post( ajaxurl, { action: "wedocs_rated", _wpnonce: "' . wp_create_nonce( 'wedocs-admin-nonce' ) . '" } );
                        $( this ).parent().text( $( this ).data( "rated" ) );
                    });});
                    </script>
                ';

                echo $script;
            } else {
                $footer_text .= ' ' . __( 'Thank you for using <strong>weDocs</strong>.', 'wedocs' );
            }

            $footer_text .= ' ' . sprintf( __( 'Use the <a href="%s">classic UI</a>.', 'wedocs' ), admin_url( 'edit.php?post_type=docs' ) );
        }

        return $footer_text;
    }
}
