<?php

namespace WeDevs\WeDocs\Admin;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\Migration;

/**
 * Migration Class.
 *
 * @since 2.0.0
 */
class Migrate implements Hookable {

    /**
     * Migration.
     *
     * @var Migration
     */
    private $migration;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE Takes the service.
     *
     * @param Migration $migration Migration.
     */
    public function __construct( Migration $migration ) {
        $this->migration = $migration;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'before_delete_post', [ $this, 'reset_migration' ], 10, 2 );
        add_action( 'create_term', [ $this, 'update_migration_status' ], 10, 3 );
        // LegacyServices starts this class in the same action, at 10.
        add_action( 'after_setup_theme', [ $this, 'reset_documentation_page' ], 11 );
    }

    /**
     * Update migration status.
     *
     * @since 2.0.0
     *
     * @return void
     */
    public static function handle_migration_done() {
        wedocs_get_container()->get( Migration::class )->complete();
    }

    /**
     * Reset default docs page after
     * migration done.
     *
     * @since 2.0.0
     *
     * @return void
     */
    public function reset_documentation_page() {
        // Get back weDocs "docs" page ui.
        if ( $this->migration->has_new_addresses() ) {
            flush_rewrite_rules();
        }
    }

    /**
     * Reset migration for migrated parent trash.
     *
     * @since 2.0.0
     *
     * @param int      $doc_id
     * @param \WP_Post $post
     *
     * @return void
     */
    public function reset_migration( $doc_id, $post ) {
        if ( ! empty( $post->post_type ) && 'docs' === $post->post_type ) {
            // Before WordPress 6.9, Empty Trash hands over the ID as a string.
            $this->migration->forget( (int) $doc_id );
        }
    }

    /**
     * Update weDocs migration status for betterdocs category insertion.
     *
     * @since 2.0.0
     *
     * @param int    $term_id
     * @param int    $tt_id
     * @param string $taxonomy
     *
     * @return void
     */
    public function update_migration_status( $term_id, $tt_id, $taxonomy ) {
        if ( 'doc_category' === $taxonomy ) {
            $this->migration->reopen();
        }
    }

    /**
     * Check betterdocs plugin availability.
     *
     * @since 2.0.0
     *
     * @return bool
     */
    public static function is_betterdocs_exists() {
        return wedocs_get_container()->get( Migration::class )->is_source_active();
    }

    /**
     * Check betterdocs text domain exists.
     *
     * @since 2.0.0
     *
     * @return bool
     */
    public static function is_betterdocs_textdomain_available() {
        return wedocs_get_container()->get( Migration::class )->is_source_on();
    }
}
