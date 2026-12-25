<?php

namespace WeDevs\WeDocs\Admin;

/**
 * Migration Class.
 *
 * @since 2.0.0
 */
class Migrate {

    /**
     * Class Constructor.
     */
    public function __construct() {
        add_action( 'before_delete_post', [ $this, 'reset_migration' ], 10, 2 );
        add_action( 'create_term', [ $this, 'update_migration_status' ], 10, 3 );

        $this->reset_documentation_page();
    }

    /**
     * Update migration status.
     *
     * @since 2.0.0
     *
     * @return void
     */
    public static function handle_migration_done() {
        if ( self::is_betterdocs_textdomain_available() ) {
            deactivate_plugins( [
                'betterdocs/betterdocs.php',
                'betterdocs-pro/betterdocs-pro.php',
            ] );
        }

        // Update migration status.
        update_option( 'wedocs_need_migration', 'done' );
        update_option( 'wedocs_need_reset_documentation_page', true );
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
        $need_reset_documentation_page = get_option( 'wedocs_need_reset_documentation_page', false );

        // Get back weDocs "docs" page ui.
        if ( $need_reset_documentation_page ) {
            // Remove reset option after done.
            delete_option( 'wedocs_need_reset_documentation_page' );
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
        if ( empty( $post->post_type ) || $post->post_type !== 'docs' ) {
            return;
        }

        $default_parent = get_option( 'wedocs_migrated_default_parent_doc', 0 );
        // Before WordPress 6.9, Empty Trash hands over the ID as a string.
        if ( absint( $default_parent ) !== (int) $doc_id ) {
            return;
        }

        delete_option( 'wedocs_need_migration' );
        delete_option( 'wedocs_migrated_categories' );
        delete_option( 'wedocs_migrated_article_ids' );
        delete_option( 'wedocs_migrated_default_parent_doc' );

        $meta_key  = '_doc_order';
        $meta_type = 'term';

        // Get all term ids.
        $term_ids = get_terms( [
            'fields'     => 'ids',
            'taxonomy'   => 'doc_category',
            'hide_empty' => false,
        ] );

        // Loop through each term and delete the specific meta key.
        foreach ( $term_ids as $term_id ) {
            delete_metadata( $meta_type, $term_id, $meta_key );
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
        if ( $taxonomy !== 'doc_category' ) {
            return;
        }

        update_option( 'wedocs_need_migration', true );
    }

    /**
     * Check betterdocs plugin availability.
     *
     * @since 2.0.0
     *
     * @return bool
     */
    public static function is_betterdocs_exists() {
        return class_exists( '\WPDeveloper\BetterDocs\Plugin' ) && self::is_betterdocs_textdomain_available();
    }

    /**
     * Check betterdocs text domain exists.
     *
     * @since 2.0.0
     *
     * @return bool
     */
    public static function is_betterdocs_textdomain_available() {
        $active_plugins = get_option( 'active_plugins' );

        // Check betterdocs domain availability.
        foreach ( $active_plugins as $plugin ) {
            $plugin_data        = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin );
            $plugin_text_domain = ! empty( $plugin_data[ 'TextDomain' ] ) ? sanitize_key( $plugin_data[ 'TextDomain' ] ) : '';

            if ( $plugin_text_domain === 'betterdocs' ) {
                return true;
            }
        }

        return false;
    }
}
