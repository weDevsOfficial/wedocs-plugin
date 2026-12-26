<?php

namespace WeDevs\WeDocs\Stores;

use WeDevs\WeDocs\Models\Doc;

/**
 * Reads the categories of BetterDocs and writes what became of them in weDocs.
 *
 * Both plugins keep their articles as posts of the type `docs`, so an article
 * is not copied: it gets a section above it and keeps its ID. Nothing BetterDocs
 * stores about it, or about its categories, is written.
 *
 * @since WEDOCS_SINCE
 */
class MigrationStore {

    /**
     * Option holding the ID of the doc a started migration fills. Gone when it is finished.
     *
     * @var string
     */
    const RUN_OPTION = 'wedocs_migration_run';

    /**
     * Option holding the ID of the doc that takes the migrated sections.
     *
     * @var string
     */
    const PARENT_OPTION = 'wedocs_migrated_default_parent_doc';

    /**
     * Option holding the section made for each category: category ID => post ID.
     *
     * @var string
     */
    const SECTIONS_OPTION = 'wedocs_migrated_categories';

    /**
     * Option holding the IDs of the articles that were moved.
     *
     * @var string
     */
    const ARTICLES_OPTION = 'wedocs_migrated_article_ids';

    /**
     * Option saying `done` after a finished migration.
     *
     * @var string
     */
    const STATE_OPTION = 'wedocs_need_migration';

    /**
     * Option that is there after a migration until the addresses are made again.
     *
     * @var string
     */
    const ADDRESSES_OPTION = 'wedocs_need_reset_documentation_page';

    /**
     * Taxonomy of BetterDocs.
     *
     * @var string
     */
    const TAXONOMY = 'doc_category';

    /**
     * Seconds a request waits for another one that is moving docs.
     *
     * @var int
     */
    const LOCK_SECONDS = 10;

    /**
     * Get the doc that takes the sections.
     *
     * @since WEDOCS_SINCE
     *
     * @return int Post ID, 0 while there is none.
     */
    public function parent_id(): int {
        $id = get_option( self::PARENT_OPTION, 0 );

        // The old screen stored the error when the doc could not be created.
        return is_numeric( $id ) && Doc::POST_TYPE === get_post_type( (int) $id ) ? (int) $id : 0;
    }

    /**
     * Whether a migration was started and is not finished.
     *
     * Deleting its doc ends it: Migration::forget() forgets the rest then.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_running(): bool {
        $id = (int) get_option( self::RUN_OPTION, 0 );

        return $id && $id === $this->parent_id();
    }

    /**
     * Whether a migration was finished before.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_done(): bool {
        return 'done' === get_option( self::STATE_OPTION );
    }

    /**
     * Remember that a migration started.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function start(): void {
        update_option( self::RUN_OPTION, $this->parent_id(), false );
    }

    /**
     * Forget the started migration.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function finish(): void {
        delete_option( self::RUN_OPTION );
    }

    /**
     * Remember that a migration was finished.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function set_done(): void {
        update_option( self::STATE_OPTION, 'done' );
        update_option( self::ADDRESSES_OPTION, true );
    }

    /**
     * Remember that there is something to migrate.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function set_needed(): void {
        update_option( self::STATE_OPTION, true );
    }

    /**
     * Whether the addresses have to be made again. Says so once.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function take_new_addresses(): bool {
        return get_option( self::ADDRESSES_OPTION, false ) && delete_option( self::ADDRESSES_OPTION );
    }

    /**
     * Forget what was migrated.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function forget(): void {
        foreach ( [ self::STATE_OPTION, self::SECTIONS_OPTION, self::ARTICLES_OPTION, self::PARENT_OPTION ] as $option ) {
            delete_option( $option );
        }

        $term_ids = get_terms(
            [
                'fields'     => 'ids',
                'taxonomy'   => self::TAXONOMY,
                'hide_empty' => false,
            ]
        );

        // An error when BetterDocs is off.
        foreach ( is_array( $term_ids ) ? $term_ids : [] as $term_id ) {
            delete_term_meta( $term_id, '_doc_order' );
        }
    }

    /**
     * Create the doc that takes the sections.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $title Title.
     *
     * @return int|\WP_Error Its post ID.
     */
    public function create_parent( string $title ) {
        $id = $this->insert( [ 'post_title' => $title ] );

        if ( ! is_wp_error( $id ) ) {
            update_option( self::PARENT_OPTION, $id );
        }

        return $id;
    }

