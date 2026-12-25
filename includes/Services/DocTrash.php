<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Stores\DocStore;

/**
 * Move a doc's sections and articles to Trash together with it, and bring them
 * back or delete them with it.
 *
 * The rules hang on the hooks of WordPress, so they run for every way a doc is
 * trashed or restored.
 *
 * @since WEDOCS_SINCE
 */
class DocTrash implements Hookable {

    /**
     * Doc store.
     *
     * @var DocStore
     */
    private $store;

    /**
     * Whether descendants are being trashed right now.
     *
     * Trashing a section inside the loop fires the hook again; the outer call
     * already covers its articles.
     *
     * @var bool
     */
    private $trashing = false;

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
     * Follow every doc that goes to Trash, comes back or is deleted.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'wp_trash_post', [ $this, 'trash_descendants' ] );
        add_action( 'untrashed_post', [ $this, 'untrash_descendants' ] );
        add_filter( 'wp_untrash_post_status', [ $this, 'keep_previous_status' ], 10, 3 );
        add_action( 'before_delete_post', [ $this, 'delete_descendants' ] );
    }

    /**
     * Everything that shares the fate of a doc: what is below it, or what went
     * to Trash with it.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return Doc[]
     */
    public function branch( int $id ): array {
        return $this->store->find_many( array_merge( $this->store->descendant_ids( [ $id ] ), $this->store->trashed_with( $id ) ) );
    }

    /**
     * Move a doc to Trash, with everything below it.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return Doc|\WP_Error
     */
    public function trash( int $id ) {
        // With Trash switched off, WordPress would delete the doc for good and
        // leave its sections behind.
        if ( ! EMPTY_TRASH_DAYS ) {
            return new \WP_Error( 'wedocs_trash_disabled', __( 'Trash is switched off on this site. Delete the doc permanently instead.', 'wedocs' ), [ 'status' => 501 ] );
        }

        if ( $this->is_trashed( $id ) ) {
            return new \WP_Error( 'wedocs_doc_in_trash', __( 'This doc is already in Trash.', 'wedocs' ), [ 'status' => 409 ] );
        }

        if ( ! $this->store->trash( $id ) ) {
            return new \WP_Error( 'wedocs_doc_not_trashed', __( 'The doc could not be moved to Trash.', 'wedocs' ), [ 'status' => 500 ] );
        }

        return $this->store->find( $id );
    }

    /**
     * Take a doc out of Trash, with everything that went there with it.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return Doc|\WP_Error
     */
    public function restore( int $id ) {
        if ( ! $this->is_trashed( $id ) ) {
            return new \WP_Error( 'wedocs_doc_not_in_trash', __( 'This doc is not in Trash.', 'wedocs' ), [ 'status' => 409 ] );
        }

        // No list shows a doc whose parent is in Trash, so it would be lost from sight.
        if ( $this->is_trashed( $this->store->find( $id )->get_parent() ) ) {
            return new \WP_Error( 'wedocs_parent_in_trash', __( 'The doc above this one is in Trash. Restore that one first.', 'wedocs' ), [ 'status' => 409 ] );
        }

        if ( ! $this->store->untrash( $id ) ) {
            return new \WP_Error( 'wedocs_doc_not_restored', __( 'The doc could not be restored.', 'wedocs' ), [ 'status' => 500 ] );
        }

        return $this->store->find( $id );
    }

    /**
     * Delete a doc for good, with everything below it.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return Doc|\WP_Error The doc as it was.
     */
    public function delete( int $id ) {
        $doc = $this->store->find( $id );

        // From the bottom up: WordPress moves the children of a deleted post
        // up to its parent.
        foreach ( array_reverse( $this->branch( $id ) ) as $child ) {
            $this->store->delete( $child->get_id() );
        }

        if ( ! $this->store->delete( $id ) ) {
            return new \WP_Error( 'wedocs_doc_not_deleted', __( 'The doc could not be deleted.', 'wedocs' ), [ 'status' => 500 ] );
        }

        return $doc;
    }

    /**
     * Trash every section and article below a doc that is being trashed.
     *
     * Content already in Trash keeps its own mark, so it stays with whatever
     * was trashed first. For `wp_trash_post`.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $post_id Post being trashed.
     *
     * @return void
     */
    public function trash_descendants( $post_id ) {
        if ( $this->trashing || ! $this->store->find( (int) $post_id ) ) {
            return;
        }

        $this->trashing = true;

        foreach ( $this->store->descendant_ids( [ (int) $post_id ] ) as $child_id ) {
            $this->store->set_trashed_by( $child_id, (int) $post_id );
            $this->store->trash( $child_id );
        }

        $this->trashing = false;
    }

    /**
     * Restore the content that went to Trash with a restored doc.
     *
     * For `untrashed_post`.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $post_id Restored post.
     *
     * @return void
     */
    public function untrash_descendants( $post_id ) {
        if ( ! $this->store->find( (int) $post_id ) ) {
            return;
        }

        $this->store->set_trashed_by( (int) $post_id, 0 );
        $this->restore_slug( (int) $post_id );

        foreach ( $this->store->trashed_with( (int) $post_id ) as $child_id ) {
            $this->store->untrash( $child_id );
            $this->store->set_trashed_by( $child_id, 0 );
            $this->restore_slug( $child_id );
        }
    }

    /**
     * Content restored along with its doc gets its old status back, instead
     * of the draft WordPress gives every restored post.
     *
     * For `wp_untrash_post_status`.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $new_status      Status WordPress picked.
     * @param int    $post_id         Post being restored.
     * @param string $previous_status Status before it was trashed.
     *
     * @return string
     */
    public function keep_previous_status( $new_status, $post_id, $previous_status ) {
        if ( ! $previous_status || ! $this->store->find( (int) $post_id ) ) {
            return $new_status;
        }

        // Content trashed with a doc that is still in Trash keeps WordPress's draft.
        return $this->is_trashed( $this->store->trashed_by( (int) $post_id ) ) ? $new_status : $previous_status;
    }

    /**
     * Permanently delete the content that went to Trash with a doc when that
     * doc is permanently deleted.
     *
     * For `before_delete_post`.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $post_id Post being deleted.
     *
     * @return void
     */
    public function delete_descendants( $post_id ) {
        if ( ! $this->store->find( (int) $post_id ) ) {
            return;
        }

        foreach ( $this->store->trashed_with( (int) $post_id ) as $child_id ) {
            $this->store->delete( $child_id );
        }
    }

    /**
     * Whether a doc is in Trash.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return bool
     */
    private function is_trashed( int $id ): bool {
        $doc = $this->store->find( $id );

        return $doc && 'trash' === $doc->get_status();
    }

    /**
     * Drop the "__trashed" suffix WordPress can leave on a restored post's slug
     * (e.g. a pending doc with no saved slug).
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return void
     */
    private function restore_slug( int $id ): void {
        $doc = $this->store->find( $id );

        if ( ! $doc || false === strpos( $doc->get_slug(), '__trashed' ) ) {
            return;
        }

        $slug = preg_replace( '/__trashed(-\d+)?$/', '', $doc->get_slug() );

        // Saving makes the slug unique among its siblings.
        $this->store->update( new Doc( $id, [ 'slug' => '' === $slug ? sanitize_title( $doc->get_title() ) : $slug ] ) );
    }
}
