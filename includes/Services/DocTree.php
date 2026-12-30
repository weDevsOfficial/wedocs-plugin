<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Stores\DocStore;

/**
 * The tree of docs, sections and articles: reading it, and changing what is
 * where, in which order and in which status.
 *
 * @since WEDOCS_SINCE
 */
class DocTree {

    /**
     * Doc store.
     *
     * @var DocStore
     */
    private $store;

    /**
     * Doc access.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Whether vendor flags are being written right now.
     *
     * @var bool
     */
    private $spreading = false;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocStore  $store  Doc store.
     * @param DocAccess $access Doc access.
     */
    public function __construct( DocStore $store, DocAccess $access ) {
        $this->store  = $store;
        $this->access = $access;
    }

    /**
     * Get one doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return Doc|null
     */
    public function get( int $id ): ?Doc {
        return $this->store->find( $id );
    }

    /**
     * Get one page of root docs with the number of sections and articles in each.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args See DocStore::query().
     *
     * @return array{items: Doc[], total: int, counts: array<int, array{sections: int, articles: int}>}
     */
    public function roots( array $args ): array {
        $page = $this->store->query( $this->listed( $args ) );
        $ids  = [];

        foreach ( $page['items'] as $doc ) {
            $ids[] = $doc->get_id();
        }

        // Whatever the list is narrowed to, a doc counts all of its content.
        $page['counts'] = $this->store->descendant_counts( $ids, [ 'trash' ] === $args['statuses'] ? [ 'trash' ] : Doc::LISTED_STATUSES );

        return $page;
    }

    /**
     * Get everything below a doc or section that the current user may read.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return Doc[] Level by level, siblings in their order.
     */
    public function below( int $id ): array {
        return $this->readable_below( [ $id ] );
    }

    /**
     * One page of the docs with everything in them that the current user may read, for the board.
     *
     * A doc the current user may not edit comes without its sections: its tree
     * is closed to them too.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args See DocStore::query().
     *
     * @return array {
     *     @type Doc[]   $items    The docs.
     *     @type int     $total    Docs on all pages.
     *     @type array[] $children Parent ID => the Docs right below it, in order.
     *     @type array[] $editors  See DocStore::editors().
     * }
     */
    public function board( array $args ): array {
        $page     = $this->store->query( $this->listed( $args ) );
        $open     = [];
        $children = [];

        foreach ( $page['items'] as $doc ) {
            if ( current_user_can( 'edit_post', $doc->get_id() ) ) {
                $open[] = $doc->get_id();
            }
        }

        $below = $this->readable_below( $open );

        foreach ( $below as $doc ) {
            $children[ $doc->get_parent() ][] = $doc;
        }

        return $page + [
            'children' => $children,
            'editors'  => $this->store->editors( $below ),
        ];
    }

    /**
     * Create a doc, section or article.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $fields Values by the names a Doc carries them under.
     *
     * @return Doc|\WP_Error
     */
    public function create( array $fields ) {
        $parent = $fields['parent'] ?? 0;

        if ( $parent && ! $this->can_hold( $parent ) ) {
            return $this->invalid_parent();
        }

        if ( $this->access->is_too_deep( $parent ) ) {
            return $this->access->too_deep();
        }

        // At the end, unless the request names a place.
        $fields += [ 'menu_order' => $this->store->next_position( $parent ) ];

        $doc = $this->saved( $this->store->create( new Doc( 0, $this->with_vendor_flag( $fields, $parent ) ) ) );

        if ( ! is_wp_error( $doc ) ) {
            /**
             * Fires when a doc, section or article was created in the admin app.
             *
             * @since WEDOCS_SINCE
             *
             * @param int $id     Post ID.
             * @param int $parent Post ID of the one above, 0 for a doc.
             */
            do_action( 'wedocs_doc_created', $doc->get_id(), $parent );
        }

        return $doc;
    }

