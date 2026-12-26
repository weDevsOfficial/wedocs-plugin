<?php

namespace WeDevs\WeDocs\Stores;

/**
 * Reads and deletes the block templates a site has saved over those of weDocs.
 *
 * @since WEDOCS_SINCE
 */
class TemplateStore {

    /**
     * Start of the option that holds the version of weDocs that looked at a saved template last. The slug follows.
     *
     * @var string
     */
    const VERSION_OPTION = 'wedocs_template_version_';

    /**
     * Get the version of weDocs that looked at a saved template last.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $slug Slug of the template.
     *
     * @return string Empty when none did.
     */
    public function checked_version( string $slug ): string {
        return (string) get_option( self::VERSION_OPTION . $slug, '' );
    }

    /**
     * Remember the version of weDocs that looked at a saved template.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $slug    Slug of the template.
     * @param string $version Version.
     *
     * @return void
     */
    public function set_checked_version( string $slug, string $version ): void {
        update_option( self::VERSION_OPTION . $slug, $version );
    }

    /**
     * Get the template that was saved for the current theme.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $slug Slug of the template.
     *
     * @return \WP_Post|null
     */
    public function find( string $slug ): ?\WP_Post {
        $posts = get_posts(
            [
                'post_type'      => 'wp_template',
                'post_status'    => [ 'publish', 'draft', 'auto-draft' ],
                'posts_per_page' => 1,
                'post_name__in'  => [ $slug ],
                'tax_query'      => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- once for each version of weDocs.
                    [
                        'taxonomy' => 'wp_theme',
                        'field'    => 'name',
                        'terms'    => get_stylesheet(),
                    ],
                ],
            ]
        );

        return $posts[0] ?? null;
    }

    /**
     * Delete a saved template for good: the one of weDocs takes its place.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $id Post ID.
     *
     * @return void
     */
    public function delete( int $id ): void {
        wp_delete_post( $id, true );
    }
}
