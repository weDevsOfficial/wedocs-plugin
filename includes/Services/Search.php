<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Elementor\Widgets\DocsGrid;
use WeDevs\WeDocs\Models\Doc;
use WeDevs\WeDocs\Stores\DocStore;
use WeDevs\WeDocs\Stores\SearchStore;
use WeDevs\WeDocs\Stores\WidgetStore;

/**
 * Finds docs for readers: only what the current one may read. Of its content no more than
 * the piece around the words, see SearchExcerpt.
 *
 * @since WEDOCS_SINCE
 */
class Search {

    /**
     * Searches one address may send in a minute, all kinds together.
     *
     * High, because an office or a proxy can have one address for many readers.
     *
     * @var int
     */
    const SEARCHES_PER_MINUTE = 300;

    /**
     * Search store.
     *
     * @var SearchStore
     */
    private $store;

    /**
     * Doc store.
     *
     * @var DocStore
     */
    private $docs;

    /**
     * Widget store.
     *
     * @var WidgetStore
     */
    private $widgets;

    /**
     * Doc visibility.
     *
     * @var DocVisibility
     */
    private $visibility;

    /**
     * Doc access.
     *
     * @var DocAccess
     */
    private $access;

    /**
     * Rate limiter.
     *
     * @var RateLimiter
     */
    private $limiter;

    /**
     * Piece of a doc around the words.
     *
     * @var SearchExcerpt
     */
    private $excerpt;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param SearchStore   $store      Search store.
     * @param DocStore      $docs       Doc store.
     * @param WidgetStore   $widgets    Widget store.
     * @param DocVisibility $visibility Doc visibility.
     * @param DocAccess     $access     Doc access.
     * @param RateLimiter   $limiter    Rate limiter.
     * @param SearchExcerpt $excerpt    Piece of a doc around the words.
     */
    public function __construct( SearchStore $store, DocStore $docs, WidgetStore $widgets, DocVisibility $visibility, DocAccess $access, RateLimiter $limiter, SearchExcerpt $excerpt ) {
        $this->store      = $store;
        $this->docs       = $docs;
        $this->widgets    = $widgets;
        $this->visibility = $visibility;
        $this->access     = $access;
        $this->limiter    = $limiter;
        $this->excerpt    = $excerpt;
    }

    /**
     * Search all docs, or one doc and what is published below it.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $text     Words, '' for every doc.
     * @param int    $page     Page, from 1.
     * @param int    $per_page Docs on a page.
     * @param int    $in       ID of the doc to search in, 0 for all.
     *
     * @return array{items: array[], total: int}|\WP_Error
     */
    public function find( string $text, int $page, int $per_page, int $in = 0 ) {
        $refused = $this->limited();

        if ( $refused ) {
            return $refused;
        }

        $args = [
            'posts_per_page' => $per_page,
            'paged'          => $page,
        ];

        if ( $in ) {
            $args['post__in'] = $this->within( $in );
        }

        // Without a status WP_Query finds published docs, and the private ones the user may read.
        $found = $this->store->matches( sanitize_text_field( $text ), $this->visibility->restrict_query_args( $args ) );

        if ( ! $found['ids'] && $found['total'] ) {
            return $this->no_such_page();
        }

        return [
            'items' => $this->rows( $found['ids'] ),
            'total' => $found['total'],
        ];
    }

    /**
     * Get the docs that a search in one doc looks at: it, and what is published below it.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return int[]
     */
    public function within( int $doc_id ): array {
        return array_merge( [ $doc_id ], $this->docs->descendant_ids( [ $doc_id ], 'publish' ) );
    }

    /**
     * Get the best matches among the published docs, for a search that answers while typing.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $text         Words.
     * @param int    $limit        How many.
     * @param bool   $with_path    Whether each row also gets `path`, see rows().
     * @param bool   $with_excerpt Whether each row also gets `excerpt`: plain text around the words.
     *
     * @return array[]|\WP_Error
     */
    public function quick( string $text, int $limit, bool $with_path = false, bool $with_excerpt = false ) {
        $text = sanitize_text_field( $text );

        // Bytes on purpose: one Chinese or Japanese letter can be a word.
        if ( strlen( $text ) < 2 ) {
            return new \WP_Error( 'wedocs_query_too_short', __( 'Query must be at least 2 characters long.', 'wedocs' ), [ 'status' => 400 ] );
        }

        $refused = $this->limited();

        if ( $refused ) {
            return $refused;
        }

        $args = [
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'no_found_rows'  => true,
        ];

        $rows = $this->rows( $this->store->matches( $text, $this->visibility->restrict_query_args( $args ) )['ids'], $with_path );

        if ( $with_excerpt ) {
            foreach ( $rows as $index => $row ) {
                $rows[ $index ]['excerpt'] = $this->excerpt->around( $row['id'], $text );
            }
        }

        return $rows;
    }

    /**
     * Get every doc for the search modal, which filters them in the browser.
     *
     * @since WEDOCS_SINCE
     *
     * @return array|\WP_Error See modal_lists().
     */
    public function modal_docs() {
        $refused = $this->limited();

        if ( $refused ) {
            return $refused;
        }

        // Whoever edits docs also finds the unpublished ones.
        $statuses = current_user_can( 'edit_docs' ) ? [ 'publish', 'draft', 'pending' ] : [ 'publish' ];

        return $this->modal_lists( array_diff( $this->store->all( $statuses ), $this->for_vendors() ) );
    }

