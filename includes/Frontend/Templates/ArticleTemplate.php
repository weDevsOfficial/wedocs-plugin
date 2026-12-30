<?php

namespace WeDevs\WeDocs\Frontend\Templates;

use WeDevs\WeDocs\Frontend\Html;

/**
 * A look of the single doc page that weDocs draws in PHP.
 *
 * The markup is that of templates/single-docs.php, or of the one of weDocs Pro.
 * A template is a stylesheet for `body.wedocs-article--{id}`, which loads after
 * the one of the page, and what it puts above the doc.
 *
 * @since WEDOCS_SINCE
 */
abstract class ArticleTemplate {

    /**
     * Get the name it is stored under.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    abstract public function id(): string;

    /**
     * Get the name in the settings.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    abstract public function label(): string;

    /**
     * Get the handle of its own stylesheet, registered. It depends on `wedocs-single-doc`.
     *
     * @since WEDOCS_SINCE
     *
     * @return string '' for none.
     */
    public function style(): string {
        return '';
    }

    /**
     * Whether it has a dark look too, which weDocs Pro brings.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function has_dark(): bool {
        return true;
    }

    /**
     * Draw what stands above the doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post $doc The doc that is shown.
     *
     * @return Html|null
     */
    public function top( \WP_Post $doc ): ?Html {
        return null;
    }
}
