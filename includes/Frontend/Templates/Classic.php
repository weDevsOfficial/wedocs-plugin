<?php

namespace WeDevs\WeDocs\Frontend\Templates;

/**
 * The single doc page as it is without a choice.
 *
 * @since WEDOCS_SINCE
 */
class Classic extends ArticleTemplate {

    /**
     * {@inheritDoc}
     */
    public function id(): string {
        return 'classic';
    }

    /**
     * {@inheritDoc}
     */
    public function has_dark(): bool {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    public function label(): string {
        return __( 'Classic', 'wedocs' );
    }
}