    /**
     * Change some values of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int   $id     Post ID.
     * @param array $fields Values by the names a Doc carries them under. The others stay.
     * @param array $seen   See changed_since().
     *
     * @return Doc|\WP_Error
     */
    public function update( int $id, array $fields, array $seen = [] ) {
        $doc = $this->store->find( $id );

        // Changing the status here would leave the marks of Trash behind.
        if ( 'trash' === $doc->get_status() ) {
            return new \WP_Error( 'wedocs_doc_in_trash', __( 'This doc is in Trash. Restore it first.', 'wedocs' ), [ 'status' => 409 ] );
        }

        $parent = $fields['parent'] ?? $doc->get_parent();

        if ( $parent && $parent !== $doc->get_parent() ) {
            if ( ! $this->can_hold( $parent, $id ) ) {
                return $this->invalid_parent();
            }

            if ( $this->access->is_too_deep( $parent, $id ) ) {
                return $this->access->too_deep();
            }
        }

        if ( $this->changed_since( $seen ) ) {
            return $this->outdated();
        }

        $moved  = $parent !== $doc->get_parent() || isset( $fields['vendor_flag'] );
        $fields = $this->with_vendor_flag( $fields, $parent );
        $saved  = $this->store->update( new Doc( $id, $fields ) );

        if ( $moved && isset( $fields['vendor_flag'] ) && ! is_wp_error( $saved ) ) {
            $this->spread_vendor_flag( $id, $fields['vendor_flag'] );
        }

        return $this->saved( $saved );
    }

    /**
     * Give everything below a doc the vendor flag of that doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $id   Post ID.
     * @param string $flag '1' or '0'.
     *
     * @return void
     */
    public function spread_vendor_flag( int $id, string $flag ): void {
        // Writing a flag asks for this again, for the one it was written on.
        if ( $this->spreading || ! $this->store->find( $id ) ) {
            return;
        }

        $this->spreading = true;

        // Those in Trash too: they come back below this doc.
        foreach ( $this->store->find_many( $this->store->descendant_ids( [ $id ], array_merge( Doc::LISTED_STATUSES, [ 'trash' ] ) ) ) as $below ) {
            if ( $below->get_vendor_flag() !== $flag ) {
                $this->store->set_vendor_flag( $below->get_id(), $flag );
            }
        }

        $this->spreading = false;
    }

    /**
     * Give a section or an article the vendor flag of the doc it belongs to: it may have come from another one.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return void
     */
    public function take_vendor_flag( int $id ): void {
        $doc = $this->store->find( $id );

        if ( $doc && $doc->get_parent() ) {
            $this->store->set_vendor_flag( $id, $this->with_vendor_flag( [], $doc->get_parent() )['vendor_flag'] );
        }
    }

    /**
     * Put docs in the order given.
     *
     * One the current user may not edit is skipped and keeps its place in the
     * count, so the others still land where the user dropped them.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids    Post IDs, first to last.
     * @param int   $offset Position of the first one: the docs on the pages before.
     * @param array $seen   See changed_since().
     *
     * @return int[]|\WP_Error IDs of the docs that are in their place now.
     */
    public function reorder( array $ids, int $offset, array $seen = [] ) {
        $docs = $this->editable( $ids );

        if ( ! $docs ) {
            return $this->nothing_editable();
        }

        if ( $this->changed_since( $seen ) ) {
            return $this->outdated();
        }

        $updated = [];

        foreach ( $docs as $position => $doc ) {
            // One that is in its place already is not saved: its last change is not today.
            $updated[] = $doc->get_menu_order() === $offset + $position
                ? $doc->get_id()
                : $this->store->update( new Doc( $doc->get_id(), [ 'menu_order' => $offset + $position ] ) );
        }

        return array_values( array_filter( $updated, 'is_int' ) );
    }