    /**
     * Get the categories in the order of BetterDocs, with their articles.
     *
     * It gives a category a position, and an article a place in the list of its
     * category, only on some of its own screens. A category without one comes
     * last, and an article without one first, as on the pages of BetterDocs.
     *
     * @since WEDOCS_SINCE
     *
     * @return array[] {
     *     By category ID.
     *
     *     @type string $title    Name.
     *     @type int    $section  Post ID of its section, 0 while there is none.
     *     @type int[]  $articles Post IDs in order. One in several categories is in the first.
     *     @type int[]  $pending  Those not moved yet, by the same keys.
     * }
     */
    public function categories(): array {
        $terms = get_terms(
            [
                'taxonomy'   => self::TAXONOMY,
                'orderby'    => 'term_id',
                'hide_empty' => false,
            ]
        );

        if ( ! is_array( $terms ) ) {
            return [];
        }

        $position = static function ( $term ) {
            $order = get_term_meta( $term->term_id, 'doc_category_order', true );

            return is_numeric( $order ) ? (int) $order : PHP_INT_MAX;
        };

        usort(
            $terms,
            static function ( $a, $b ) use ( $position ) {
                return $position( $a ) <=> $position( $b );
            }
        );

        $assigned   = $this->assigned();
        $sections   = get_option( self::SECTIONS_OPTION, [] );
        $listed     = [];
        $categories = [];

        foreach ( $terms as $term ) {
            $list = wp_parse_id_list( get_term_meta( $term->term_id, '_docs_order', true ) );

            $listed[ $term->term_id ] = array_merge( array_diff( $assigned[ $term->term_id ] ?? [], $list ), $list );
        }

        $articles = $this->existing( array_merge( ...array_values( $listed ) ) );
        $moved    = get_option( self::ARTICLES_OPTION, [] );

        foreach ( $terms as $term ) {
            $section  = $sections[ $term->term_id ] ?? 0;
            $own      = array_values( array_intersect( $listed[ $term->term_id ], $articles ) );
            $articles = array_diff( $articles, $own );

            $categories[ $term->term_id ] = [
                'title'    => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
                'section'  => is_numeric( $section ) ? (int) $section : 0,
                'articles' => $own,
                'pending'  => array_diff( $own, $moved ),
            ];
        }

        return $categories;
    }

    /**
     * Create the section of a category.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $category_id Term ID.
     * @param string $title       Title.
     * @param int    $position    Position among the sections.
     *
     * @return int|\WP_Error Its post ID.
     */
    public function add_section( int $category_id, string $title, int $position ) {
        $id = $this->insert(
            [
                'post_title'  => $title,
                'post_parent' => $this->parent_id(),
                'menu_order'  => $position,
            ]
        );

        if ( ! is_wp_error( $id ) ) {
            update_option( self::SECTIONS_OPTION, [ $category_id => $id ] + get_option( self::SECTIONS_OPTION, [] ) );
        }

        return $id;
    }

    /**
     * Put an article under a section.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id         Post ID.
     * @param int $section_id Post ID of the section.
     * @param int $position   Position among the articles.
     *
     * @return int|\WP_Error Its post ID.
     */
    public function move_article( int $id, int $section_id, int $position ) {
        // Saving a post filters its whole content for a user without
        // unfiltered_html. Only its place changes here.
        $filtered = has_filter( 'content_save_pre', 'wp_filter_post_kses' );

        if ( $filtered ) {
            kses_remove_filters();
        }

        $saved = wp_update_post(
            [
                'ID'          => $id,
                'post_parent' => $section_id,
                'menu_order'  => $position,
            ],
            true
        );

        if ( $filtered ) {
            kses_init_filters();
        }

        if ( ! is_wp_error( $saved ) ) {
            update_option( self::ARTICLES_OPTION, array_merge( get_option( self::ARTICLES_OPTION, [] ), [ $id ] ) );
        }

        return $saved;
    }

