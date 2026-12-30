<?php

namespace WeDevs\WeDocs\Frontend\Templates;

use WeDevs\WeDocs\Frontend\Renderer;

/**
 * The single doc page with small type and little room between things, for long
 * technical docs.
 *
 * @since WEDOCS_SINCE
 */
class Compact extends ArticleTemplate {

    /**
     * {@inheritDoc}
     */
    public function id(): string {
        return 'compact';
    }

    /**
     * {@inheritDoc}
     */
    public function label(): string {
        return __( 'Compact', 'wedocs' );
    }

    /**
     * {@inheritDoc}
     */
    public function style(): string {
        return Renderer::template_style( 'wedocs-article-compact', WEDOCS_PATH . '/assets/dist/', WEDOCS_ASSETS . '/dist/', 'article-compact', 'wedocs-single-doc' );
    }
}
