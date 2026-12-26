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
    public function has_dark(): bool {
        return false;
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
     * Two columns fit beside each other in the column of a post, as they always did. More do not.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $data See data().
     *
     * @return string
     */
    public function css_class( array $data ): string {
        return $data['columns'] > 2 ? parent::css_class( $data ) : '';
    }

    /**
     * {@inheritDoc}
     */
    public function html( array $data ): array {
        return DocsHomePart::html( $data );
    }
}
