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
            'assets/build/blocks/DocsGrid',
            'assets/build/blocks/Breadcrumb',
            'assets/build/blocks/HelpfulFeedback',
            'assets/build/blocks/QuickSearch',
            'assets/build/blocks/PrintButton',
            'assets/build/blocks/DocNavigation',
            'assets/build/blocks/Sidebar',
            'assets/build/blocks/Search',
            'assets/build/blocks/HelpfulModal',
            'assets/build/blocks/LastUpdated',
            // Pro blocks: always registered so they appear in the inserter;
            // JS handles the pro gate and shows the PRO badge when pro is inactive.
            'assets/build/blocks/TableOfContents',
            // 'assets/build/blocks/AdvanceContributors',
            'assets/build/blocks/Contributors',
            'assets/build/blocks/SocialShare',
            'assets/build/blocks/AISummary',
            'assets/build/blocks/DocActions',
            'assets/build/blocks/ReadingProgress',
            'assets/build/blocks/FontSizeSwitcher',
        ];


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