    /**
     * Publish docs or make them private, with everything below them.
     *
     * Drafts and other unpublished content stay as they are, and so does what
     * the current user may not edit.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[]  $ids    Post IDs.
     * @param string $status `publish` or `private`.
     *
     * @return int[]|\WP_Error IDs of the docs that were written.
     */
    public function set_status( array $ids, string $status ) {
        $docs = $this->editable( $ids );

        if ( ! $docs ) {
            return $this->nothing_editable();
        }

        $ids = [];

        foreach ( $docs as $doc ) {
            $ids[] = $doc->get_id();
        }

        $updated = [];

        foreach ( $this->editable( array_unique( array_merge( $ids, $this->store->descendant_ids( $ids ) ) ) ) as $doc ) {
            if ( in_array( $doc->get_status(), [ 'publish', 'private' ], true ) ) {
                $updated[] = $this->store->update( new Doc( $doc->get_id(), [ 'status' => $status ] ) );
            }
        }

        return array_values( array_filter( $updated, 'is_int' ) );
    }

    /**
     * Get the ID of the doc at the top of the tree a doc is in.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return int The ID itself for a root doc, 0 when the tree has no top (two docs are each other's parent).
     */
    public function root_id( int $id ): int {
        $ancestors = $this->store->ancestor_ids( $id );
        $root_id   = $ancestors ? end( $ancestors ) : $id;
        $root      = $this->store->find( $root_id );

        return $root && $root->get_parent() ? 0 : $root_id;
    }

    /**
     * Get the published docs of a tree in the order a reader sees them in the
     * sidebar: a doc, then everything below it, then its next sibling.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $root_id Post ID of the root doc.
     *
     * @return object[] Objects with ID and post_title.
     */
    public function reading_order( int $root_id ): array {
        if ( ! $root_id ) {
            return [];
        }

        $children = [];

        foreach ( $this->store->published_rows() as $row ) {
            $children[ (int) $row->post_parent ][] = $row;
        }

        $order = [];
        $root  = $this->store->find( $root_id );

        if ( $root && 'publish' === $root->get_status() ) {
            $order[] = (object) [
                'ID'         => $root_id,
                'post_title' => $root->get_title(),
            ];
        }

        $walk = static function ( $id ) use ( &$walk, &$order, $children ) {
            foreach ( $children[ $id ] ?? [] as $child ) {
                $order[] = $child;
                $walk( (int) $child->ID );
            }
        };

        $walk( $root_id );

        return $order;
    }

    /**
     * Get the docs before and after a doc in the reading order of its tree.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return array{next: object|null, prev: object|null}
     */
    public function neighbours( int $id ): array {
        $order = $this->store->find( $id ) ? $this->reading_order( $this->root_id( $id ) ) : [];
        $index = array_search( $id, array_map( 'intval', wp_list_pluck( $order, 'ID' ) ), true );

        return [
            'next' => false === $index ? null : ( $order[ $index + 1 ] ?? null ),
            'prev' => false === $index ? null : ( $order[ $index - 1 ] ?? null ),
        ];
    }

    /**
     * Filters of a list, with the docs that an add-on keeps from the current user.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args See DocStore::query().
     *
     * @return array
     */
    private function listed( array $args ): array {
        $unpublished = array_diff( $args['statuses'], [ 'publish' ] );
        // Trash lists sections and articles too, the others only what is at the top.
        $parent     = in_array( 'trash', $unpublished, true ) ? null : 0;
        $unreadable = array_filter( $unpublished ? $this->store->unpublished_ids( $unpublished, $parent ) : [], static fn( $id ) => ! current_user_can( 'read_post', $id ) );

        /**
         * Filters the docs that are left out of the list for the current user.
         *
         * @since WEDOCS_SINCE
         *
         * @param int[]    $ids      Post IDs.
         * @param string[] $statuses Statuses the list is made of.
         */
        return $args + [ 'exclude' => array_map( 'absint', (array) apply_filters( 'wedocs_unlisted_doc_ids', array_values( $unreadable ), $args['statuses'] ) ) ];
    }

