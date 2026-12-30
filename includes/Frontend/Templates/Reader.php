<?php

namespace WeDevs\WeDocs\Frontend\Templates;

use WeDevs\WeDocs\Frontend\Renderer;

/**
 * The single doc page as one calm column. The list of docs opens as a drawer
 * from a bar on top, which shows how far the reader is, too.
 *
 * @since WEDOCS_SINCE
 */
class Reader extends ArticleTemplate {

    /**
     * {@inheritDoc}
     */
    public function id(): string {
        return 'reader';
    }

    /**
     * {@inheritDoc}
     */
    public function label(): string {
        return __( 'Reader', 'wedocs' );
    }

    /**
     * {@inheritDoc}
     */
    public function style(): string {
        return Renderer::template_style( 'wedocs-article-reader', WEDOCS_PATH . '/assets/dist/', WEDOCS_ASSETS . '/dist/', 'article-reader', 'wedocs-single-doc' );
    }
}
