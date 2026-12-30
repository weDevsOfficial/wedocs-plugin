<?php

namespace WeDevs\WeDocs;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\Ai\Client;
use WeDevs\WeDocs\Services\DocAccess;
use WeDevs\WeDocs\Services\Search;

/**
 * Frontend Handler Class
 */
class Frontend implements Hookable {

    /**
     * Shortcode class
     *
     * @var \WeDevs\WeDocs\Shortcode
     */
    public $shortcode;

    /**
     * Theme wrapper class
     *
     * @var \WeDevs\WeDocs\Theme_Support
     */
    public $theme;

    /**
     * Doc access.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Search.
     *
     * @var Search
     */
    private $search;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE Takes the services.
     *
     * @param Shortcode     $shortcode Shortcodes.
     * @param Theme_Support $theme     Support for some themes.
     * @param DocAccess     $access    Doc access.
     * @param Search        $search    Search.
     */
    public function __construct( Shortcode $shortcode, Theme_Support $theme, DocAccess $access, Search $search ) {
        $this->shortcode = $shortcode;
        $this->theme     = $theme;
        $this->access    = $access;
        $this->search    = $search;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        // filter the search result
        add_action( 'pre_get_posts', [ $this, 'docs_search_filter' ] );

        // Exclude vendor docs from all public-facing docs queries.
        add_action( 'pre_get_posts', [ $this, 'exclude_vendor_docs' ] );

        // Doc pages have no working comments feed, so do not advertise one.
        add_filter( 'feed_links_extra_show_post_comments_feed', [ $this, 'hide_doc_comments_feed_link' ] );

        // Loads frontend scripts and styles
        add_action( 'wp_enqueue_scripts', [ $this, 'register_scripts' ], 9 );
        add_filter( 'render_block_wedocs/ai-summary', [ $this, 'hide_ai_summary_on_protected_doc' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_single_scripts' ], 9 );

        // Dequeue pro messaging bubble on the Dokan vendor dashboard.
        add_action( 'wp_enqueue_scripts', [ $this, 'dequeue_pro_scripts_on_vendor_dashboard' ], 20 );

        // override the theme template
        add_filter( 'template_include', [ $this, 'template_loader' ], 20 );

        $this->init_classes();
    }

    /**
     * Start the shortcodes and the support for some themes.
     *
     * @return void
     */
    public function init_classes() {
        $this->shortcode->register_hooks();
        $this->theme->register_hooks();
    }

    /**
     * Leave the AI Summary block out of a password-protected doc's page, and an empty one out of every other page.
     *
     * The view script removes it too, but visitors without JavaScript would
     * still see the empty block. A doc keeps an empty one while the AI can fill it.
     *
     * @since 2.6.3
     *
     * @param string $block_content Rendered block.
     *
     * @return string
     */
    public function hide_ai_summary_on_protected_doc( $block_content ) {
        $is_doc   = is_singular( 'docs' );
        $is_empty = false !== strpos( $block_content, 'data-has-content="false"' );

        if ( ( $is_doc && post_password_required( get_queried_object() ) ) || ( $is_empty && ! ( $is_doc && wedocs_get_container()->get( Client::class )->is_ready() ) ) ) {
            return '';
        }

        return $block_content;
    }

    /**
     * What the AI Summary block may do on this page.
     *
     * The block markup is saved in the post, so the view script decides:
     * hide it on a password-protected doc, and offer "Generate" only when a
     * provider is configured and the visitor may generate for this doc.
     *
     * @since 2.6.3
     *
     * @return array
     */
    private function ai_summary_script_data() {
        $doc          = is_singular( 'docs' ) ? get_queried_object() : null;
        $protected    = $doc instanceof \WP_Post && post_password_required( $doc );
        $can_generate = wedocs_get_container()->get( Client::class )->is_ready() && $doc instanceof \WP_Post && ! $protected
            && ( current_user_can( 'edit_post', $doc->ID ) || 'publish' === $doc->post_status );

        return [
            'restUrl'     => esc_url_raw( rest_url( 'wedocs/v1/ai/summaries/' ) ),
            'protected'   => $protected,
            'canGenerate' => $can_generate,
        ];
    }

    /**
     * Enqueue admin scripts.
     *
     * Allows plugin assets to be loaded.
     *
     * @uses wp_enqueue_script()
     * @uses wp_localize_script()
     * @uses wp_enqueue_style
     */
    public function register_scripts() {
        // All styles goes here
        wp_register_style( 'wedocs-search-note', WEDOCS_ASSETS . '/css/search-note.css', [], WEDOCS_VERSION );
        // Small enough for WordPress to print it into the page.
        wp_style_add_data( 'wedocs-search-note', 'path', WEDOCS_PATH . '/assets/css/search-note.css' );

        wp_register_style( 'wedocs-styles', WEDOCS_ASSETS . '/dist/frontend.css', [ 'wedocs-search-note' ], filemtime( WEDOCS_PATH . '/assets/dist/frontend.css' ) );

        // All scripts goes here
        wp_register_script( 'wedocs-anchorjs', WEDOCS_ASSETS . '/js/anchor.min.js', [ 'jquery' ], WEDOCS_VERSION, true );
        // Marks the words of a search, for the searches that are not made with React.
        wp_register_script( 'wedocs-mark', WEDOCS_ASSETS . '/dist/mark.js', [], filemtime( WEDOCS_PATH . '/assets/dist/mark.js' ), true );
        wp_register_script( 'wedocs-scripts', WEDOCS_ASSETS . '/js/frontend.js', [ 'jquery', 'wedocs-anchorjs', 'wedocs-mark' ], filemtime( WEDOCS_PATH . '/assets/js/frontend.js' ), true );

        $faq_css_path = WEDOCS_PATH . '/assets/css/faq.css';
        $faq_js_path  = WEDOCS_PATH . '/assets/js/faq.js';

        wp_register_style( 'wedocs-faq', WEDOCS_ASSETS . '/css/faq.css', [], file_exists( $faq_css_path ) ? filemtime( $faq_css_path ) : WEDOCS_VERSION );
        wp_register_script( 'wedocs-faq', WEDOCS_ASSETS . '/js/faq.js', [], file_exists( $faq_js_path ) ? filemtime( $faq_js_path ) : WEDOCS_VERSION, true );

        ob_start();
        wedocs_get_template_part( 'modals/search', 'modal' );
        $searchModal = ob_get_clean();

        // Inject REST nonce for AISummary block view script (handle: wedocs-ai-summary-view-script)
        wp_add_inline_script(
            'wedocs-ai-summary-view-script',
            'window.wpApiSettings = window.wpApiSettings || {}; window.wpApiSettings.nonce = ' . wp_json_encode( wp_create_nonce( 'wp_rest' ) ) . ';'
            . ' window.wedocsAiSummary = ' . wp_json_encode( $this->ai_summary_script_data() ) . ';',
            'before'
        );

        wp_localize_script( 'wedocs-scripts', 'weDocs_Vars', [
            'nonce'              => wp_create_nonce( 'wedocs-ajax' ),
            'ajaxurl'            => admin_url( 'admin-ajax.php' ),
            'powered'            => sprintf( '&copy; %s, %d. %s<br>%s', get_bloginfo( 'name' ), date( 'Y' ), __( 'Powered by weDocs plugin for WordPress', 'wedocs' ), home_url() ),
            'isSingleDoc'        => is_singular( 'docs' ),
            'isVendorDashboard'  => $this->is_dokan_vendor_dashboard(),
            'vendorDocsBaseUrl'  => $this->is_dokan_vendor_dashboard() && function_exists( 'dokan_get_navigation_url' )
                ? trailingslashit( dokan_get_navigation_url( 'docs' ) )
                : '',
            'searchModal'        => $searchModal,
            'docNavLabel'        => __( 'Doc: ', 'wedocs' ),
            'searchBlankMsg'     => wedocs_get_search_note( __( 'Search the docs', 'wedocs' ), __( 'Type a word or a question to find an article.', 'wedocs' ) ),
            'searchEmptyMsg'     => wedocs_get_search_note( __( 'Your search didn\'t match any documents', 'wedocs' ), __( 'Check the spelling, or try other words.', 'wedocs' ), true ),
            'sectionNavLabel'    => __( 'Section: ', 'wedocs' ),
            // Where to count a search. Empty for whoever is not counted: this script sends no REST nonce, so the route cannot tell.
            'countSearchUrl'     => current_user_can( 'edit_docs' ) || $this->is_dokan_vendor_dashboard() ? '' : esc_url_raw( rest_url( 'wedocs/v1/search/count' ) ),
            // Finds words in the text of the docs, too. The dashboard of a vendor has a list of its own.
            'searchUrl'          => $this->is_dokan_vendor_dashboard() ? '' : esc_url_raw( rest_url( 'wedocs/v1/search/quick' ) ),
            'sendErrorMsg'       => __( 'Your message could not be sent. Please try again.', 'wedocs' ),
            'searchModalColors'  => wedocs_get_search_modal_active_colors(),
            'nonce'             => wp_create_nonce( 'wedocs-ajax' ),
            'style'             => WEDOCS_ASSETS . '/dist/print.css?v=11',
            'assetsUrl'         => WEDOCS_ASSETS,
            'ajaxurl'           => admin_url( 'admin-ajax.php' ),
            'powered'           => sprintf( '&copy; %s, %d. %s<br>%s', get_bloginfo( 'name' ), date( 'Y' ), __( 'Powered by weDocs plugin for WordPress', 'wedocs' ), home_url() ),
            'isSingleDoc'       => true, // Always enable search modal functionality
            'searchModal'       => $searchModal,
            'docNavLabel'       => __( 'Doc: ', 'wedocs' ),
            'searchBlankMsg'    => wedocs_get_search_note( __( 'Search the docs', 'wedocs' ), __( 'Type a word or a question to find an article.', 'wedocs' ) ),
            'searchEmptyMsg'    => wedocs_get_search_note( __( 'Your search didn\'t match any documents', 'wedocs' ), __( 'Check the spelling, or try other words.', 'wedocs' ), true ),
            'sectionNavLabel'   => __( 'Section: ', 'wedocs' ),
            'searchModalColors' => wedocs_get_search_modal_active_colors(),
        ] );
    }

    /**
     * Enqueue scripts only for singular docs
     *
     * @since 1.6.1
     *
     * @return void
     */
    public function enqueue_single_scripts() {
        if ( is_singular( 'docs' ) ) {
            self::enqueue_assets();
        }
    }

    /**
     * Enqueue the scripts and styles
     *
     * @since 1.6.1
     *
     * @return void
     */
    public static function enqueue_assets() {
        wp_enqueue_style( 'wedocs-styles' );

        wp_enqueue_script( 'wedocs-anchorjs' );
        wp_enqueue_script( 'wedocs-scripts' );
    }

    /**
     * Dequeue pro messaging bubble scripts on the Dokan vendor dashboard.
     *
     * @since 2.2.7
     *
     * @return void
     */
    public function dequeue_pro_scripts_on_vendor_dashboard() {
        if ( ! $this->is_dokan_vendor_dashboard() ) {
            return;
        }

        wp_dequeue_script( 'wedocs-pro-frontend-js' );
        wp_dequeue_style( 'wedocs-pro-frontend-css' );
    }

    /**
     * Exclude vendor docs from public-facing docs queries.
     *
     * Vendor docs (meta _is_vendor_doc = '1') should only be visible in the
     * Dokan vendor dashboard context. This filter adds a meta_query to every
     * public WP_Query for the docs post type so vendor docs are automatically
     * excluded from search results, block renders, Elementor widgets, etc.
     * A vendor may open the page of one too.
     *
     * @since 2.2.7
     *
     * @param \WP_Query $query
     *
     * @return void
     */
    public function exclude_vendor_docs( $query ) {
        // Only target queries that can return docs.
        if ( ! $this->query_can_return_docs( $query ) ) {
            return;
        }

        $is_vendor_dashboard = $this->is_dokan_vendor_dashboard();

        // Don't filter admin-side queries (list tables, etc.).
        if ( is_admin() && ! wp_doing_ajax() ) {
            return;
        }

        // Don't filter for users who can manage docs (admins).
        if ( $this->access->finds_vendor_docs() ) {
            return;
        }

        // Don't filter when inside the Dokan vendor dashboard.
        if ( $is_vendor_dashboard ) {
            return;
        }

        // Allow opting out of vendor doc filtering for specific queries.
        if ( $query->get( 'wedocs_include_vendor_docs' ) ) {
            return;
        }

        // The page of one doc is open to vendors: DocVisibility::hide_single_doc() refuses it to the others.
        if ( $query->is_main_query() && $query->is_singular() ) {
            return;
        }

        $meta_query = $query->get( 'meta_query' );

        if ( ! is_array( $meta_query ) || empty( $meta_query ) ) {
            // No existing clauses: the exclusion can stand on its own.
            $meta_query = [ wedocs_exclude_vendor_doc_meta_query() ];
        } else {
            // Wrap existing clauses and the exclusion under an explicit AND so a
            // pre-existing 'OR' relation can't let vendor docs slip through.
            $meta_query = [
                'relation' => 'AND',
                $meta_query,
                wedocs_exclude_vendor_doc_meta_query(),
            ];
        }

        $query->set( 'meta_query', $meta_query );
    }

    /**
     * Whether a query can return docs.
     *
     * The post_type query var is still raw in pre_get_posts. A global search
     * (and its feed) or a doc_tag archive leaves it empty, and WP_Query only
     * resolves it to every searchable type, docs included, later on.
     *
     * @since 2.6.4
     *
     * @param \WP_Query $query
     *
     * @return bool
     */
    private function query_can_return_docs( $query ) {
        // post_type may be a string or an array.
        $post_type = (array) $query->get( 'post_type' );

        if ( in_array( 'docs', $post_type, true ) || in_array( 'any', $post_type, true ) ) {
            return true;
        }

        if ( ! empty( array_filter( $post_type ) ) ) {
            return false;
        }

        return $query->is_search() || $query->is_tax( 'doc_tag' );
    }

    /**
     * Check if the current request is inside the Dokan vendor dashboard.
     *
     * @since 2.2.7
     *
     * @return bool
     */
    private function is_dokan_vendor_dashboard() {
        global $wp;

        if ( ! function_exists( 'dokan_is_seller_dashboard' ) ) {
            return false;
        }

        return dokan_is_seller_dashboard() && isset( $wp->query_vars['docs'] );
    }

    /**
     * Handle the search filtering in search page.
     *
     * @param \WP_Query $query
     *
     * @return void
     */
    public function docs_search_filter( $query ) {
        if ( ! $query->is_main_query() ) {
            return;
        }

        if ( ! is_search() ) {
            return;
        }

        $param = isset( $_GET['search_in_doc'] ) ? sanitize_text_field( $_GET['search_in_doc'] ) : false;

        if ( $param && 'all' != $param ) {
            $query->set( 'post__in', $this->search->within( intval( $param ) ) );
        }
    }

    /**
     * If the theme doesn't have any single doc handler, load that from
     * the plugin.
     *
     * @param string $template
     *
     * @return string
     */
    public function template_loader( $template ) {
        // override if builder use_wedocs_builder_template is set to true
        if ( ! use_wedocs_legacy_template() ) {
            return $template;
        }

        $find = [ 'docs.php' ];
        $file = '';

        if ( is_single() && get_post_type() == 'docs' ) {
            $file   = 'single-docs.php';
            $find[] = $file;
            $find[] = wedocs()->theme_dir_path() . $file;
        }

        if ( $file ) {
            $template = locate_template( $find );

            if ( !$template ) {
                $template = wedocs()->template_path() . $file;
            }
        }

        return $template;
    }

    /**
     * Leave the comments feed link out of doc pages.
     *
     * The docs permalinks serve no comment feed, so the link WordPress adds to
     * every singular page sent crawlers to a 404.
     *
     * @since 2.6.2
     *
     * @param bool $show Whether to print the link.
     *
     * @return bool
     */
    public function hide_doc_comments_feed_link( $show ) {
        return is_singular( 'docs' ) ? false : $show;
    }
}
