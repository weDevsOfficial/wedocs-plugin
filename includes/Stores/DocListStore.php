<?php

namespace WeDevs\WeDocs\Stores;

/**
 * The queries behind the docs home.
 *
 * Site owners change them with filters, so each takes the arguments of
 * WordPress as they are and answers with posts. It asks no permission: the
 * service leaves out what the reader may not see.
 *
 * @since WEDOCS_SINCE
 */
class DocListStore {

    /**
     * Arguments of a query whose docs are only shown as links.
     *
     * @var array<string, bool>
     */
    const TITLES_ONLY = [
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ];

    /**
     * Get the docs of a list, without those of Dokan vendors: they are for the
     * vendor dashboard.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args Arguments of get_pages().
     *
     * @return \WP_Post[]
     */
    public function docs( array $args ): array {
        $docs = get_pages( $args );
        $docs = is_array( $docs ) ? $docs : [];

        // get_pages() leaves the meta out, and the flag would be a query for each doc.
        update_meta_cache( 'post', wp_list_pluck( $docs, 'ID' ) );

        return array_filter( $docs, fn( $doc ) => '1' !== get_post_meta( $doc->ID, DocStore::VENDOR_META, true ) );
    }

    /**
     * Get the sections of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args Arguments of get_children().
     *
     * @return \WP_Post[] By post ID.
     */
    public function sections( array $args ): array {
        return get_children( $args + self::TITLES_ONLY );
    }

    /**
     * Get every doc below a section, by the ID of the one above it.
     *
     * One query for the whole site, however many sections are shown.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $args Arguments of WP_Query.
     *
     * @return array<int, \WP_Post[]>
     */
    public function by_parent( array $args ): array {
        $children = [];

        foreach ( ( new \WP_Query() )->query( $args + self::TITLES_ONLY ) as $doc ) {
            $children[ (int) $doc->post_parent ][] = $doc;
        }

        return $children;
    }
}
