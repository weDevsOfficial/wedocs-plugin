<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Stores\DocStore;

/**
 * Keep docs out of sight that the current visitor may not read, though
 * WordPress takes them for public.
 *
 * A doc switched to Draft (or Private, or Pending) keeps its sections and
 * articles published, and WordPress judges each post by its own status. Here a
 * section or article is visible only while every doc above it is published, or
 * readable by the current user. Nothing is rewritten: publishing the doc again
 * brings its content straight back.
 *
 * A doc for Dokan vendors, with all that is below it, is only for them and for
 * who works on the docs.
 *
 * @since WEDOCS_SINCE
 */
class DocVisibility implements Hookable {

    /**
     * Doc store.
     *
     * @var DocStore
     */
    private $store;

    /**
     * Reading rule for one doc.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Hidden doc ids by user, for the docs as they are now.
     *
     * @var array<int, int[]>
     */
    private $hidden = [];

    /**
     * State of the posts that $hidden was read from.
     *
     * @var string
     */
    private $hidden_at = '';

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocStore  $store  Doc store.
     * @param DocAccess $access Reading rule for one doc.
     */
    public function __construct( DocStore $store, DocAccess $access ) {
        $this->store  = $store;
        $this->access = $access;
    }

    /**
     * Apply the rules to pages, queries, REST and the sitemap.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'template_redirect', [ $this, 'hide_single_doc' ], 1 );
        add_filter( 'rest_docs_query', [ $this, 'exclude_from_rest_query' ] );
        add_filter( 'rest_post_search_query', [ $this, 'exclude_from_rest_search' ] );
        // After Frontend::docs_search_filter(), which narrows a search with post__in.
        add_action( 'pre_get_posts', [ $this, 'exclude_from_main_query' ], 20 );
        add_filter( 'wp_sitemaps_posts_query_args', [ $this, 'exclude_from_sitemap' ], 10, 2 );
        add_filter( 'rest_request_before_callbacks', [ $this, 'guard_rest_item' ], 10, 3 );
        add_filter( 'rest_prepare_docs', [ $this, 'hide_vendor_flag' ], 20 );
        add_filter( 'rest_comment_query', [ $this, 'exclude_comments_from_rest' ] );
        add_filter( 'comment_feed_where', [ $this, 'exclude_comments_from_feed' ] );
        add_filter( 'oembed_request_post_id', [ $this, 'exclude_from_oembed' ] );
    }

    /**
     * IDs of docs a user may not see because a doc above them is unpublished
     * and not readable to them, or because they are for Dokan vendors.
     *
     * @since WEDOCS_SINCE
     *
     * @param int|null $user_id User. Defaults to the current user.
     *
     * @return int[]
     */
    public function hidden_ids( ?int $user_id = null ): array {
        $user_id = $user_id ?? get_current_user_id();

        // WordPress changes this value on every change of a post.
        $posts_state = wp_cache_get_last_changed( 'posts' );

        if ( $posts_state !== $this->hidden_at ) {
            $this->hidden    = [];
            $this->hidden_at = $posts_state;
        }

        if ( ! isset( $this->hidden[ $user_id ] ) ) {
            $unreadable = array_filter(
                $this->store->unpublished_ids(),
                static function ( $doc_id ) use ( $user_id ) {
                    return ! user_can( $user_id, 'read_post', $doc_id );
                }
            );

            $for_vendors = array_filter( $this->store->vendor_ids(), fn( $doc_id ) => ! $this->access->can_read_vendor_doc( $doc_id, $user_id ) );
            $below       = $this->store->descendant_ids( array_merge( $unreadable, $for_vendors ) );

            $this->hidden[ $user_id ] = array_values( array_unique( array_merge( $for_vendors, $below ) ) );
        }

        return $this->hidden[ $user_id ];
    }

    /**
     * IDs of docs that no list or search of the site holds for a user.
     *
     * A vendor may read the docs for vendors, but finds them in the vendor
     * dashboard. In a list they are only for who works on the docs.
     *
     * @since WEDOCS_SINCE
     *
     * @param int|null $user_id User. Defaults to the current user.
     *
     * @return int[]
     */
    private function unlisted_ids( ?int $user_id = null ): array {
        $user_id = $user_id ?? get_current_user_id();
        $hidden  = $this->hidden_ids( $user_id );

        if ( user_can( $user_id, 'edit_docs' ) ) {
            return $hidden;
        }

        // None is left for a visitor: they may not read them either.
        $for_vendors = array_diff( $this->store->vendor_ids(), $hidden );

        return $for_vendors ? array_values( array_unique( array_merge( $hidden, $for_vendors, $this->store->descendant_ids( $for_vendors ) ) ) ) : $hidden;
    }

