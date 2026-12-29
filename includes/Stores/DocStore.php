<?php

namespace WeDevs\WeDocs\Stores;

use WeDevs\WeDocs\Abstracts\BaseModel;
use WeDevs\WeDocs\Contracts\DataStoreInterface;
use WeDevs\WeDocs\Models\Doc;

/**
 * Reads and writes docs.
 *
 * @since WEDOCS_SINCE
 */
class DocStore implements DataStoreInterface {

    /**
     * Meta key holding the ID of the doc whose trashing took this post along.
     *
     * @var string
     */
    const TRASHED_WITH_META = '_wedocs_trashed_with';

    /**
     * Meta key of the Dokan vendor flag.
     *
     * @var string
     */
    const VENDOR_META = '_is_vendor_doc';

    /**
     * Post meta key with the name of the icon of a doc or a section.
     *
     * @var string
     */
    const ICON_META = '_wedocs_icon';

    /**
     * Post fields by the name a model carries them under.
     *
     * @var array<string, string>
     */
    const POST_FIELDS = [
        'title'      => 'post_title',
        'status'     => 'post_status',
        'slug'       => 'post_name',
        'parent'     => 'post_parent',
        'menu_order' => 'menu_order',
    ];

    /**
     * Docs with the flag of Dokan vendors, as keys.
     *
     * @var array<int, int>
     */
    private static $vendors = [];

    /**
     * State of the posts that $vendors was read from.
     *
     * @var string
     */
    private static $vendors_at = '';

    /**
     * Get one doc, in any status.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return Doc|null Null when there is no such post or it is not a doc.
     */
    public function find( int $id ): ?Doc {
        // get_post( 0 ) answers with the global post.
        $post = $id > 0 ? get_post( $id ) : null;

        if ( ! $post || Doc::POST_TYPE !== $post->post_type ) {
            return null;
        }

        $editor_id = (int) get_post_meta( $post->ID, '_edit_last', true );

        return new Doc(
            $post->ID,
            [
                'title'         => $post->post_title,
                'status'        => $post->post_status,
                'slug'          => $post->post_name,
                'parent'        => $post->post_parent,
                'menu_order'    => $post->menu_order,
                'modified'      => $post->post_modified,
                'modified_gmt'  => $post->post_modified_gmt,
                'editor_id'     => $editor_id ? $editor_id : (int) $post->post_author,
                'comment_count' => $post->comment_count,
                'vendor_flag'   => get_post_meta( $post->ID, self::VENDOR_META, true ),
                'icon'          => get_post_meta( $post->ID, self::ICON_META, true ),
            ]
        );
    }

    /**
     * Get several docs with two queries, whatever their number.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Post IDs. One that is not a doc is left out.
     *
     * @return Doc[] In the order of the IDs, keyed by the keys of $ids.
     */
    public function find_many( array $ids ): array {
        _prime_post_caches( $ids, false, true );

        return array_filter( array_map( [ $this, 'find' ], $ids ) );
    }

    /**
     * Store a new doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param BaseModel $model Doc.
     *
     * @return int|\WP_Error Its ID.
     */
    public function create( BaseModel $model ): int|\WP_Error {
        return wp_insert_post( wp_slash( [ 'post_type' => Doc::POST_TYPE ] + $this->post_fields( $model ) ), true );
    }

    /**
     * Write the values a doc carries; the others stay as they are.
     *
     * @since WEDOCS_SINCE
     *
     * @param BaseModel $model Doc with an ID.
     *
     * @return int|\WP_Error Its ID.
     */
    public function update( BaseModel $model ): int|\WP_Error {
        return wp_update_post( wp_slash( [ 'ID' => $model->get_id() ] + $this->post_fields( $model ) ), true );
    }

    /**
     * Delete a doc for good.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return bool
     */
    public function delete( int $id ): bool {
        return (bool) wp_delete_post( $id, true );
    }

    /**
     * Move a doc to Trash.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return bool
     */
    public function trash( int $id ): bool {
        return (bool) wp_trash_post( $id );
    }

    /**
     * Take a doc out of Trash.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return bool
     */
    public function untrash( int $id ): bool {
        return (bool) wp_untrash_post( $id );
    }

