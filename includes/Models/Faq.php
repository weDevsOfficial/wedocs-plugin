<?php

namespace WeDevs\WeDocs\Models;

use WeDevs\WeDocs\Abstracts\BaseModel;

/**
 * A question and its answer.
 *
 * @since WEDOCS_SINCE
 */
class Faq extends BaseModel {

    /**
     * Post type.
     *
     * @var string
     */
    const POST_TYPE = 'wedocs_faq';

    /**
     * Get the question as it is stored.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_question(): string {
        return (string) $this->get_prop( 'question', '' );
    }

    /**
     * Get the answer as it is stored: HTML, or blocks.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_answer(): string {
        return (string) $this->get_prop( 'answer', '' );
    }

    /**
     * Get the post status.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_status(): string {
        return (string) $this->get_prop( 'status', '' );
    }

    /**
     * Get the position among the questions of its group.
     *
     * @since WEDOCS_SINCE
     *
     * @return int
     */
    public function get_menu_order(): int {
        return (int) $this->get_prop( 'menu_order', 0 );
    }

    /**
     * When the question was last changed, in GMT.
     *
     * @since WEDOCS_SINCE
     *
     * @return string MySQL date.
     */
    public function get_modified_gmt(): string {
        return (string) $this->get_prop( 'modified_gmt', '' );
    }

    /**
     * Whether readers see the answer without a click.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_open(): bool {
        return (bool) $this->get_prop( 'open', false );
    }

    /**
     * Get the ids of the groups the question is in.
     *
     * @since WEDOCS_SINCE
     *
     * @return int[]
     */
    public function get_groups(): array {
        return $this->get_prop( 'groups', [] );
    }
}
