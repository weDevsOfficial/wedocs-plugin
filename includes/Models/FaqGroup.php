<?php

namespace WeDevs\WeDocs\Models;

use WeDevs\WeDocs\Abstracts\BaseModel;

/**
 * A group of questions.
 *
 * @since WEDOCS_SINCE
 */
class FaqGroup extends BaseModel {

    /**
     * Taxonomy.
     *
     * @var string
     */
    const TAXONOMY = 'wedocs_faq_group';

    /**
     * Get the name as plain text.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_name(): string {
        return (string) $this->get_prop( 'name', '' );
    }

    /**
     * Get the position among the groups.
     *
     * @since WEDOCS_SINCE
     *
     * @return int
     */
    public function get_order(): int {
        return (int) $this->get_prop( 'order', 0 );
    }

    /**
     * Whether readers see the group.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_active(): bool {
        return (bool) $this->get_prop( 'active', true );
    }

    /**
     * Get the id of the picture beside the name, 0 for none.
     *
     * @since WEDOCS_SINCE
     *
     * @return int
     */
    public function get_icon(): int {
        return (int) $this->get_prop( 'icon', 0 );
    }

    /**
     * Get the address of that picture, empty for none.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_icon_url(): string {
        return (string) $this->get_prop( 'icon_url', '' );
    }
}
