<?php

namespace WeDevs\WeDocs;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Frontend\Renderer;
use WeDevs\WeDocs\Services\DocsHome;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Services\Faqs;

/**
 * Shortcode.
 */
class Shortcode implements Hookable {

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_shortcode( 'wedocs', [ $this, 'shortcode' ] );
        add_shortcode( 'wedocs_faq', [ $this, 'faq_shortcode' ] );
    }

    /**
     * Shortcode handler.
     *
     * @param array  $atts
     * @param string $content
     *
     * @return string
     */
    public function shortcode( $atts, $content = '' ) {
        ob_start();
        self::wedocs( $atts );
        $content .= ob_get_clean();

        return $content;
    }

    /**
     * Generic function for displaying docs.
     *
     * @param array $args
     *
     * @return void
     */
    public static function wedocs( $args = [] ) {
        $defaults = [
            'col'      => '2',
            'include'  => 'any',
            'exclude'  => '',
            'items'    => 10,
            'more'     => __( 'View Details', 'wedocs' ),
            'paginate' => '',
            'template' => '',
            'heading'  => '',
            // '' is what the settings say.
            'new_tab'  => '',
        ] + array_fill_keys( DocTemplates::OWN, '' );

        // The other templates show every section, or how many articles there are in all.
        if ( 'cards' !== wedocs_get_container()->get( DocTemplates::class )->home( (string) ( ( (array) $args )['template'] ?? '' ) )->id() ) {
            $defaults['items'] = -1;
        }

        $args     = wp_parse_args( $args, $defaults );
        $raw_page = isset( $_GET['wedocs_page'] ) && is_scalar( $_GET['wedocs_page'] ) ? wp_unslash( $_GET['wedocs_page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a page number, cast on the next line.
        $page     = wedocs_get_container()->get( DocsHome::class )->page( $args, absint( $raw_page ) );
        $arranged = $page['docs'];
        $new_tab  = '' === $args['new_tab'] ? wedocs_get_container()->get( DocTemplates::class )->part( 'new_tab', 'off' ) : $args['new_tab'];

        // Count documentation length.
        $docs_length = ! empty( $arranged ) ? count( $arranged ) : 0;

	    /**
	     * Handle single docs template directory.
	     *
	     * @since 2.0.0
	     *
	     * @param string $template_dir
	     *
	     * @return string
	     */
        $template_dir = apply_filters( 'wedocs_get_doc_listing_template_dir', 'shortcode.php' );

	    /**
	     * Handle single doc template arguments.
	     *
	     * @since 2.0.0
	     *
	     * @param array $template_args
	     *
	     * @return array
	     */
        $template_args = apply_filters(
            'wedocs_get_doc_listing_template_args',
            array(
                'docs'          => $arranged,
                'more'          => sanitize_text_field( $args['more'] ),
                'col'           => (int) ( $docs_length === 1 ? $docs_length : $args['col'] ),
                'enable_search' => wedocs_get_general_settings( 'enable_search', 'on' ),
                'show_faq'      => wedocs_get_general_settings( 'show_faq', 'off' ),
                'current_page'  => $page['page'],
                'total_pages'   => $page['pages'],
                'template'      => (string) $args['template'],
                'heading'       => sanitize_text_field( $args['heading'] ),
                'include'       => $args['include'],
                'exclude'       => $args['exclude'],
                /**
                 * Filters whether docs home links open in a new tab.
                 *
                 * Defaults to the shortcode's new_tab attribute, and without it to the settings.
                 *
                 * @since 2.6.2
                 * @since WEDOCS_SINCE The same tab, unless the settings or the attribute say otherwise.
                 *
                 * @param bool $open_in_new_tab Whether links open in a new tab.
                 */
                'open_in_new_tab' => (bool) apply_filters(
                    'wedocs_docs_home_open_in_new_tab',
                    ! in_array( strtolower( (string) $new_tab ), [ 'no', 'false', '0', 'off' ], true )
                ),
            ) + array_intersect_key( $args, array_flip( DocTemplates::OWN ) )
        );

        $renderer  = wedocs_get_container()->get( Renderer::class );
        $templates = [ 'shortcode.php' => wedocs_locate_template( $template_dir, $template_args ) ];

        if ( 'on' === ( $template_args['enable_search'] ?? '' ) ) {
            $templates['doc-search-form.php'] = wedocs_locate_template_part( 'doc-search', 'form', [ 'pro' => false ] );
        }

        // An address other than the docs' own is for the vendor dashboard, which has its own look.
        if ( empty( $template_args['base_url'] ) && $renderer->replaces( $templates ) ) {
            $html = $renderer->docs_home( $template_args );

            echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Html escapes every value.

            if ( $arranged && 'on' === ( $template_args['show_faq'] ?? '' ) ) {
                // As wide as the docs above it.
                self::wedocs_faq( [], str_contains( $html, 'wedocs-shortcode-wrap alignwide' ) ? 'alignwide' : '' );
            }

            return;
        }

        Frontend::enqueue_assets();

        // Render single documentation template.
        wedocs_get_template( $template_dir, $template_args );
    }

    /**
     * FAQ shortcode handler.
     *
     * @since 2.5.0
     *
     * @param array  $atts    Shortcode attributes.
     * @param string $content Shortcode content.
     *
     * @return string
     */
    public function faq_shortcode( $atts, $content = '' ) {
        ob_start();
        self::wedocs_faq( $atts );
        $content .= ob_get_clean();

        return $content;
    }

    /**
     * Query and render FAQ groups and items.
     *
     * @since 2.5.0
     *
     * @param array  $args      Shortcode attributes.
     * @param string $css_class Another class for the element around the questions.
     *
     * @return void
     */
    public static function wedocs_faq( $args = [], $css_class = '' ) {
        // A FAQ answer containing the shortcode again would otherwise recurse.
        static $rendering = false;

        if ( $rendering ) {
            return;
        }

        $defaults = [
            'group'   => '',
            'limit'   => -1,
            'orderby' => 'menu_order',
            'order'   => 'ASC',
        ];

        $faq_data = wedocs_get_container()->get( Faqs::class )->for_page( wp_parse_args( $args, $defaults ) );

        if ( empty( $faq_data ) ) {
            return;
        }

        /**
         * Filter the FAQ shortcode template path.
         *
         * @since 2.5.0
         *
         * @param string $template_dir Template file name.
         */
        $template_dir = apply_filters( 'wedocs_get_faq_listing_template_dir', 'shortcode-faq.php' );

        /**
         * Filter the FAQ shortcode template arguments.
         *
         * @since 2.5.0
         *
         * @param array $template_args Template arguments.
         */
        $template_args = apply_filters(
            'wedocs_get_faq_listing_template_args',
            [
                'faq_data' => $faq_data,
            ]
        );

        $renderer  = wedocs_get_container()->get( Renderer::class );
        $rendering = true;

        if ( $renderer->replaces( [ 'shortcode-faq.php' => wedocs_locate_template( $template_dir, $template_args ) ] ) ) {
            echo empty( $template_args['faq_data'] ) ? '' : $renderer->faq( $template_args['faq_data'], $css_class ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Html escapes every value, and the answers are the_content.
        } else {
            // Only load the assets once there is markup that needs them.
            wp_enqueue_style( 'wedocs-faq' );
            wp_enqueue_script( 'wedocs-faq' );

            wedocs_get_template( $template_dir, $template_args );
        }

        $rendering = false;
    }
}
