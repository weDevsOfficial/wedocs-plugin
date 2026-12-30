<?php

namespace WeDevs\WeDocs\Frontend;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\DocTemplates;

/**
 * Leaves the header and footer of the theme, and the title of the docs home, out of the pages of docs, and
 * gives the docs their width.
 *
 * A block theme does not draw them. A classic theme prints them in files of its
 * own, so there a stylesheet hides them.
 *
 * @since WEDOCS_SINCE
 */
class PageFrame implements Hookable {

    /**
     * What classic themes and page builders call the parts.
     *
     * @var array<string, string>
     */
    const SELECTORS = [
        'site_header' => '#masthead,#site-header,#main-header,#top-header,.site-header,.fusion-header-wrapper,[data-elementor-type="header"],body>header,#page>header',
        'site_footer' => '#colophon,#site-footer,#main-footer,.site-footer,.fusion-footer,[data-elementor-type="footer"],body>footer,#page>footer',
        'page_title'  => '.entry-title,.page-title,.wp-block-post-title,.entry-header:not(:has(img))',
    ];

    /**
     * The widest the docs home gets: the window, without some room beside it.
     *
     * @var string
     */
    const BESIDE_HOME = 'calc(100vw - 2*clamp(20px,2.6vw,50px))';

    /**
     * Templates, which know the settings and what a preview tries out.
     *
     * @var DocTemplates
     */
    private $templates;

    /**
     * Parts this page does without, names of SELECTORS.
     *
     * @var string[]
     */
    private $hidden = [];

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocTemplates $templates Templates.
     */
    public function __construct( DocTemplates $templates ) {
        $this->templates = $templates;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'template_redirect', [ $this, 'start' ] );
    }

    /**
     * See what the settings hide on this page.
     *
     * For `template_redirect`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function start(): void {
        $is_home = $this->is_docs_home();

        if ( ! $is_home && ! is_singular( 'docs' ) ) {
            return;
        }

        add_action( 'wp_head', [ $this, 'print_width' ] );

        $this->hidden = array_filter(
            array_keys( self::SELECTORS ),
            fn( $part ) => 'off' === $this->templates->part( $part ) && ( $is_home || 'page_title' !== $part )
        );

        if ( ! $this->hidden ) {
            return;
        }

        // Before it is built: a block in it can add something to the footer, such as the cart of WooCommerce.
        // Late: WordPress answers null at 10, whatever came before.
        add_filter( 'pre_render_block', [ $this, 'drop_part' ], 20, 2 );
        add_filter( 'render_block_core/post-title', [ $this, 'drop_title' ], 10, 3 );
        add_filter( 'get_block_template', [ $this, 'drop_template' ], 10, 2 );
        add_action( 'wp_head', [ $this, 'print_style' ] );
    }

    /**
     * Whether the page lists the docs: the one of the settings, or one with the shortcode or the block.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    private function is_docs_home(): bool {
        $page = is_page() ? get_queried_object() : null;

        return $page instanceof \WP_Post && (
            (int) wedocs_get_general_settings( 'docs_home', 0 ) === $page->ID
            || has_shortcode( $page->post_content, 'wedocs' )
            || has_block( 'wedocs/wedocs-docs-grid', $page )
        );
    }

    /**
     * Leave out the header or footer of a block template.
     *
     * For `pre_render_block`.
     *
     * @since WEDOCS_SINCE
     *
     * @param string|null $html  HTML in place of the block, null to have it built.
     * @param array       $block Block.
     *
     * @return string|null
     */
    public function drop_part( $html, $block ) {
        if ( 'core/template-part' !== ( $block['blockName'] ?? '' ) ) {
            return $html;
        }

        foreach ( [ 'header', 'footer' ] as $part ) {
            if ( in_array( "site_$part", $this->hidden, true ) && in_array( $part, [ $block['attrs']['tagName'] ?? '', $block['attrs']['area'] ?? '', $block['attrs']['slug'] ?? '' ], true ) ) {
                return '';
            }
        }

        return $html;
    }

    /**
     * Leave out the title of the page, not that of another post on it.
     *
     * @since WEDOCS_SINCE
     *
     * @param string    $html     HTML.
     * @param array     $block    Block.
     * @param \WP_Block $instance Block with its context.
     *
     * @return string
     */
    public function drop_title( $html, $block, $instance ) {
        $is_of_page = (int) ( $instance->context['postId'] ?? get_queried_object_id() ) === get_queried_object_id();

        return $is_of_page && in_array( 'page_title', $this->hidden, true ) ? '' : $html;
    }

    /**
     * Leave out the header or footer where the doc page of a block theme is drawn in PHP.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Block_Template|null $template Template.
     * @param string                  $id       Its ID, `theme//slug`.
     *
     * @return \WP_Block_Template|null
     */
    public function drop_template( $template, $id ) {
        foreach ( [ 'header', 'footer' ] as $part ) {
            if ( in_array( "site_$part", $this->hidden, true ) && get_stylesheet() . "//$part" === $id ) {
                return null;
            }
        }

        return $template;
    }

    /**
     * Let the docs be as wide as the settings say, whatever the theme gives a page.
     *
     * For `wp_head`. Only what the docs stand in gets room, not what stands beside or
     * above them, and nothing on the other pages of the site.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function print_width(): void {
        $width = $this->templates->max_width();

        if ( '' === $width ) {
            return;
        }

        // A doc without the list beside it stays at a width that can be read.
        // `:has()` cannot stand in another one, so what is around the docs is asked for in other words.
        $rules = [
            'body :has(.wedocs-shortcode-wrap,.wedocs-docbanner,.wedocs-docpage>.wedocs-sidebar)' => 'max-width:none',
            '.wedocs-docbanner,.wedocs-docpage:has(>.wedocs-sidebar)' => "max-width:$width",
            // Some themes leave the room beside the text to the text: it must not touch the window.
            '.wedocs-shortcode-wrap' => 'max-width:' . ( 'none' === $width ? self::BESIDE_HOME : "min($width," . self::BESIDE_HOME . ')' ),
        ];
        $css   = '';

        // Themes give what is around a doc a width in pixels and room at its sides, or keep a part of it for a
        // sidebar that no doc has. Not where that holds the header or a sidebar of the theme too.
        $rules['body:not(:has(#secondary,.sidebar)) :has(.wedocs-docbanner,.wedocs-docpage>.wedocs-sidebar):not(:has([role=banner],.site-header,header.wp-block-template-part))'] = 'width:100%!important;padding-inline:0!important;margin-inline:0';

        if ( 'none' === $width ) {
            // Up to the edges of the window: no frame, as where the docs are a card on the page.
            $rules['.wedocs-docbanner,.wedocs-docpage:has(>.wedocs-sidebar)'] = 'max-width:none!important;width:100%!important;margin-block:0!important;border-radius:0';
        }

        foreach ( $rules as $selector => $rule ) {
            $css .= $selector . '{' . $rule . '!important' . ( str_starts_with( $selector, 'body' ) ? '' : ';margin-inline:auto!important' ) . '}';
        }

        // The rules are our own, and the width is a number with px.
        echo '<style id="wedocs-width">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Hide the parts in a classic theme.
     *
     * For `wp_head`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function print_style(): void {
        if ( ! wp_is_block_theme() ) {
            // The list is our own.
            echo '<style id="wedocs-page-frame">' . implode( ',', array_intersect_key( self::SELECTORS, array_flip( $this->hidden ) ) ) . '{display:none!important}</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    }
}
