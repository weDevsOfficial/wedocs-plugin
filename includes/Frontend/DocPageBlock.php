<?php

namespace WeDevs\WeDocs\Frontend;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\DocTemplates;

/**
 * The block "weDocs Doc Page": the whole single doc page with one of its templates.
 *
 * It draws in a block template what single-docs.php draws without one.
 *
 * @since WEDOCS_SINCE
 */
class DocPageBlock implements Hookable {

    /**
     * Name of the block.
     *
     * @var string
     */
    const NAME = 'wedocs/doc-page';

    /**
     * Query variable of the address the editor shows the block with.
     *
     * @var string
     */
    const CANVAS = 'wedocs_canvas';

    /**
     * Templates of the docs.
     *
     * @var DocTemplates
     */
    private $templates;

    /**
     * Renderer.
     *
     * @var Renderer
     */
    private $renderer;

    /**
     * Whether the page has the block already, which would draw itself inside itself.
     *
     * @var bool
     */
    private $drawn = false;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocTemplates $templates Templates of the docs.
     * @param Renderer     $renderer  Renderer.
     */
    public function __construct( DocTemplates $templates, Renderer $renderer ) {
        $this->templates = $templates;
        $this->renderer  = $renderer;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        // After the templates of weDocs, weDocs Pro and Elementor.
        add_filter( 'template_include', [ $this, 'show_canvas' ], 1000 );
    }

    /**
     * Draw the doc that is open, in the template the block names.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $attributes Attributes of the block.
     *
     * @return string '' where no doc is open, and in the text of a doc.
     */
    public function render( array $attributes ): string {
        if ( $this->drawn || ! is_singular( 'docs' ) || doing_filter( 'the_content' ) ) {
            return '';
        }

        $this->drawn = true;
        $html        = $this->page( (string) ( $attributes['template'] ?? '' ) );

        return '<div ' . get_block_wrapper_attributes() . ">$html</div>";
    }

    /**
     * Draw the doc that is open.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $template Template, '' for the one of the settings.
     *
     * @return string
     */
    private function page( string $template ): string {
        global $post;

        $this->templates->choose_article( $template );

        // From here on the page is the one of single-docs.php, for whatever asks.
        add_filter( 'wedocs_single_doc_renderer', static fn() => 'legacy', 100 );

        $before = $post;
        $post   = get_queried_object(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- set back below.
        setup_postdata( $post );

        /**
         * Filters what loads the look of the doc page and prints the page, for an
         * add-on with a page of its own.
         *
         * @since WEDOCS_SINCE
         *
         * @param array{look: callable, page: callable} $draw Without arguments, both.
         */
        $draw = apply_filters(
            'wedocs_doc_page',
            [
                'look' => fn() => $this->renderer->enqueue_single_doc(),
                'page' => static fn() => wedocs_get_template_part( 'doc', 'page' ),
            ]
        );

        ob_start();
        $draw['look']();
        do_action( 'wedocs_before_main_content' );
        $draw['page']();
        do_action( 'wedocs_after_main_content' );
        $html = (string) ob_get_clean();

        $post = $before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

        if ( $post instanceof \WP_Post ) {
            setup_postdata( $post );
        }

        return $html;
    }

    /**
     * Show the doc page alone, without the header and footer of the theme, for the block in the editor.
     *
     * For `template_include`. Only in a preview, which DocTemplates::tried() checks.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $file Template that was found.
     *
     * @return string
     */
    public function show_canvas( $file ) {
        if ( ! isset( $_GET[ self::CANVAS ] ) || ! is_singular( 'docs' ) || ! $this->templates->tried() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tried() checks it.
            return $file;
        }

        // A picture of the page has no use for the chat of weDocs Pro.
        add_action( 'wp_enqueue_scripts', static fn() => wp_dequeue_script( 'wedocs-pro-frontend-js' ), 100 );

        return wedocs()->template_path() . 'doc-page-canvas.php';
    }
}
