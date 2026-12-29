<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Stores\DocStore;

/**
 * Whether the current user may read one doc, and work on the docs at all.
 *
 * Reading is the rule of DocVisibility, asked for one doc. DocVisibility finds everything a
 * user may not see, which a query needs; for one doc it is enough to look at the
 * docs above it. This also judges the doc itself.
 *
 * @since WEDOCS_SINCE
 */
class DocAccess implements Hookable {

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
     * Hold the ways of WordPress to a new doc to the same rule as the admin app.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_filter( 'rest_pre_insert_docs', [ $this, 'check_place' ] );
        add_action( 'load-post-new.php', [ $this, 'refuse_new_doc' ] );
        add_action( 'admin_bar_menu', [ $this, 'hide_new_doc' ], 100 );
    }

    /**
     * Whether a doc and every doc above it is published, or readable by a user,
     * and none of them is for Dokan vendors only.
     *
     * @since WEDOCS_SINCE
     *
     * @param int      $doc_id  Post ID.
     * @param int|null $user_id User, 0 for a visitor. Defaults to the current user.
     *
     * @return bool
     */
    public function can_read( int $doc_id, ?int $user_id = null ): bool {
        foreach ( array_merge( [ $doc_id ], $this->store->ancestor_ids( $doc_id ) ) as $id ) {
            if ( $this->store->is_for_vendors( $id ) && ! $this->can_read_vendor_doc( $id, $user_id ) ) {
                return false;
            }

            if ( 'publish' === get_post_status( $id ) ) {
                continue;
            }

            if ( ! ( null === $user_id ? current_user_can( 'read_post', $id ) : user_can( $user_id, 'read_post', $id ) ) ) {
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

    /**
     * Whether the current user may put a doc in a place: below one they may
     * edit, or at the top, which makes it a new doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $parent_id Post ID of the one above, 0 for the top.
     *
     * @return bool
     */
    public function can_place( int $parent_id ): bool {
        return $parent_id ? current_user_can( 'edit_post', $parent_id ) : $this->can_create();
    }

    /**
     * Whether the current user may list the docs of Dokan vendors: vendors and administrators.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function can_list_vendor_docs(): bool {
        return current_user_can( 'dokandar' ) || current_user_can( 'manage_options' );
    }

    /**
     * Whether the current user finds the docs of Dokan vendors in every list of the site: who works on the docs.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function finds_vendor_docs(): bool {
        return current_user_can( 'edit_docs' );
    }

    /**
     * Whether a doc is for Dokan vendors: it, or one above it, has the flag.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return bool
     */
    public function is_for_vendors( int $doc_id ): bool {
        return (bool) array_filter( array_merge( [ $doc_id ], $this->store->ancestor_ids( $doc_id ) ), [ $this->store, 'is_for_vendors' ] );
    }

    /**
     * Whether a user may read a doc that is for Dokan vendors: vendors, and who works on the docs.
     *
     * @since WEDOCS_SINCE
     *
     * @param int      $doc_id  Post ID of the doc with the flag.
     * @param int|null $user_id User, 0 for a visitor. Defaults to the current user.
     *
     * @return bool
     */
    public function can_read_vendor_doc( int $doc_id, ?int $user_id = null ): bool {
        $user_id  = $user_id ?? get_current_user_id();
        $can_read = $user_id && (
            // With the doc: asked without one, weDocs Pro answers for whatever doc the page is about.
            user_can( $user_id, 'edit_docs', $doc_id )
            || user_can( $user_id, 'dokandar' )
            || user_can( $user_id, 'manage_options' )
            || user_can( $user_id, 'edit_post', $doc_id )
        );

        /**
         * Filters whether a user may read the docs of Dokan vendors outside the vendor dashboard.
         *
         * @since WEDOCS_SINCE
         *
         * @param bool $can_read Whether the user may.
         * @param int  $user_id  User, 0 for a visitor.
         */
        return (bool) apply_filters( 'wedocs_can_read_vendor_docs', $can_read, $user_id );
    }

    /**
     * Refuse a doc that `wp/v2/docs` would create, or move, where the current user may not put one.
     *
     * For `rest_pre_insert_docs`.
     *
     * @since WEDOCS_SINCE
     *
     * @param \stdClass|\WP_Error $post Post fields that are about to be saved.
     *
     * @return \stdClass|\WP_Error
     */
    public function check_place( $post ) {
        if ( is_wp_error( $post ) ) {
            return $post;
        }

        $stored = $this->store->find( (int) ( $post->ID ?? 0 ) );
        $parent = (int) ( $post->post_parent ?? ( $stored ? $stored->get_parent() : 0 ) );

        // The editor saves a new doc over the auto-draft WordPress has made for it.
        if ( $stored && 'auto-draft' !== $stored->get_status() && $parent === $stored->get_parent() ) {
            return $post;
        }

        if ( $this->is_too_deep( $parent, $stored ? $stored->get_id() : 0 ) ) {
            return $this->too_deep();
        }

        return $this->can_place( $parent ) ? $post : new \WP_Error( 'rest_cannot_create', $this->refusal( $parent ), [ 'status' => rest_authorization_required_code() ] );
    }

    /**
     * Whether a doc, or what is in it, would come below the last level there can be.
     *
     * One that is too deep already can still move to a place that is not deeper.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $parent_id Post ID of the one above, 0 for the top.
     * @param int $id        Post ID of the doc to move, 0 for a new one.
     *
     * @return bool
     */
    public function is_too_deep( int $parent_id, int $id = 0 ): bool {
        $level = $parent_id ? count( $this->store->ancestor_ids( $parent_id ) ) + 1 : 0;
        $now   = $id ? count( $this->store->ancestor_ids( $id ) ) : 0;

        return $level > $now && $level + ( $id ? $this->store->levels_below( $id ) : 0 ) > Doc::MAX_LEVELS;
    }

    /**
     * The error for a place that is too deep.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error
     */
    public function too_deep(): \WP_Error {
        return new \WP_Error(
            'wedocs_too_deep',
            /* translators: %d: number of levels. */
            sprintf( __( 'A doc can have %d levels of sections and articles. Choose a place higher up.', 'wedocs' ), Doc::MAX_LEVELS ),
            [ 'status' => 400 ]
        );
    }

    /**
     * Do not open the editor for a new doc to who may not start one: what they
     * write could not be saved.
     *
     * For `load-post-new.php`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function refuse_new_doc() {
        if ( Doc::POST_TYPE === $GLOBALS['typenow'] && ! $this->can_create() ) {
            wp_die(
                esc_html( $this->refusal( 0 ) ),
                '',
                [
                    'response'  => 403,
                    'back_link' => true,
                ]
            );
        }
    }

    /**
     * Take "Doc" out of the "New" menu of the toolbar for who may not start one.
     *
     * For `admin_bar_menu`.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Admin_Bar $bar Toolbar.
     *
     * @return void
     */
    public function hide_new_doc( $bar ) {
        if ( ! $this->can_create() ) {
            $bar->remove_node( 'new-docs' );
        }
    }

    /**
     * Why the current user may not put a doc in a place.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $parent_id Post ID of the one above, 0 for the top.
     *
     * @return string
     */
    public function refusal( int $parent_id ): string {
        return $parent_id
            ? __( 'Sorry, you are not allowed to do that.', 'wedocs' )
            : __( 'You may work on the docs that are there, not start a new one.', 'wedocs' );
    }
}