    /**
     * Get one page of the docs at the top of the tree.
     *
     * For the status `trash`: everything that was trashed by itself, sections
     * and articles too. What went to Trash along with a doc is left out, it
     * comes back with that doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args {
     *     Filters.
     *
     *     @type string[] $statuses Post statuses.
     *     @type string   $search   Text the title must contain.
     *     @type int      $page     Page, from 1.
     *     @type int      $per_page Docs on a page.
     *     @type int[]    $exclude  Post IDs to leave out.
     * }
     *
     * @return array{items: Doc[], total: int}
     */
    public function query( array $args ): array {
        $query_args = [
            'post_type'              => Doc::POST_TYPE,
            'post_status'            => $args['statuses'],
            'posts_per_page'         => $args['per_page'],
            'paged'                  => $args['page'],
            'post__not_in'           => $args['exclude'] ?? [], // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
            'orderby'                => [
                'menu_order' => 'ASC',
                'ID'         => 'ASC',
            ],
            'ignore_sticky_posts'    => true,
            'update_post_term_cache' => false,
        ];

        if ( [ 'trash' ] === $args['statuses'] ) {
            $query_args['meta_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                [
                    'key'     => self::TRASHED_WITH_META,
                    'compare' => 'NOT EXISTS',
                ],
            ];
        } else {
            $query_args['post_parent'] = 0;
        }

        // WP_Query's own search splits the text into words and reads the content too.
        $search      = $args['search'];
        $match_title = static function ( $where ) use ( $search ) {
            global $wpdb;

            return $where . $wpdb->prepare( " AND {$wpdb->posts}.post_title LIKE %s", '%' . $wpdb->esc_like( $search ) . '%' );
        };

        if ( '' !== $search ) {
            add_filter( 'posts_where', $match_title );
        }

        $query = new \WP_Query( $query_args );
        $total = $query->found_posts;

        // WP_Query counts nothing when the page is past the last one.
        if ( ! $query->posts && $args['page'] > 1 ) {
            $total = ( new \WP_Query( [ 'paged' => 1 ] + $query_args ) )->found_posts;
        }

        remove_filter( 'posts_where', $match_title );

