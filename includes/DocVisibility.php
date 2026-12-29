<?php

namespace WeDevs\WeDocs;

/**
 * Keep sections and articles out of sight while a doc above them is not
 * readable by the current visitor.
 *
 * A doc switched to Draft (or Private, or Pending) keeps its sections and
 * articles published, and WordPress judges each post by its own status, so
 * visitors could still open those pages, find them in Quick search and fetch
 * them over REST. Here a section or article is visible only while every doc
 * above it is published, or readable by the current user. Nothing is
 * rewritten: publishing the doc again brings its content straight back.
 *
 * @since 2.6.2
 */
class DocVisibility {

    /**
     * Hidden doc ids, per user, for the current request.
     *
     * @var array<int, int[]>
     */
    private static $hidden = [];

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'template_redirect', [ $this, 'hide_single_doc' ], 1 );
        add_filter( 'rest_docs_query', [ $this, 'exclude_from_rest_query' ] );
        add_filter( 'rest_post_search_query', [ $this, 'exclude_from_rest_search' ] );
        // After Frontend::docs_search_filter(), which narrows a search with post__in.
        add_action( 'pre_get_posts', [ $this, 'exclude_from_main_query' ], 20 );
        add_filter( 'wp_sitemaps_posts_query_args', [ $this, 'exclude_from_sitemap' ], 10, 2 );
        add_filter( 'rest_request_before_callbacks', [ $this, 'guard_rest_item' ], 10, 3 );
        add_filter( 'rest_prepare_docs', [ $this, 'hide_vendor_flag' ], 20 );
    }

    /**
     * IDs of docs the current user may not see: those under a doc that is
     * unpublished and not readable to them, and vendor docs unless the user
     * may read those.
     *
     * @since 2.6.2
     *
     * @return int[]
     */
    public static function hidden_ids( $user_id = null ) {
        $user_id = null === $user_id ? get_current_user_id() : (int) $user_id;

        if ( isset( self::$hidden[ $user_id ] ) ) {
            return self::$hidden[ $user_id ];
        }

        $unpublished = get_posts(
            [
                'post_type'        => 'docs',
                'post_status'      => [ 'draft', 'pending', 'private', 'future' ],
                'posts_per_page'   => -1,
                'fields'           => 'ids',
                'no_found_rows'    => true,
                'suppress_filters' => true,
            ]
        );

        $hidden = [];
        foreach ( $unpublished as $doc_id ) {
            if ( user_can( $user_id, 'read_post', $doc_id ) ) {
                continue;
            }

            $hidden = array_merge( $hidden, wedocs_get_doc_descendant_ids( $doc_id ) );
        }

        // Vendor docs are for the Dokan vendor dashboard only.
        if ( ! self::can_read_vendor_docs( $user_id ) ) {
            $hidden = array_merge( $hidden, self::vendor_ids() );
        }

        self::$hidden[ $user_id ] = array_values( array_unique( array_map( 'intval', $hidden ) ) );

        return self::$hidden[ $user_id ];
    }

    /**
     * Whether a user may read vendor docs: someone who manages docs, or a
     * Dokan vendor.
     *
     * @since WEDOCS_SINCE
     *
     * @param int|null $user_id User. Defaults to the current user.
     *
     * @return bool
     */
    public static function can_read_vendor_docs( $user_id = null ) {
        $user_id = null === $user_id ? get_current_user_id() : (int) $user_id;

        $can_read = $user_id && (
            user_can( $user_id, 'edit_docs' )
            || user_can( $user_id, 'dokandar' )
            || user_can( $user_id, 'manage_options' )
        );

        /**
         * Filters whether a user may read vendor docs outside the vendor dashboard.
         *
         * @since WEDOCS_SINCE
         *
         * @param bool $can_read Whether the user may read vendor docs.
         * @param int  $user_id  User id, 0 for a logged-out visitor.
         */
        return (bool) apply_filters( 'wedocs_can_read_vendor_docs', $can_read, $user_id );
    }

    /**
     * IDs of vendor docs: every doc flagged with _is_vendor_doc and everything
     * under it.
     *
     * The flag is copied down to sections and articles when it is set, but a
     * doc created or moved outside the REST API may miss it, so the tree
     * under each flagged doc is walked as well.
     *
     * @since WEDOCS_SINCE
     *
     * @return int[]
     */
    public static function vendor_ids() {
        $query = [
            'post_type'                  => 'docs',
            'post_status'                => 'any',
            'posts_per_page'             => -1,
            'fields'                     => 'ids',
            'no_found_rows'              => true,
            'suppress_filters'           => true,
            // Frontend::exclude_vendor_docs() would take vendor docs out of
            // the very queries that look for them.
            'wedocs_include_vendor_docs' => true,
        ];

        $ids = get_posts(
            array_merge(
                $query,
                [
                    'meta_key'   => '_is_vendor_doc', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                    'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                ]
            )
        );

        $ids     = array_map( 'intval', $ids );
        $parents = $ids;

        while ( ! empty( $parents ) ) {
            $children = get_posts( array_merge( $query, [ 'post_parent__in' => $parents ] ) );
            $parents  = array_values( array_diff( array_map( 'intval', $children ), $ids ) );
            $ids      = array_merge( $ids, $parents );
        }

        return array_values( array_unique( $ids ) );
    }

    /**
     * IDs to leave out of a public listing or search for the current user.
     *
     * A vendor may read vendor docs, but in the vendor dashboard: public
     * listings show them only to someone who manages docs.
     *
     * @since WEDOCS_SINCE
     *
     * @return int[]
     */
    public static function listing_hidden_ids() {
        $hidden = self::hidden_ids();

        if ( self::can_read_vendor_docs() && ! current_user_can( 'edit_docs' ) ) {
            $hidden = array_values( array_unique( array_merge( $hidden, self::vendor_ids() ) ) );
        }

        return $hidden;
    }

    /**
     * Whether a doc may be shown to the current user.
     *
     * @since 2.6.2
     *
     * @param int|\WP_Post $doc Doc.
     *
     * @return bool
     */
    public static function is_visible( $doc ) {
        $doc = get_post( $doc );

        if ( ! $doc || 'docs' !== $doc->post_type ) {
            return true;
        }

        return ! in_array( (int) $doc->ID, self::hidden_ids(), true );
    }

    /**
     * Answer 404 for a section or article under a hidden doc.
     *
     * @since 2.6.2
     *
     * @return void
     */
    public function hide_single_doc() {
        if ( ! is_singular( 'docs' ) || self::is_visible( get_queried_object_id() ) ) {
            return;
        }

        global $wp_query;

        $wp_query->set_404();
        status_header( 404 );
        nocache_headers();
    }

    /**
     * Leave hidden docs out of REST collections and searches.
     *
     * @since 2.6.2
     *
     * @param array $args WP_Query args.
     *
     * @return array
     */
    public function exclude_from_rest_query( $args ) {
        return self::restrict_query_args( $args );
    }

    /**
     * Leave hidden docs out of the core search endpoint (/wp/v2/search).
     *
     * @since 2.6.6
     *
     * @param array $args WP_Query args.
     *
     * @return array
     */
    public function exclude_from_rest_search( $args ) {
        $post_types = isset( $args['post_type'] ) ? (array) $args['post_type'] : [];

        if ( ! in_array( 'docs', $post_types, true ) && ! in_array( 'any', $post_types, true ) ) {
            return $args;
        }

        return self::restrict_query_args( $args );
    }

    /**
     * Leave hidden docs out of the front-end search, archives and feeds.
     *
     * A single doc is answered by hide_single_doc() instead.
     *
     * @since 2.6.6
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

        if ( $post_types ) {
            if ( ! in_array( 'docs', $post_types, true ) && ! in_array( 'any', $post_types, true ) ) {
                return;
            }
        } elseif ( ! $query->is_search() && ! $query->is_tax() ) {
            return;
        }

        $args = self::restrict_query_args(
            [
                'post__in'     => (array) $query->get( 'post__in' ),
                'post__not_in' => (array) $query->get( 'post__not_in' ),
            ]
        );

        $query->set( 'post__in', $args['post__in'] );
        $query->set( 'post__not_in', $args['post__not_in'] );
    }

    /**
     * Take hidden docs out of WP_Query args.
     *
     * WP_Query ignores post__not_in as soon as post__in is set, so the hidden
     * ids are removed from post__in as well. A post__in left empty would mean
     * "no restriction", hence the [ 0 ] that matches nothing.
     *
     * @since 2.6.6
     *
     * @param array    $args    WP_Query args.
     * @param int|null $user_id User to judge visibility for. Defaults to the current user.
     *
     * @return array
     */
    public static function restrict_query_args( $args, $user_id = null ) {
        $hidden = self::hidden_ids( $user_id );

        if ( ! $hidden ) {
            return $args;
        }

        $excluded             = isset( $args['post__not_in'] ) ? array_map( 'intval', (array) $args['post__not_in'] ) : [];
        $args['post__not_in'] = array_values( array_unique( array_merge( $excluded, $hidden ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in

        if ( ! empty( $args['post__in'] ) ) {
            $allowed          = array_values( array_diff( array_map( 'intval', (array) $args['post__in'] ), $hidden ) );
            $args['post__in'] = $allowed ? $allowed : [ 0 ];
        }

        return $args;
    }

    /**
     * Leave sections and articles of an unpublished doc out of the XML sitemap.
     *
     * Search engines crawl as visitors, so the list is built for a logged-out
     * user whoever requests the sitemap.
     *
     * @since 2.6.2
     *
     * @param array  $args      WP_Query args.
     * @param string $post_type Post type of the sitemap.
     *
     * @return array
     */
    public function exclude_from_sitemap( $args, $post_type ) {
        if ( 'docs' !== $post_type ) {
            return $args;
        }

        return self::restrict_query_args( $args, 0 );
    }

    /**
     * Refuse a single hidden doc over REST, the way its unpublished parent is refused.
     *
     * Covers vendor docs too: loading a doc by id skips the query filter that
     * keeps them out of collections.
     *
     * @since 2.6.2
     *
     * @param mixed            $response Result so far.
     * @param array            $handler  Route handler.
     * @param \WP_REST_Request $request  Request.
     *
     * @return mixed
     */
    public function guard_rest_item( $response, $handler, $request ) {
        if ( is_wp_error( $response ) || 'GET' !== $request->get_method() ) {
            return $response;
        }

        // The doc itself and every read route under it (parents, ai-summary, ...).
        // WordPress matches REST routes case-insensitively, so this must too.
        if ( ! preg_match( '#^/wp/v2/docs/(\d+)(?:/|$)#i', $request->get_route(), $matches ) ) {
            return $response;
        }

        if ( self::is_visible( (int) $matches[1] ) ) {
            return $response;
        }

        return new \WP_Error(
            'rest_forbidden',
            __( 'Sorry, you are not allowed to do that.', 'wedocs' ),
            [ 'status' => rest_authorization_required_code() ]
        );
    }

    /**
     * Keep the vendor doc flag out of REST responses for anyone who cannot edit docs.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Response $response Response.
     *
     * @return \WP_REST_Response
     */
    public function hide_vendor_flag( $response ) {
        if ( current_user_can( 'edit_docs' ) || ! $response instanceof \WP_REST_Response ) {
            return $response;
        }

        $data = $response->get_data();

        if ( is_array( $data ) && isset( $data['meta'] ) && is_array( $data['meta'] ) ) {
            unset( $data['meta']['_is_vendor_doc'] );
            $response->set_data( $data );
        }

        return $response;
    }
}
