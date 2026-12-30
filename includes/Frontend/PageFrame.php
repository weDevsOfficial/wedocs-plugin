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
        'site_header' => '#masthead,#site-header,#main-header,#top-header,.site-header,.fusion-header-wrapper,.ct-header,.tc-header,#page-wrap>#page-header,[data-elementor-type="header"],body>header,#page>header',
        'site_footer' => '#colophon,#site-footer,#main-footer,.site-footer,.fusion-footer,.ct-footer,.footer__wrapper,#page-footer,.footer-nav-widgets-wrapper,[data-elementor-type="footer"],body>footer,#page>footer',
        'page_title'  => '.entry-title,.page-title,.wp-block-post-title,.nv-page-title-wrap,:is(.entry-header,.page-header,.hero-section[data-type]):not(:has(img))',
    ];

    /**
     * The room between the text of the docs home and the edge of the window.
     *
     * @var string
     */
    const BESIDE = 'clamp(20px,2.6vw,50px)';

    /**
     * The widest the docs home gets where it stays off the edges of the window.
     *
     * @var string
     */
    const BESIDE_HOME = 'calc(100vw - 2*' . self::BESIDE . ')';

    /**
     * Sidebars of themes, which may stand beside the docs. Not every name with "sidebar": there is `no-sidebar`, too.
     *
     * @var string
     */
    const SIDEBARS = '#secondary,#sidebar,#right-sidebar,#left-sidebar,.sidebar,.sidebar-left-wrap,.sidebar-right-wrap,.nv-sidebar-wrap';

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

        if ( $is_home && wp_is_block_theme() && 'none' === $this->templates->max_width() ) {
            add_filter( 'do_shortcode_tag', [ $this, 'widen_shortcode' ], 20, 2 );
            add_filter( 'render_block_wedocs/wedocs-docs-grid', [ $this, 'widen_block' ], 20 );
        }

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
     * Give the docs home the class with which a block theme lets a block reach the edges of the window.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $html HTML of a shortcode.
     * @param string $tag  Name of the shortcode.
     *
     * @return string
     */
    public function widen_shortcode( $html, $tag ) {
        return 'wedocs' === $tag ? str_replace( 'class="wedocs-frontend wedocs-shortcode-wrap', 'class="wedocs-frontend alignfull wedocs-shortcode-wrap', (string) $html ) : $html;
    }

    /**
     * The same for a Docs Grid block, unless its owner chose another width.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $html HTML of the block.
     *
     * @return string
     */
    public function widen_block( $html ) {
        $tags = new \WP_HTML_Tag_Processor( (string) $html );

        if ( $tags->next_tag( [ 'class_name' => 'wp-block-wedocs-wedocs-docs-grid' ] ) && ! $tags->has_class( 'alignwide' ) ) {
            $tags->add_class( 'alignfull' );
        }

        return $tags->get_updated_html();
    }

    /**
     * Whether nothing stands above the docs home: no header, no title, and nothing of the page itself.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    private function is_at_top(): bool {
        return ! array_diff( [ 'site_header', 'page_title' ], $this->hidden )
            && preg_match( '~^(?:\s|<p>|<!-- wp:(?:shortcode|paragraph)\b[^>]*>)*(?:\[wedocs[\s\]/]|<!-- wp:wedocs/wedocs-docs-grid\s)~', get_queried_object()->post_content );
    }

    /**
     * Get the rules that take the docs home to the edges of the window.
     *
     * The templates read the values: the room their text keeps from the edge at the sides and above, and their corners.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, string>
     */
    private function full_home(): array {
        $edge   = 'max-width:none!important;--wedocs-fe-beside:' . self::BESIDE . ';--wedocs-fe-corner:0px;--wedocs-fe-ground:clamp(12px,3cqi,40px)';
        $is_top = $this->is_at_top();
        // The room of the theme above the docs goes. What the owner gave the block or a page builder stays.
        $above = ' :has(.wedocs-shortcode-wrap):not(.wp-block-wedocs-wedocs-docs-grid:is([style],.has-background),.elementor,.elementor *)';
        $none  = 'margin-top:0!important;padding-top:0';

        if ( $is_top ) {
            $edge .= '!important;margin-block-start:0!important;--wedocs-fe-top:var(--wedocs-fe-ground)';
        }

        if ( wp_is_block_theme() ) {
            return [
                // In a group or a column it is as wide as that is.
                ':not(.wp-block-post-content,.alignfull)>.wedocs-shortcode-wrap' => 'margin-inline:auto!important;max-width:' . self::BESIDE_HOME . ( $is_top ? '!important;margin-block-start:' . self::BESIDE : '' ),
                '.wp-block-post-content>.wedocs-shortcode-wrap,.alignfull>.wedocs-shortcode-wrap' => $edge,
            ] + ( $is_top ? [
                "body$above" => $none,
                // Spacers around the title that is not there.
                '.wp-block-spacer:has(~.wp-block-post-content),:has(~.wp-block-post-content)>.wp-block-spacer' => 'display:none',
            ] : [] );
        }

        // Next to a sidebar the docs have the room the theme leaves them.
        $side   = self::SIDEBARS;
        $around = "body:not(:has($side)) :has(.wedocs-shortcode-wrap):not(:has([role=banner],.site-header))";

        return [
            "body:has($side) .wedocs-shortcode-wrap"     => 'margin-inline:auto!important;max-width:' . self::BESIDE_HOME,
            $around                                      => 'width:100%!important;padding-inline:0!important;margin-inline:0',
            // The title of the page and a text around the docs do not touch the edge. A picture or band with the title does.
            "$around>:not(.wedocs-shortcode-wrap,[class*=hero],style,script):not(:has(.wedocs-shortcode-wrap))" => 'box-sizing:border-box!important;padding-inline:' . self::BESIDE,
            "body:not(:has($side)) .wedocs-shortcode-wrap" => "width:100%!important;margin-inline:0!important;$edge",
        ] + ( $is_top ? [ "body:not(:has($side))$above" => $none ] : [] );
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
            '.wedocs-shortcode-wrap' => "max-width:min($width," . self::BESIDE_HOME . ')',
        ];
        $css   = '';

        // Themes give what is around a doc a width in pixels and room at its sides, or keep a part of it for a
        // sidebar that no doc has. Not where that holds the header or a sidebar of the theme too.
        $rules['body:not(:has(' . self::SIDEBARS . ')) :has(.wedocs-docbanner,.wedocs-docpage>.wedocs-sidebar):not(:has([role=banner],.site-header,header.wp-block-template-part))'] = 'width:100%!important;padding-inline:0!important;margin-inline:0';

        if ( 'none' === $width ) {
            // Up to the edges of the window: no frame, as where the docs are a card on the page.
            $rules['.wedocs-docbanner,.wedocs-docpage:has(>.wedocs-sidebar)'] = 'max-width:none!important;width:100%!important;margin-block:0!important;border-radius:0';
            unset( $rules['.wedocs-shortcode-wrap'] );
        }

        foreach ( $rules as $selector => $rule ) {
            $css .= $selector . '{' . $rule . '!important' . ( str_starts_with( $selector, 'body' ) ? '' : ';margin-inline:auto!important' ) . '}';
        }

        foreach ( 'none' === $width ? $this->full_home() : [] as $selector => $rule ) {
            $css .= "$selector{{$rule}!important}";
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
