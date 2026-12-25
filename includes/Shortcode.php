<?php

namespace WeDevs\WeDocs;

use WeDevs\WeDocs\Frontend\Renderer;
use WeDevs\WeDocs\Services\DocsHome;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Stores\FaqStore;

/**
 * Shortcode.
 */
class Shortcode {

    /**
     * Initialize the class
     */
    public function __construct() {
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
            'new_tab'  => 'yes',
            'template' => '',
            'heading'  => '',
        ];

        // The other templates show every section, or how many articles there are in all.
        if ( 'cards' !== wedocs_get_container()->get( DocTemplates::class )->home( (string) ( ( (array) $args )['template'] ?? '' ) )->id() ) {
            $defaults['items'] = -1;
        }

        $args     = wp_parse_args( $args, $defaults );
        $raw_page = isset( $_GET['wedocs_page'] ) && is_scalar( $_GET['wedocs_page'] ) ? wp_unslash( $_GET['wedocs_page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a page number, cast on the next line.
        $page     = wedocs_get_container()->get( DocsHome::class )->page( $args, absint( $raw_page ) );
        $arranged = $page['docs'];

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
                /**
                 * Filters whether docs home links open in a new tab.
                 *
                 * Defaults to the shortcode's new_tab attribute ("yes").
                 *
                 * @since 2.6.2
                 *
                 * @param bool $open_in_new_tab Whether links open in a new tab.
                 */
                'open_in_new_tab' => (bool) apply_filters(
                    'wedocs_docs_home_open_in_new_tab',
                    ! in_array( strtolower( (string) $args['new_tab'] ), [ 'no', 'false', '0', 'off' ], true )
                ),
            )
        );

        $renderer  = wedocs_get_container()->get( Renderer::class );
        $templates = [ 'shortcode.php' => wedocs_locate_template( $template_dir, $template_args ) ];

        if ( 'on' === ( $template_args['enable_search'] ?? '' ) ) {
            $templates['doc-search-form.php'] = wedocs_locate_template_part( 'doc-search', 'form', [ 'pro' => false ] );
        }

        // An address other than the docs' own is for the vendor dashboard, which has its own look.
        if ( empty( $template_args['base_url'] ) && $renderer->replaces( $templates ) ) {
            echo $renderer->docs_home( $template_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Html escapes every value.

            if ( $arranged && 'on' === ( $template_args['show_faq'] ?? '' ) ) {
                self::wedocs_faq();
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
     * @param array $args Shortcode attributes.
     *
     * @return void
     */
    public static function wedocs_faq( $args = [] ) {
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

        $args = wp_parse_args( $args, $defaults );

        $group_query_args = [
            'taxonomy'   => 'wedocs_faq_group',
            'hide_empty' => true,
        ];

        // Filter by specific group slug(s).
        if ( ! empty( $args['group'] ) ) {
            $group_query_args['slug'] = array_map( 'trim', explode( ',', $args['group'] ) );
        }

        $faq_groups = get_terms( $group_query_args );

        if ( empty( $faq_groups ) || is_wp_error( $faq_groups ) ) {
            return;
        }

        $limit    = (int) $args['limit'];
        $shown    = [];
        $found    = [];
        $together = [];

        foreach ( $faq_groups as $group ) {
            // WP deletes the meta row when storing boolean false, so an empty
            // get_term_meta result can mean either "never set" (treat as active)
            // or "explicitly disabled". Use metadata_exists() to tell them apart.
            $has_status = metadata_exists( 'term', $group->term_id, 'status' );
            $status     = get_term_meta( $group->term_id, 'status', true );

            // Skip groups that were explicitly disabled.
            if ( $has_status && ! $status ) {
                continue;
            }

            $shown[]        = $group;
            $faq_query_args = [
                'post_type'      => 'wedocs_faq',
                'posts_per_page' => $limit,
                'orderby'        => $args['orderby'],
                'order'          => $args['order'],
                'tax_query'      => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                    [
                        'taxonomy' => 'wedocs_faq_group',
                        'field'    => 'term_id',
                        'terms'    => $group->term_id,
                    ],
                ],
            ];

            /**
             * Filter the FAQ query arguments for a specific group.
             *
             * @since 2.5.0
             *
             * @param array    $faq_query_args WP_Query arguments.
             * @param \WP_Term $group          The FAQ group term.
             * @param array    $args           Shortcode attributes.
             */
            $filtered = apply_filters( 'wedocs_faq_shortcode_query_args', $faq_query_args, $group, $args );

            // One query for all groups. Only a group whose arguments a filter has changed
            // gets its own. WordPress reads 0 and numbers below -1 in its own way.
            if ( $filtered === $faq_query_args && ( $limit > 0 || -1 === $limit ) ) {
                $together[] = $group->term_id;
            } else {
                $found[ $group->term_id ] = get_posts( $filtered );
            }
        }

        if ( $together ) {
            $order  = [
                'orderby' => $args['orderby'],
                'order'   => $args['order'],
            ];
            $found += wedocs_get_container()->get( FaqStore::class )->by_group( $together, $order, $limit );
        }

        $faq_data = [];

        foreach ( $shown as $group ) {
            if ( ! empty( $found[ $group->term_id ] ) ) {
                $faq_data[] = [
                    'group' => $group,
                    'faqs'  => $found[ $group->term_id ],
                ];
            }
        }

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
            echo empty( $template_args['faq_data'] ) ? '' : $renderer->faq( $template_args['faq_data'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Html escapes every value, and the answers are the_content.
        } else {
            // Only load the assets once there is markup that needs them.
            wp_enqueue_style( 'wedocs-faq' );
            wp_enqueue_script( 'wedocs-faq' );

            wedocs_get_template( $template_dir, $template_args );
        }

        $rendering = false;
    }
}