    /**
     * Get every doc for the search modal of the Dokan vendor dashboard.
     *
     * @since WEDOCS_SINCE
     *
     * @return array See modal_lists().
     */
    public function vendor_modal_docs(): array {
        return $this->modal_lists( $this->store->all( [ 'publish' ], $this->for_vendors() ) );
    }

    /**
     * Get the docs for Dokan vendors with everything below them: a section that was imported can lack the flag.
     *
     * @since WEDOCS_SINCE
     *
     * @return int[] Post IDs.
     */
    private function for_vendors(): array {
        $ids = $this->docs->vendor_ids();

        return array_merge( $ids, $this->docs->descendant_ids( $ids ) );
    }

    /**
     * Get the next cards of a Docs Grid widget.
     *
     * What the query asks for is read from the saved widget, never from the
     * request. A widget that cannot be found, one in a theme builder template
     * for example, gets the defaults.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $widget_id Elementor element ID.
     * @param int    $post_id   Post the widget is on.
     * @param int    $page      Page, from 1.
     *
     * @return array{html: string, page: int, max_pages: int}|\WP_Error
     */
    public function grid_cards( string $widget_id, int $post_id, int $page ) {
        // The widget class extends one of Elementor and cannot be loaded without it.
        if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
            return new \WP_Error( 'wedocs_elementor_required', __( 'This needs Elementor, which is not active on this site.', 'wedocs' ), [ 'status' => 501 ] );
        }

        $refused = $this->limited();

        if ( $refused ) {
            return $refused;
        }

        $settings = $this->widgets->settings( $widget_id, $post_id );
        $per_page = (int) ( $settings['docsPerPage'] ?? 9 );
        $per_page = $per_page > 0 ? $per_page : 9;

        $args = $this->visibility->restrict_query_args(
            [
                'orderby'        => $settings['orderBy'] ?? 'menu_order',
                'order'          => $settings['order'] ?? 'asc',
                'posts_per_page' => $per_page,
                'paged'          => $page,
                'post__not_in'   => array_map( 'intval', (array) ( $settings['excludeDocs'] ?? [] ) ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
            ]
        );
        $found = $this->store->roots( $args );

        if ( ! $found['ids'] && $found['total'] ) {
            return $this->no_such_page();
        }

        $html = '';

        // The position goes on where the page before ended: it delays the animation of a card.
        foreach ( $found['ids'] as $index => $doc_id ) {
            $html .= DocsGrid::render_doc_card( get_post( $doc_id ), $settings, ( $page - 1 ) * $per_page + $index );
        }

        return [
            'html'      => $html,
            'page'      => $page,
            'max_pages' => (int) ceil( $found['total'] / $per_page ),
        ];
    }

    /**
     * Count a search of the current address.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error|null The error when it sent too many.
     */
    private function limited(): ?\WP_Error {
        return $this->limiter->hit( 'docs_search', self::SEARCHES_PER_MINUTE, MINUTE_IN_SECONDS );
    }

    /**
     * The error for a page after the last one.
     *
     * @since WEDOCS_SINCE
     *
     * @return \WP_Error
     */
    private function no_such_page(): \WP_Error {
        return new \WP_Error( 'rest_docs_invalid_page_number', __( 'The page number requested is larger than the number of pages available.', 'wedocs' ), [ 'status' => 400 ] );
    }

    /**
     * Search results as readers get them.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids       Post IDs.
     * @param bool  $with_path Whether each row also gets `path`: the titles of the docs above it, the root first.
     *
     * @return array[]
     */
    private function rows( array $ids, bool $with_path = false ): array {
        if ( $with_path ) {
            DocStore::load_ancestors( $ids, true );
        }

        return array_map(
            function ( Doc $doc ) use ( $with_path ) {
                $row = [
                    'id'        => $doc->get_id(),
                    'title'     => [ 'rendered' => get_the_title( $doc->get_id() ) ],
                    'permalink' => get_permalink( $doc->get_id() ),
                    'parent'    => $doc->get_parent(),
                    'order'     => $doc->get_menu_order(),
                ];

                if ( $with_path ) {
                    $above       = array_filter( $this->docs->ancestor_ids( $doc->get_id() ), [ $this->access, 'can_read' ] );
                    $row['path'] = array_map( 'get_the_title', array_reverse( $above ) );
                }

                return $row;
            },
            array_values( $this->docs->find_many( $ids ) )
        );
    }

    /**
     * Docs as assets/js/frontend.js reads them, without those the current user
     * may not read.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $ids Post IDs.
     *
     * @return array{all_docs: array[], parents?: array[], sections?: array[], articles?: array[]} The last three hold the
     *                                  same docs by their place in the tree; a list without docs is left out.
     */
    private function modal_lists( array $ids ): array {
        $lists = [ 'all_docs' => [] ];

        foreach ( $this->docs->find_many( $ids ) as $doc ) {
            if ( ! $this->access->can_read( $doc->get_id() ) ) {
                continue;
            }

            $row = [
                'ID'          => $doc->get_id(),
                'post_title'  => $doc->get_title(),
                'post_parent' => $doc->get_parent(),
                'post_status' => $doc->get_status(),
                'menu_order'  => $doc->get_menu_order(),
                'permalink'   => get_permalink( $doc->get_id() ),
            ];

            if ( ! $doc->get_parent() ) {
                $list = 'parents';
            } else {
                $list = wp_get_post_parent_id( $doc->get_parent() ) ? 'articles' : 'sections';
            }

            $lists['all_docs'][] = $row;
            $lists[ $list ][]    = $row;
        }

        return $lists;
    }
}