        return [
            'items' => array_map( [ $this, 'find' ], wp_list_pluck( $query->posts, 'ID' ) ),
            'total' => (int) $total,
        ];
    }

    /**
     * Get the IDs of every section and article below some docs, at any depth.
     *
     * One query per level of the tree, whatever the number of docs.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[]           $ids      Post IDs.
     * @param string[]|string $statuses Post statuses. `any` leaves out Trash.
     *
     * @return int[] Level by level, siblings in their order.
     */
    public function descendant_ids( array $ids, $statuses = 'any' ): array {
        $descendants = [];

        while ( $ids ) {
            // The difference ends the walk when two docs are each other's parent.
            $ids         = array_values( array_diff( array_keys( $this->child_parents( $ids, $statuses ) ), $descendants ) );
            $descendants = array_merge( $descendants, $ids );
        }

        return $descendants;
    }

    /**
     * Count the levels below a doc: 0 when there is nothing in it.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return int
     */
    public function levels_below( int $id ): int {
        $levels = 0;
        $seen   = [ $id ];
        $ids    = [ $id ];

        while ( true ) {
            // The difference ends the walk when two docs are each other's parent.
            $ids = array_diff( array_keys( $this->child_parents( $ids, Doc::LISTED_STATUSES ) ), $seen );

            if ( ! $ids ) {
                return $levels;
            }

            $seen = array_merge( $seen, $ids );
            ++$levels;
        }
    }

    /**
     * Count the sections and articles of some root docs.
     *
     * Sections are the direct children of a root; articles are every doc below
     * the sections, nested ones included.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[]    $root_ids Post IDs.
     * @param string[] $statuses Post statuses.
     *
     * @return array<int, array{sections: int, articles: int}> By root ID.
     */
    public function descendant_counts( array $root_ids, array $statuses ): array {
        $counts = array_fill_keys(
            $root_ids,
            [
                'sections' => 0,
                'articles' => 0,
            ]
        );

        // Root of each doc of the current level.
        $root_of = array_combine( $root_ids, $root_ids );
        $key     = 'sections';

        while ( $root_of ) {
            $next = [];

            foreach ( $this->child_parents( array_keys( $root_of ), $statuses ) as $id => $parent_id ) {
                // Below itself: two docs are each other's parent.
                if ( $id === $root_of[ $parent_id ] ) {
                    continue;
                }

                $next[ $id ] = $root_of[ $parent_id ];
                ++$counts[ $next[ $id ] ][ $key ];
            }

            $root_of = $next;
            $key     = 'articles';
        }

        return $counts;
    }

    /**
     * Get the position after the last doc below another one.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $parent_id Post ID, 0 for the docs at the top.
     *
     * @return int
     */
    public function next_position( int $parent_id ): int {
        global $wpdb;

        $last = $wpdb->get_var( $wpdb->prepare( "SELECT MAX( menu_order ) FROM {$wpdb->posts} WHERE post_type = %s AND post_parent = %d AND post_status NOT IN ( 'trash', 'auto-draft' )", Doc::POST_TYPE, $parent_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the value of a moment.

        return null === $last ? 0 : (int) $last + 1;
    }

    /**
     * Get the published doc before or after another one that is below the same doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int   $id      Post ID.
     * @param bool  $after   Whether to get the one after it.
     * @param int[] $exclude Post IDs to pass over.
     *
     * @return Doc|null
     */
    public function sibling( int $id, bool $after, array $exclude ): ?Doc {
        global $wpdb;

        $doc = $this->find( $id );

        if ( ! $doc ) {
            return null;
        }

        $passed_over = implode( ', ', array_map( 'intval', $exclude + [ 0 ] ) );
        $compare     = $after ? '>' : '<';
        $order       = $after ? 'ASC' : 'DESC';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integers, a sign and a word from above.
        $sibling_id = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' AND post_parent = %d AND menu_order $compare %d AND ID NOT IN ( $passed_over ) ORDER BY menu_order $order LIMIT 1", Doc::POST_TYPE, $doc->get_parent(), $doc->get_menu_order() ) );

        return $this->find( (int) $sibling_id );
    }

    /**
     * Get the IDs of the docs above a doc, the nearest first.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return int[]
     */
    public function ancestor_ids( int $id ): array {
        return array_map( 'intval', get_post_ancestors( $id ) );
    }

    /**
     * Get the IDs of every doc that is stored but not published.
     *
     * @since WEDOCS_SINCE
     *
     * @param string[] $statuses Post statuses, without `publish`.
     * @param int|null $parent   Post ID to get only what is directly below it, 0 for the docs at the top.
     *
     * @return int[]
     */
    public function unpublished_ids( array $statuses = [ 'draft', 'pending', 'private', 'future' ], ?int $parent = null ): array {
        $ids = get_posts(
            [
                'post_type'                  => Doc::POST_TYPE,
                'post_status'                => $statuses,
                'post_parent'                => $parent ?? '',
                'posts_per_page'             => -1,
                'fields'                     => 'ids',
                'no_found_rows'              => true,
                // Frontend leaves vendor docs out for visitors, and what is below a private one has to stay hidden.
                'wedocs_include_vendor_docs' => true,
            ]
        );

        // The callers check each of them for a user: that reads the post, and with weDocs Pro its meta and the docs above it.
        _prime_post_caches( $ids, false, true );
        self::load_ancestors( $ids, true );

        return array_map( 'intval', $ids );
    }

    /**
     * Load the docs above some docs, a level at a time: a permalink holds the
     * slug of each, and would run a query for every one.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids   Post IDs of docs that are loaded.
     * @param bool  $flags Whether to load the meta of each too: the flag of vendors, and the rules of weDocs Pro.
     *
     * @return void
     */
    public static function load_ancestors( array $ids, bool $flags = false ): void {
        $level = $ids;

        while ( true ) {
            // The difference ends the walk when two docs are each other's parent.
            $level = array_diff( array_unique( array_filter( array_map( 'wp_get_post_parent_id', $level ) ) ), $ids );

            if ( ! $level ) {
                return;
            }

            _prime_post_caches( $level, false, $flags );

            $ids = array_merge( $ids, $level );
        }
    }

    /**
     * Get the IDs of the docs with the flag of Dokan vendors. What is below one is for vendors as well, flag or not.
     *
     * @since WEDOCS_SINCE
     *
     * @return int[]
     */
    public static function vendor_ids(): array {
        $ids = get_posts(
            [
                'post_type'                  => Doc::POST_TYPE,
                'post_status'                => [ 'publish', 'draft', 'pending', 'private', 'future', 'trash' ],
                'posts_per_page'             => -1,
                'fields'                     => 'ids',
                'no_found_rows'              => true,
                'meta_key'                   => self::VENDOR_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                'meta_value'                 => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                'wedocs_include_vendor_docs' => true,
            ]
        );

        // The callers check each of them for a user: that reads the post, and with weDocs Pro its meta and the docs above it.
        _prime_post_caches( $ids, false, true );
        self::load_ancestors( $ids, true );

        return array_map( 'intval', $ids );
    }

    /**
     * Whether a doc has the flag of Dokan vendors.
     *
     * From one query for all docs: a list asks this for every doc in it.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return bool
     */
    public static function is_for_vendors( int $id ): bool {
        // WordPress changes this value on every change of a post or its meta.
        $state = wp_cache_get_last_changed( 'posts' );

        if ( $state !== self::$vendors_at ) {
            self::$vendors    = array_flip( self::vendor_ids() );
            self::$vendors_at = $state;
        }

        return isset( self::$vendors[ $id ] );
    }

    /**
     * Get the clauses that keep the docs with the flag of Dokan vendors out of a query.
     *
     * @since WEDOCS_SINCE
     *
     * @return array For `meta_query`.
     */
    public static function without_vendor_docs(): array {
        return [
            'relation' => 'OR',
            [
                'key'     => self::VENDOR_META,
                'value'   => '1',
                'compare' => '!=',
            ],
            [
                'key'     => self::VENDOR_META,
                'compare' => 'NOT EXISTS',
            ],
        ];
    }

    /**
     * Get every published doc in the order of the sidebar.
     *
     * The sidebar is printed by wp_list_pages( order=menu_order ), which sorts
     * equal positions by title.
     *
     * @since WEDOCS_SINCE
     *
     * @return object[] Rows with ID, post_title, post_parent and menu_order.
     */
    public function published_rows(): array {
        global $wpdb;

        return $wpdb->get_results(
            "SELECT ID, post_title, post_parent, menu_order
             FROM {$wpdb->posts}
             WHERE post_type = 'docs' AND post_status = 'publish'
             ORDER BY menu_order ASC, post_title ASC"
        );
    }

    /**
     * Get the IDs of the trashed docs that went to Trash with a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return int[]
     */
    public function trashed_with( int $id ): array {
        $ids = get_posts(
            [
                'post_type'      => Doc::POST_TYPE,
                'post_status'    => 'trash',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'meta_key'       => self::TRASHED_WITH_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                'meta_value'     => $id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                'orderby'        => 'ID',
                'order'          => 'ASC',
                // Left out, the vendor docs of somebody without `edit_docs` would stay behind.
                'wedocs_include_vendor_docs' => true,
            ]
        );

        return array_map( 'intval', $ids );
    }

    /**
     * Get everything that is in Trash.
     *
     * @since WEDOCS_SINCE
     *
     * @return Doc[] By post ID, the lowest first.
     */
    public function trashed(): array {
        $ids = get_posts(
            [
                'post_type'                  => Doc::POST_TYPE,
                'post_status'                => 'trash',
                'posts_per_page'             => -1,
                'fields'                     => 'ids',
                'no_found_rows'              => true,
                'orderby'                    => 'ID',
                'order'                      => 'ASC',
                // Who may see which doc is for the caller to check.
                'wedocs_include_vendor_docs' => true,
            ]
        );

        return $this->find_many( array_combine( $ids, $ids ) );
    }

    /**
     * Get when a doc went to Trash.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return int Unix time, 0 when WordPress has not kept it. Then it does not delete the doc by itself either.
     */
    public function trashed_at( int $id ): int {
        return (int) get_post_meta( $id, '_wp_trash_meta_time', true );
    }

    /**
     * Get the ID of the doc that took a doc to Trash, 0 for none.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return int
     */
    public function trashed_by( int $id ): int {
        return (int) get_post_meta( $id, self::TRASHED_WITH_META, true );
    }

    /**
     * Remember, or forget, which doc took a doc to Trash.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id       Post ID.
     * @param int $owner_id ID of the doc that takes it along, 0 to forget.
     *
     * @return void
     */
    public function set_trashed_by( int $id, int $owner_id ): void {
        if ( $owner_id ) {
            update_post_meta( $id, self::TRASHED_WITH_META, $owner_id );
        } else {
            delete_post_meta( $id, self::TRASHED_WITH_META );
        }
    }

    /**
     * The names and pictures of the people who changed some docs last.
     *
     * @since WEDOCS_SINCE
     *
     * @param Doc[] $docs Docs.
     *
     * @return array[] User ID => name and avatar_url, the second empty when the
     *                 site shows no avatars. A deleted user is left out.
     */
    public function editors( array $docs ): array {
        $ids     = array_unique( array_map( static fn( Doc $doc ) => $doc->get_editor_id(), $docs ) );
        $avatars = (bool) get_option( 'show_avatars' );
        $editors = [];

        cache_users( $ids );

        foreach ( array_filter( array_map( 'get_userdata', $ids ) ) as $user ) {
            $editors[ $user->ID ] = [
                'name'       => $user->display_name,
                'avatar_url' => $avatars ? (string) get_avatar_url( $user, [ 'size' => 44 ] ) : '',
            ];
        }

        return $editors;
    }

    /**
     * Get the direct children of some docs with the parent of each.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[]           $parent_ids Post IDs.
     * @param string[]|string $statuses   Post statuses.
     *
     * @return array<int, int> Parent ID by child ID, siblings in their order.
     */
    private function child_parents( array $parent_ids, $statuses ): array {
        $parents = get_posts(
            [
                'post_type'                  => Doc::POST_TYPE,
                'post_status'                => $statuses,
                'post_parent__in'            => $parent_ids,
                'posts_per_page'             => -1,
                'fields'                     => 'id=>parent',
                'orderby'                    => [
                    'menu_order' => 'ASC',
                    'ID'         => 'ASC',
                ],
                'no_found_rows'              => true,
                // The tree itself; who may see which doc is for the caller to check.
                'wedocs_include_vendor_docs' => true,
            ]
        );

        $by_child = [];

        // WordPress before 7.2 answers with keys like `post_parent:12` once the query is cached.
        foreach ( $parents as $child => $parent ) {
            $by_child[ (int) str_replace( 'post_parent:', '', (string) $child ) ] = (int) $parent;
        }

        return $by_child;
    }

    /**
     * Get the post fields a doc carries, with its vendor flag and its icon when it has them.
     *
     * The flag is stored before WordPress says that the doc was saved, so an
     * add-on that sends saved docs somewhere knows who may see this one.
     *
     * Post_Types::propagate_vendor_doc_meta() takes a changed flag to the
     * content below.
     *
     * @since WEDOCS_SINCE
     *
     * @param BaseModel $model Doc.
     *
     * @return array<string, mixed>
     */
    private function post_fields( BaseModel $model ): array {
        $fields = [];

        foreach ( array_intersect_key( $model->get_data(), self::POST_FIELDS ) as $name => $value ) {
            $fields[ self::POST_FIELDS[ $name ] ] = $value;
        }

        $flag = $model->get_prop( 'vendor_flag' );

        if ( null !== $flag ) {
            $fields['meta_input'][ self::VENDOR_META ] = $flag;
        }

        $icon = $model->get_prop( 'icon' );

        if ( null !== $icon ) {
            $fields['meta_input'][ self::ICON_META ] = $icon;
        }

        return $fields;
    }

    /**
     * Say whether only Dokan vendors see a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $id   Post ID.
     * @param string $flag '1' or '0'.
     *
     * @return void
     */
    public function set_vendor_flag( int $id, string $flag ): void {
        update_post_meta( $id, self::VENDOR_META, $flag );
    }
}
