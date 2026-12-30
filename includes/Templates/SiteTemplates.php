<?php

namespace WeDevs\WeDocs\Templates;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\DocTemplates;

/**
 * Puts the templates of the docs into the Site Editor.
 *
 * Each is an entry in the list of templates there, which a doc or a page can
 * use, and a pattern: that of a doc page can take the place of the layout for
 * all docs, that of a docs home can go into any page.
 *
 * @since WEDOCS_SINCE
 */
class SiteTemplates implements Hookable {

    /**
     * Start of the slug of a doc page. The ID of the template follows.
     *
     * @var string
     */
    const DOC = 'wedocs-doc-page-';

    /**
     * Start of the slug of a docs home. The ID of the template follows.
     *
     * @var string
     */
    const HOME = 'wedocs-docs-home-';

    /**
     * Start of the slug of another page. The name of its block follows.
     *
     * @var string
     */
    const PAGE = 'wedocs-page-';

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        // After weDocs Pro, which adds its templates, and after the blocks.
        add_action( 'init', [ $this, 'register' ], 20 );
    }

    /**
     * Register the templates and the patterns.
     *
     * For `init`. WordPress takes the templates of plugins since 6.7, and only block themes use them.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register(): void {
        if ( ! function_exists( 'register_block_template' ) || ! wp_is_block_theme() ) {
            return;
        }

        $doc_pages = __( 'weDocs: Doc page', 'wedocs' );

        self::group( \WP_Block_Templates_Registry::get_instance()->get_registered( TemplateManager::PLUGIN_SLUG . '//' . SingleDocTemplate::SLUG ), $doc_pages );

        foreach ( DocTemplates::articles() as $id => $template ) {
            /* translators: %s: name of a template. */
            $title   = sprintf( __( 'Doc page: %s', 'wedocs' ), $template->label() );
            $content = self::framed( self::block( 'wedocs/doc-page', [ 'template' => $id ] ) );

            self::group(
                register_block_template(
                    TemplateManager::PLUGIN_SLUG . '//' . self::DOC . $id,
                    [
                        'title'       => $title,
                        'description' => __( 'A doc with the list of docs, its contents and the feedback. Choose it for one doc in its Template setting, or for all docs in the template Single Documentation, under Design.', 'wedocs' ),
                        'content'     => $content,
                        'post_types'  => [ 'docs' ],
                    ]
                ),
                $doc_pages
            );

            // In place of the whole layout of a doc, so not among the patterns for a page.
            register_block_pattern(
                'wedocs/doc-page-' . $id,
                [
                    'title'         => $title,
                    'content'       => $content,
                    'categories'    => [ 'wedocs' ],
                    'templateTypes' => [ SingleDocTemplate::SLUG ],
                    'inserter'      => false,
                    'viewportWidth' => 1400,
                ]
            );
        }

        register_block_pattern_category( 'wedocs', [ 'label' => __( 'weDocs', 'wedocs' ) ] );

        foreach ( DocTemplates::homes() as $id => $template ) {
            /* translators: %s: name of a template. */
            $title = sprintf( __( 'Docs home: %s', 'wedocs' ), $template->label() );
            $block = self::block(
                'wedocs/wedocs-docs-grid',
                [
                    'template' => $id,
                    'align'    => 'wide',
                ]
            );

            $home = register_block_template(
                TemplateManager::PLUGIN_SLUG . '//' . self::HOME . $id,
                [
                    'title'       => $title,
                    'description' => __( 'All your docs, in place of the text of the page. Choose it for your docs home in the Template setting of that page.', 'wedocs' ),
                    'content'     => self::framed( self::main( $block ) ),
                    'post_types'  => [ 'page' ],
                ]
            );
            self::group( $home, __( 'weDocs: Docs home', 'wedocs' ) );

            register_block_pattern(
                'wedocs/docs-home-' . $id,
                [
                    'title'         => $title,
                    'content'       => $block,
                    'categories'    => [ 'wedocs' ],
                    'blockTypes'    => [ 'wedocs/wedocs-docs-grid' ],
                    'viewportWidth' => 1400,
                ]
            );
        }

        $this->register_pages();

        add_filter( 'wedocs_single_doc_renderer', [ $this, 'use_chosen' ] );
    }

    /**
     * Register the templates and patterns of the other pages of weDocs.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    private function register_pages(): void {
        $pages = [
            'faq'       => __( 'FAQ page', 'wedocs' ),
            'changelog' => __( 'Changelog page', 'wedocs' ),
        ];

        foreach ( $pages as $name => $title ) {
            // The changelog comes with weDocs Pro.
            if ( ! \WP_Block_Type_Registry::get_instance()->is_registered( "wedocs/$name" ) ) {
                continue;
            }

            $block = self::block( "wedocs/$name", [ 'align' => 'wide' ] );

            self::group(
                register_block_template(
                    TemplateManager::PLUGIN_SLUG . '//' . self::PAGE . $name,
                    [
                        'title'       => $title,
                        'description' => __( 'The title of the page and the block, in place of the text of the page. Choose it in the Template setting of a page.', 'wedocs' ),
                        'content'     => self::framed( self::main( '<!-- wp:post-title {"level":1,"align":"wide"} /-->' . $block ) ),
                        'post_types'  => [ 'page' ],
                    ]
                ),
                __( 'weDocs: Other pages', 'wedocs' )
            );

            register_block_pattern(
                "wedocs/page-$name",
                [
                    'title'         => $title,
                    'content'       => $block,
                    'categories'    => [ 'wedocs' ],
                    'viewportWidth' => 1400,
                ]
            );
        }
    }

    /**
     * Let the template that was chosen for one doc win over the setting for all docs.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $renderer What draws the doc, see wedocs_get_single_doc_renderer().
     *
     * @return string
     */
    public function use_chosen( $renderer ) {
        return is_singular( 'docs' ) && 0 === strpos( (string) get_page_template_slug( get_queried_object_id() ), self::DOC ) ? 'block' : $renderer;
    }

    /**
     * Put a template into a group of the list, which has an entry and a filter for each author.
     *
     * WordPress shows this name as it is when no plugin has it as its folder.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Block_Template|\WP_Error|null $template Template.
     * @param string                            $group    Name of the group.
     *
     * @return void
     */
    private static function group( $template, string $group ): void {
        if ( $template instanceof \WP_Block_Template ) {
            $template->plugin = $group;
        }
    }

    /**
     * Get a block without content of its own, as it is written into a post.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $name       Name of the block.
     * @param array  $attributes Attributes.
     *
     * @return string
     */
    private static function block( string $name, array $attributes ): string {
        return get_comment_delimited_block_content( $name, $attributes, '' );
    }

    /**
     * Put blocks into the main part of a page.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $blocks Blocks.
     *
     * @return string
     */
    private static function main( string $blocks ): string {
        return '<!-- wp:group {"tagName":"main","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} --><main class="wp-block-group" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">' . $blocks . '</main><!-- /wp:group -->';
    }

    /**
     * Put blocks between the header and the footer of the theme.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $blocks Blocks.
     *
     * @return string
     */
    private static function framed( string $blocks ): string {
        return '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . $blocks . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
    }
}
