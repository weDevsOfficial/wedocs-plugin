<?php

namespace WeDevs\WeDocs\Frontend;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Settings\TemplateFields;
use WeDevs\WeDocs\Shortcode;

/**
 * The templates of the docs home in the block "weDocs Docs Grid".
 *
 * The block has a grid of its own, which stays what it shows until somebody
 * chooses a template. Then it draws what `[wedocs template="…"]` draws.
 *
 * @since WEDOCS_SINCE
 */
class DocsGridBlock implements Hookable {

    /**
     * Column of get_pages() by the "Order by" of the block.
     *
     * @var array<string, string>
     */
    const COLUMNS = [
        'menu_order' => 'menu_order',
        'id'         => 'ID',
        'title'      => 'post_title',
    ];

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'enqueue_block_editor_assets', [ $this, 'offer_templates' ] );
        add_action( 'enqueue_block_assets', [ $this, 'load_editor_styles' ] );
    }

    /**
     * Give this block and that of the doc page the templates to choose from.
     *
     * For `enqueue_block_editor_assets`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function offer_templates() {
        $fields = TemplateFields::all();
        $data   = [
            'pro'    => admin_url( 'admin.php?page=wedocs#/premium' ),
            // An address for each user, with what DocTemplates::tried() asks for.
            'canvas' => TemplateFields::article_canvas(),
            'inUse'  => wedocs_get_container()->get( DocTemplates::class )->article()->id(),
        ];

        foreach ( [ 'home', 'article' ] as $kind ) {
            $data[ $kind ] = array_intersect_key( $fields[ "templates.$kind" ], array_flip( [ 'choices', 'locked' ] ) );
        }

        foreach ( [ 'wedocs/wedocs-docs-grid', DocPageBlock::NAME ] as $block ) {
            wp_add_inline_script( generate_block_asset_handle( $block, 'editorScript' ), 'window.weDocsTemplates = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
        }
    }

    /**
     * Load the stylesheets of the templates into the editor, where the block shows a preview.
     *
     * For `enqueue_block_assets`. On the site each template brings its own.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function load_editor_styles() {
        if ( ! is_admin() ) {
            return;
        }

        wedocs_get_container()->get( Renderer::class )->enqueue_style();

        foreach ( DocTemplates::homes() as $template ) {
            $style = $template->style();

            if ( '' !== $style ) {
                wp_enqueue_style( $style );
            }
        }
    }

    /**
     * Draw the block with the template it names.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $attributes Attributes of the block.
     *
     * @return string
     */
    public static function render( array $attributes ): string {
        $number = static fn( $name ) => 'all' === ( $attributes[ $name ] ?? 'all' ) ? 0 : absint( $attributes[ $name ] );
        $sort   = static fn( $args ) => [
            'sort_column' => self::COLUMNS[ $attributes['orderBy'] ?? '' ] ?? 'menu_order',
            'sort_order'  => 'desc' === ( $attributes['order'] ?? '' ) ? 'DESC' : 'ASC',
        ] + (array) $args;

        add_filter( 'wedocs_shortcode_page_parent_args', $sort, 5 );
        ob_start();

        Shortcode::wedocs(
            [
                'template' => (string) $attributes['template'],
                'heading'  => (string) ( $attributes['heading'] ?? '' ),
                'show_heading' => false === ( $attributes['showHeading'] ?? true ) ? 'off' : '',
                'trending'     => $attributes['trending'] ?? '',
                'recent'       => $attributes['recent'] ?? '',
                'products'     => $attributes['products'] ?? '',
                'dark_topics'  => $attributes['darkTopics'] ?? '',
                'categories'   => $attributes['categories'] ?? '',
                'exclude'  => implode( ',', array_map( 'absint', (array) ( $attributes['excludeDocs'] ?? [] ) ) ),
                'items'    => $number( 'sectionsPerDoc' ) ? $number( 'sectionsPerDoc' ) : -1,
                'paginate' => $number( 'docsPerPage' ) ? $number( 'docsPerPage' ) : '',
            ]
        );

        $html = ob_get_clean();

        remove_filter( 'wedocs_shortcode_page_parent_args', $sort, 5 );

        // Its owner sees why the page is empty. A reader has no use for it.
        if ( '' === trim( $html ) && current_user_can( 'edit_docs' ) ) {
            $html = '<p data-testid="wedocs-grid-empty">' . esc_html__( 'No docs to show. Publish a doc, or see which ones this block excludes.', 'wedocs' ) . '</p>';
        }

        return '<div ' . get_block_wrapper_attributes() . ">$html</div>";
    }
}