    /**
     * Whether a doc may be shown to the current user.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return bool
     */
    public function is_visible( int $doc_id ): bool {
        return ! in_array( $doc_id, $this->hidden_ids(), true );
    }

    /**
     * Get the published doc before or after another one, passing over what the current user may not see.
     *
     * @since WEDOCS_SINCE
     *
     * @param int  $doc_id Post ID.
     * @param bool $after  Whether to get the one after it.
     *
     * @return Doc|null
     */
    public function sibling( int $doc_id, bool $after ): ?Doc {
        return $this->store->sibling( $doc_id, $after, $this->hidden_ids() );
    }

    /**
     * Take the docs out of WP_Query args that no list holds for a user.
     *
     * WP_Query ignores post__not_in as soon as post__in is set, so the hidden
     * ids are removed from post__in as well. A post__in left empty would mean
     * "no restriction", hence the [ 0 ] that matches nothing.
     *
     * @since WEDOCS_SINCE
     *
     * @param array    $args    WP_Query args.
     * @param int|null $user_id User to judge visibility for. Defaults to the current user.
     *
     * @return array
     */
    public function restrict_query_args( array $args, ?int $user_id = null ): array {
        $hidden = $this->unlisted_ids( $user_id );

        if ( ! $hidden ) {
            return $args;
        }

        $excluded             = array_map( 'intval', (array) ( $args['post__not_in'] ?? [] ) );
        $args['post__not_in'] = array_values( array_unique( array_merge( $excluded, $hidden ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in

        if ( ! empty( $args['post__in'] ) ) {
            $allowed          = array_values( array_diff( array_map( 'intval', (array) $args['post__in'] ), $hidden ) );
            $args['post__in'] = $allowed ? $allowed : [ 0 ];
        }

        return $args;
    }

    /**
     * Answer 404 for a section or article under a hidden doc.
     *
     * For `template_redirect`, priority 1.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function hide_single_doc() {
        if ( ! is_singular( Doc::POST_TYPE ) || $this->is_visible( get_queried_object_id() ) ) {
            return;
        }

        global $wp_query, $post;

        if ( $wp_query->is_feed() ) {
            // WordPress has announced a feed, and what follows is the page "not found".
            header( 'Content-Type: ' . get_bloginfo( 'html_type' ) . '; charset=' . get_bloginfo( 'charset' ) );
        }

        $wp_query->set_404();
        status_header( 404 );
        nocache_headers();

        // set_404() keeps the doc, and that this is a feed or an embed: they, or a theme, would still print it.
        $wp_query->is_feed           = false;
        $wp_query->is_embed          = false;
        $wp_query->posts             = [];
        $wp_query->post_count        = 0;
        $wp_query->post              = null;
        $wp_query->queried_object    = null;
        $wp_query->queried_object_id = 0;
        $post                        = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

        // For `?p=` WordPress would send them to the address of the doc, with the names of the ones above it.
        add_filter( 'redirect_canonical', '__return_false' );
    }

    /**
     * Leave hidden docs out of REST collections and searches.
     *
     * For `rest_docs_query`.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args WP_Query args.
     *
     * @return array
     */
    public function exclude_from_rest_query( $args ) {
        return $this->restrict_query_args( $args );
    }

    /**
     * Leave hidden docs out of the core search endpoint (/wp/v2/search).
     *
     * For `rest_post_search_query`.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args WP_Query args.
     *
     * @return array
     */
    public function exclude_from_rest_search( $args ) {
        return $this->names_docs( (array) ( $args['post_type'] ?? [] ) ) ? $this->restrict_query_args( $args ) : $args;
    }

    /**
     * Leave hidden docs out of the front-end search, archives and feeds.
     *
     * A single doc is answered by hide_single_doc() instead. For
     * `pre_get_posts`, priority 20: after Frontend::docs_search_filter(), which
     * narrows a search with post__in.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Query $query Query.
     *
     * @return void
     */
    public function exclude_from_main_query( $query ) {
        if ( is_admin() || ! $query->is_main_query() || $query->is_singular() ) {
            return;
        }

        // post_type is still raw here: a search or a doc_tag archive leaves it
        // empty and WP_Query resolves it to docs, among others, later on.
        $post_types = array_filter( (array) $query->get( 'post_type' ) );

        if ( $post_types ? ! $this->names_docs( $post_types ) : ! $query->is_search() && ! $query->is_tax() ) {
            return;
        }

        $args = $this->restrict_query_args(
            [
                'post__in'     => (array) $query->get( 'post__in' ),
                'post__not_in' => (array) $query->get( 'post__not_in' ),
            ]
        );

        $query->set( 'post__in', $args['post__in'] );
        $query->set( 'post__not_in', $args['post__not_in'] );
    }

    /**
     * Leave sections and articles of an unpublished doc out of the XML sitemap.
     *
     * Search engines crawl as visitors, so the list is built for a logged-out
     * user whoever requests the sitemap. For `wp_sitemaps_posts_query_args`.
     *
     * @since WEDOCS_SINCE
     *
     * @param array  $args      WP_Query args.
     * @param string $post_type Post type of the sitemap.
     *
     * @return array
     */
    public function exclude_from_sitemap( $args, $post_type ) {
        return Doc::POST_TYPE === $post_type ? $this->restrict_query_args( $args, 0 ) : $args;
    }

    /**
     * Leave the comments on hidden docs out of the comments of the REST API.
     *
     * For `rest_comment_query`.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args WP_Comment_Query args.
     *
     * @return array
     */
    public function exclude_comments_from_rest( $args ) {
        $args['post__not_in'] = array_merge( array_filter( (array) ( $args['post__not_in'] ?? [] ) ), $this->hidden_ids() ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in

        return $args;
    }

    /**
     * Leave the comments on hidden docs out of the comments feed.
     *
     * For `comment_feed_where`.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $where WHERE clause of the feed.
     *
     * @return string
     */
    public function exclude_comments_from_feed( $where ) {
        $hidden = $this->hidden_ids();

        return $hidden ? $where . ' AND comment_post_ID NOT IN ( ' . implode( ', ', $hidden ) . ' )' : $where;
    }

    /**
     * Give other sites no title or link of a hidden doc to embed.
     *
     * Whoever asks, the answer is for the readers of a page: WordPress refuses
     * a private post to everybody, too. For `oembed_request_post_id`.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $post_id Post the address belongs to.
     *
     * @return int 0 for a hidden doc.
     */
    public function exclude_from_oembed( $post_id ) {
        return in_array( (int) $post_id, $this->hidden_ids( 0 ), true ) ? 0 : $post_id;
    }

    /**
     * Refuse a single hidden doc, or a comment on one, over REST, the way its unpublished parent is refused.
     *
     * For `rest_request_before_callbacks`.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed            $response Result so far.
     * @param array            $handler  Route handler.
     * @param \WP_REST_Request $request  Request.
     *
     * @return mixed
     */
    public function guard_rest_item( $response, $handler, $request ) {
        // WordPress answers HEAD with the handler of GET.
        if ( is_wp_error( $response ) || ! in_array( $request->get_method(), [ 'GET', 'HEAD' ], true ) ) {
            return $response;
        }

        // The doc itself and every read route under it (parents, ai-summary, ...).
        // WordPress matches REST routes case-insensitively, so this must too.
        if ( ! preg_match( '#^/wp/v2/(docs|comments)/(\d+)(?:/|$)#i', $request->get_route(), $matches ) ) {
            return $response;
        }

        $id = (int) $matches[2];

        if ( 'comments' === strtolower( $matches[1] ) ) {
            $comment = get_comment( $id );
            $id      = $comment ? (int) $comment->comment_post_ID : 0;
        }

        if ( $this->is_visible( $id ) ) {
            return $response;
        }

        return new \WP_Error(
            'rest_forbidden',
            __( 'Sorry, you are not allowed to do that.', 'wedocs' ),
            [ 'status' => rest_authorization_required_code() ]
        );
    }

    /**
     * Tell only who works on the docs which ones are for Dokan vendors.
     *
     * For `rest_prepare_docs`.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $response Response, or what another plugin made of it.
     *
     * @return mixed
     */
    public function hide_vendor_flag( $response ) {
        if ( ! $response instanceof \WP_REST_Response ) {
            return $response;
        }

        $data = $response->get_data();

        if ( isset( $data['meta']['_is_vendor_doc'] ) && ! $this->access->finds_vendor_docs() ) {
            unset( $data['meta']['_is_vendor_doc'] );
            $response->set_data( $data );
        }

        return $response;
    }

    /**
     * Whether a list of post types lets docs in.
     *
     * @since WEDOCS_SINCE
     *
     * @param string[] $post_types Post types of a query.
     *
     * @return bool
     */
    private function names_docs( array $post_types ): bool {
        return (bool) array_intersect( [ Doc::POST_TYPE, 'any' ], $post_types );
    }
}
