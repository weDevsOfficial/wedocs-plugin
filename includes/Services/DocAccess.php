<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\DocStore;

/**
 * Whether the current user may read one doc, and work on the docs at all.
 *
 * Reading is the rule of DocVisibility, asked for one doc. DocVisibility finds everything a
 * user may not see, which a query needs; for one doc it is enough to look at the
 * docs above it. This also judges the doc itself, and sees an unpublished doc of
 * a vendor, which DocVisibility misses for a user without `edit_docs`.
 *
 * @since WEDOCS_SINCE
 */
class DocAccess {

    /**
     * Doc store.
     *
     * @var DocStore
     */
    private $store;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocStore $store Doc store.
     */
    public function __construct( DocStore $store ) {
        $this->store = $store;
    }

    /**
     * Whether a doc and every doc above it is published, or readable by the current user.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return bool
     */
    public function can_read( int $doc_id ): bool {
        foreach ( array_merge( [ $doc_id ], $this->store->ancestor_ids( $doc_id ) ) as $id ) {
            if ( 'publish' !== get_post_status( $id ) && ! current_user_can( 'read_post', $id ) ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the current user may open the list of docs: whoever opens the weDocs admin screen.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function can_list(): bool {
        /**
         * Filters who may open the list of docs.
         *
         * An add-on that lets more users in names the docs they must not see with `wedocs_unlisted_doc_ids`.
         *
         * @since WEDOCS_SINCE
         *
         * @param bool $can_list Whether the current user may.
         */
        return (bool) apply_filters( 'wedocs_user_can_list_docs', current_user_can( wedocs_get_publish_cap() ) || current_user_can( 'edit_docs' ) );
    }

    /**
     * Whether the current user may start a new doc. A section or an article goes into a doc they may edit.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function can_create(): bool {
        /**
         * Filters who may start a new doc.
         *
         * @since WEDOCS_SINCE
         *
         * @param bool $can_create Whether the current user may.
         */
        return current_user_can( 'edit_docs' ) && apply_filters( 'wedocs_user_can_create_docs', true );
    }
}
