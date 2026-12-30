<?php

namespace WeDevs\WeDocs\Core;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Registers the blocks and their category, and hides Pro blocks without Pro.
 *
 * @since WEDOCS_SINCE
 */
class Blocks implements Hookable {

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'init', [ $this, 'register_blocks' ] );
        add_filter( 'block_categories_all', [ $this, 'register_block_category' ] );
        add_filter( 'render_block', [ $this, 'gate_pro_blocks' ], 10, 2 );
        add_filter( 'render_block', [ $this, 'apply_font' ], 11, 2 );
        add_action( 'enqueue_block_assets', [ $this, 'load_font_style' ] );
    }

    /**
     * Register the blocks from their block.json files.
     *
     * @return void
     */
    public function register_blocks() {
        // Modern WordPress block registration using block.json files
        $block_directories = [
            // Free blocks
            'assets/dist/blocks/DocsGrid',
            'assets/dist/blocks/DocPage',
            'assets/dist/blocks/Faq',
            'assets/dist/blocks/Breadcrumb',
            'assets/dist/blocks/HelpfulFeedback',
            'assets/dist/blocks/QuickSearch',
            'assets/dist/blocks/PrintButton',
            'assets/dist/blocks/DocNavigation',
            'assets/dist/blocks/Sidebar',
            'assets/dist/blocks/Search',
            'assets/dist/blocks/HelpfulModal',
            'assets/dist/blocks/LastUpdated',
            // Pro blocks: always registered so they appear in the inserter;
            // JS handles the pro gate and shows the PRO badge when pro is inactive.
            'assets/dist/blocks/TableOfContents',
            // 'assets/dist/blocks/AdvanceContributors',
            'assets/dist/blocks/Contributors',
            'assets/dist/blocks/SocialShare',
            'assets/dist/blocks/AISummary',
            'assets/dist/blocks/DocActions',
            'assets/dist/blocks/ReadingProgress',
            'assets/dist/blocks/FontSizeSwitcher',
        ];


        // weDocs Pro has what it draws.
        if ( shortcode_exists( 'wedocs_changelog' ) ) {
            $block_directories[] = 'assets/dist/blocks/Changelog';
        }

        foreach ( $block_directories as $block_dir ) {
            $block_path = WEDOCS_PATH . '/' . $block_dir;

            if ( file_exists( $block_path . '/block.json' ) ) {

                // Register block using block.json (modern approach - render callback is handled by block.json)
                register_block_type( $block_path );
            }
        }
    }

    /**
     * Prevent pro-only blocks from rendering on the frontend when weDocs Pro is inactive.
     * Covers blocks that use a save() function (static HTML stored in DB).
     *
     * @param string $block_content Rendered block HTML.
     * @param array  $block         Block data.
     * @return string
     */
    public function gate_pro_blocks( $block_content, $block ) {
        static $pro_active = null;
        if ( $pro_active === null ) {
            $pro_active = function_exists( 'wedocs_is_pro_active' ) && wedocs_is_pro_active();
        }

        if ( $pro_active ) {
            return $block_content;
        }

        $pro_blocks = [
            'wedocs/reading-progress',
            'wedocs/ai-summary',
            'wedocs/doc-actions',
            'wedocs/font-size-switcher',
        ];

        if ( isset( $block['blockName'] ) && in_array( $block['blockName'], $pro_blocks, true ) ) {
            return '';
        }

        return $block_content;
    }

    /**
     * Give a block the font its owner chose in the editor.
     *
     * For `render_block`. WordPress adds the class of the font to a block that
     * prints its wrapper attributes. Some of ours draw their frame by hand.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $html  Rendered block.
     * @param array  $block Block data.
     *
     * @return string
     */
    public function apply_font( $html, $block ) {
        $font = $block['attrs']['fontFamily'] ?? '';

        if ( ! is_string( $font ) || '' === $font || 0 !== strpos( (string) ( $block['blockName'] ?? '' ), 'wedocs/' ) ) {
            return $html;
        }

        $tags = new \WP_HTML_Tag_Processor( (string) $html );

        while ( $tags->next_tag() ) {
            // A block can print its own styles before its frame.
            if ( in_array( $tags->get_tag(), [ 'STYLE', 'SCRIPT' ], true ) ) {
                continue;
            }

            $tags->add_class( 'has-' . sanitize_html_class( _wp_to_kebab_case( $font ) ) . '-font-family' );
            $tags->add_class( 'wedocs-has-font' );
            $this->print_font_style();

            return $tags->get_updated_html();
        }

        return $html;
    }

    /**
     * Load the rule for the font of a block into the editor.
     *
     * For `enqueue_block_assets`. On the site it comes with the first block that has a font.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function load_font_style() {
        if ( is_admin() ) {
            $this->print_font_style();
        }
    }

    /**
     * Load the rule that titles, buttons and fields of a block follow its font.
     *
     * A theme can give them a font of their own, which would win over the block.
     *
     * @return void
     */
    private function print_font_style() {
        if ( ! wp_style_is( 'wedocs-block-font', 'registered' ) ) {
            wp_register_style( 'wedocs-block-font', false, [], WEDOCS_VERSION );
            wp_add_inline_style( 'wedocs-block-font', ':is(.wedocs-has-font,[class*="wp-block-wedocs-"][class*="-font-family"]) :is(h1,h2,h3,h4,h5,h6,button,input,textarea,select){font-family:inherit}' );
        }

        wp_enqueue_style( 'wedocs-block-font' );
    }

    /**
     * Register the weDocs block category.
     *
     * @param array $categories Existing block categories.
     * @return array Modified block categories.
     */
    public function register_block_category($categories) {
        // Check if weDocs category already exists
        foreach ($categories as $category) {
            if ($category['slug'] === 'wedocs') {
                return $categories;
            }
        }

        // Add weDocs category at the beginning
        return array_merge(
            [
                [
                    'slug'  => 'wedocs',
                    'title' => __('weDocs', 'wedocs'),
                    'icon'  => null,
                ],
            ],
            $categories
        );
    }
}