    /**
     * Keep BetterDocs from writing its own data when a doc is saved, for the rest of the request.
     *
     * Its handler empties the reading time of the article: it expects the
     * fields of its edit screen.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function mute_source(): void {
        global $wp_filter;

        foreach ( isset( $wp_filter['save_post_docs'] ) ? $wp_filter['save_post_docs']->callbacks : [] as $priority => $callbacks ) {
            foreach ( $callbacks as $callback ) {
                $function = $callback['function'];

                if ( is_array( $function ) && is_object( $function[0] ) && 0 === strpos( get_class( $function[0] ), 'WPDeveloper\\BetterDocs' ) ) {
                    remove_action( 'save_post_docs', $function, $priority );
                }
            }
        }
    }

    /**
     * Run a step while no other request runs one.
     *
     * @since WEDOCS_SINCE
     *
     * @param callable $step Step. What it reads is what the last one stored.
     *
     * @return mixed|\WP_Error What the step returned.
     */
    public function one_at_a_time( callable $step ) {
        global $wpdb;

        // The lock belongs to the whole database server, not to this site.
        $lock   = 'wedocs_migration_' . md5( DB_NAME . $wpdb->prefix );
        $locked = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', $lock, self::LOCK_SECONDS ) );

        // Null: a database without such locks.
        if ( '0' === $locked ) {
            return new \WP_Error( 'wedocs_migration_busy', __( 'Docs are being moved right now. Please try again in a moment.', 'wedocs' ), [ 'status' => 503 ] );
        }

        try {
            // This request may have read them before the last step stored its own.
            foreach ( [ self::RUN_OPTION, self::PARENT_OPTION, self::SECTIONS_OPTION, self::ARTICLES_OPTION, self::STATE_OPTION, 'alloptions', 'notoptions' ] as $key ) {
                wp_cache_delete( $key, 'options' );
            }

            return $step();
        } finally {
            if ( $locked ) {
                $wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $lock ) );
            }
        }
    }

    /**
     * Get what is in each category, whether BetterDocs lists it or not.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<int, int[]> Post IDs by category ID.
     */
    private function assigned(): array {
        global $wpdb;

        $rows     = $wpdb->get_results( $wpdb->prepare( "SELECT tt.term_id, tr.object_id FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s ORDER BY tr.object_id", self::TAXONOMY ) );
        $assigned = [];

        foreach ( $rows as $row ) {
            $assigned[ (int) $row->term_id ][] = (int) $row->object_id;
        }

        return $assigned;
    }

    /**
     * Those of some IDs that are docs, in whatever status.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Post IDs.
     *
     * @return int[]
     */
    private function existing( array $ids ): array {
        return $ids ? array_map(
            'intval',
            get_posts(
                [
                    'post_type'                  => Doc::POST_TYPE,
                    'post_status'                => array_merge( Doc::LISTED_STATUSES, [ 'trash' ] ),
                    'post__in'                   => $ids,
                    'posts_per_page'             => -1,
                    'fields'                     => 'ids',
                    'orderby'                    => 'none',
                    'no_found_rows'              => true,
                    'wedocs_include_vendor_docs' => true,
                ]
            )
        ) : [];
    }

    /**
     * Store a new published doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $fields Post fields.
     *
     * @return int|\WP_Error Its post ID.
     */
    private function insert( array $fields ) {
        return wp_insert_post(
            wp_slash(
                $fields + [
                    'post_type'   => Doc::POST_TYPE,
                    'post_status' => 'publish',
                ]
            ),
            true
        );
    }
}