    /**
     * Everything below some docs that the current user may read.
     *
     * One section can be closed to who may edit the doc it is in.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Post IDs.
     *
     * @return Doc[] Level by level, siblings in their order.
     */
    private function readable_below( array $ids ): array {
        return array_values(
            array_filter(
                $this->store->find_many( $this->store->descendant_ids( $ids, Doc::LISTED_STATUSES ) ),
                fn( Doc $doc ) => $this->access->can_read( $doc->get_id() )
            )
        );
    }

    /**
     * Whether docs were moved since a client loaded them.
     *
     * One that was added since does not count: it stays where it is.
     *
     * @since WEDOCS_SINCE
     *
     * @param array[] $seen What the client shows: the `ids` right below a `parent`, in their order.
     *
     * @return bool
     */
    private function changed_since( array $seen ): bool {
        foreach ( $seen as [ 'parent' => $parent, 'ids' => $ids ] ) {
            $now = [];

            foreach ( $this->readable_below( [ $parent ] ) as $doc ) {
                if ( $doc->get_parent() === $parent && in_array( $doc->get_id(), $ids, true ) ) {
                    $now[] = $doc->get_id();
                }
            }

            if ( $now !== $ids ) {
                return true;
            }
        }

        return false;
    }

    /**
     * The docs among some IDs that the current user may edit.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Post IDs.
     *
     * @return Doc[] Keyed by the keys of $ids.
     */
    private function editable( array $ids ): array {
        return array_filter(
            $this->store->find_many( $ids ),
            static function ( Doc $doc ) {
                return current_user_can( 'edit_post', $doc->get_id() );
            }
        );
    }

    /**
     * Whether a doc may be put under another one.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $parent_id Post ID of the one above.
     * @param int $id        Post ID of the doc to move, 0 for a new one.
     *
     * @return bool
     */
    private function can_hold( int $parent_id, int $id = 0 ): bool {
        $parent = $this->store->find( $parent_id );

        return $parent
            && 'trash' !== $parent->get_status()
            // Not under itself or its own content. WordPress would silently move it to the top.
            && $parent_id !== $id
            && ! in_array( $id, $this->store->ancestor_ids( $parent_id ), true );
    }

    /**
     * A section or article always carries the vendor flag of the doc it belongs to.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $fields    Values about to be saved.
     * @param int   $parent_id Post ID of the one above, 0 for a root doc.
     *
     * @return array
     */
    private function with_vendor_flag( array $fields, int $parent_id ): array {
        if ( $parent_id ) {
            $root                  = $this->store->find( $this->root_id( $parent_id ) );
            $fields['vendor_flag'] = $root && '1' === $root->get_vendor_flag() ? '1' : '0';
        }

        return $fields;
    }

    /**
     * Get the doc that was saved, or an error a client can show.
     *
     * @since WEDOCS_SINCE
     *
     * @param int|\WP_Error $id What the store answered.
     *
     * @return Doc|\WP_Error
     */
    private function saved( $id ) {
        // The error of WordPress carries the database message, which is not for the client.
        return is_wp_error( $id )
            ? new \WP_Error( 'wedocs_doc_not_saved', __( 'The doc could not be saved. Please try again.', 'wedocs' ), [ 'status' => 500 ] )
            : $this->store->find( $id );
    }

    /**
     * The error for a parent that cannot hold the doc.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error
     */
    private function invalid_parent(): \WP_Error {
        return new \WP_Error( 'wedocs_invalid_parent', __( 'The doc cannot be placed there. Choose another doc or section.', 'wedocs' ), [ 'status' => 400 ] );
    }

    /**
     * The error for a move in a list that is out of date.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error
     */
    private function outdated(): \WP_Error {
        return new \WP_Error( 'wedocs_docs_changed', __( 'Nothing was moved: the docs were changed in another window or by another user. This is how they are now.', 'wedocs' ), [ 'status' => 409 ] );
    }

    /**
     * The error for a request that names no doc the current user may edit.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error
     */
    private function nothing_editable(): \WP_Error {
        return new \WP_Error( 'wedocs_permission_failure', __( 'You are not allowed to change these docs.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
    }
}
