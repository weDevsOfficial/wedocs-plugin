<?php

namespace WeDevs\WeDocs\Frontend\Templates;

use WeDevs\WeDocs\Frontend\DocsHomePart;

/**
 * Each doc as a card with its sections, the look weDocs always had.
 *
 * @since WEDOCS_SINCE
 */
class Cards extends HomeTemplate {

    /**
     * {@inheritDoc}
     */
    public function id(): string {
        return 'cards';
    }

    /**
     * {@inheritDoc}
     */
    public function label(): string {
        return __( 'Cards', 'wedocs' );
    }

    /**
     * {@inheritDoc}
     */
    public function options(): array {
        return [ 'icons' ];
    }

    /**
     * {@inheritDoc}
     */
    public function part(): string {
        return 'docs-home';
    }

    /**
     * None: the card has a page of its own, which stays as it was.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[]
     */
    protected function fallback_icon(): array {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    public function css_class(): string {
        return '';
    }

    /**
     * {@inheritDoc}
     */
    public function html( array $data ): array {
        return DocsHomePart::html( $data );
    }
}
