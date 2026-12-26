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
