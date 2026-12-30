<?php

namespace WeDevs\WeDocs\Models;

use WeDevs\WeDocs\Abstracts\BaseModel;

/**
 * A doc, a section or an article: they are one post type, told apart by their
 * place in the tree.
 *
 * Its content is left out on purpose, so nothing built from a model can leak it.
 *
 * @since WEDOCS_SINCE
 */
class Doc extends BaseModel {

    /**
     * Post type.
     *
     * @var string
     */
    const POST_TYPE = 'docs';

    /**
     * Statuses the admin screens list.
     *
     * @var string[]
     */
    const LISTED_STATUSES = [ 'publish', 'draft', 'pending', 'future', 'private' ];

    /**
     * How many levels there can be inside a doc. Its sections are the first.
     *
     * @since WEDOCS_SINCE
     */
    const MAX_LEVELS = 7;

    /**
     * Get the title as it is stored.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_title(): string {
        return (string) $this->get_prop( 'title', '' );
    }

    /**
     * Get the title as text, for a client that escapes it itself.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_plain_title(): string {
        return html_entity_decode( wp_strip_all_tags( $this->get_title() ), ENT_QUOTES, 'UTF-8' );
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
     * Get the slug.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_slug(): string {
        return (string) $this->get_prop( 'slug', '' );
    }

    /**
     * Get the id of the doc or section above, 0 at the top.
     *
     * @since WEDOCS_SINCE
     *
     * @return int
     */
    public function get_parent(): int {
        return (int) $this->get_prop( 'parent', 0 );
    }

    /**
     * Get the position among its siblings.
     *
     * @since WEDOCS_SINCE
     *
     * @return int
     */
    public function get_menu_order(): int {
        return (int) $this->get_prop( 'menu_order', 0 );
    }

    /**
     * Get the time of the last change, as the database holds it.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_modified(): string {
        return (string) $this->get_prop( 'modified', '' );
    }

    /**
     * When the doc was last changed, in GMT.
     *
     * @since WEDOCS_SINCE
     *
     * @return string MySQL date.
     */
    public function get_modified_gmt(): string {
        return (string) $this->get_prop( 'modified_gmt', '' );
    }

    /**
     * Who changed the doc last.
     *
     * @since WEDOCS_SINCE
     *
     * @return int User ID.
     */
    public function get_editor_id(): int {
        return (int) $this->get_prop( 'editor_id', 0 );
    }

    /**
     * Get the number of approved comments.
     *
     * @since WEDOCS_SINCE
     *
     * @return int
     */
    public function get_comment_count(): int {
        return (int) $this->get_prop( 'comment_count', 0 );
    }

    /**
     * Get the Dokan vendor flag as it is stored: '1', '0' or ''.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_vendor_flag(): string {
        return (string) $this->get_prop( 'vendor_flag', '' );
    }

    /**
     * Get the name of its icon, '' for none. See Frontend\Icons.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function get_icon(): string {
        return (string) $this->get_prop( 'icon', '' );
    }
}
