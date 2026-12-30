<?php

namespace WeDevs\WeDocs\Stores;

/**
 * Reads and writes the `wedocs_settings` option.
 *
 * It holds one array per group. The option of a site can also be missing, or
 * have the shape of an older version; see effective().
 *
 * @since WEDOCS_SINCE
 */
class SettingsStore {

    /**
     * Option name.
     *
     * @var string
     */
    const OPTION = 'wedocs_settings';

    /**
     * Settings that stood beside the groups before version 2.0, and are part of `general` since.
     *
     * @var string[]
     */
    const FLAT_KEYS = [ 'print', 'email', 'helpful', 'comments', 'email_to', 'docs_home' ];

    /**
     * How long a save waits for another one.
     *
     * @var int
     */
    const LOCK_SECONDS = 5;

    /**
     * Get the settings as they are stored.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    public function all(): array {
        $settings = get_option( self::OPTION, [] );

        return is_array( $settings ) ? $settings : [];
    }

    /**
     * Get settings in today's shape, whatever version stored them.
     *
     * The same rules as wedocs_get_general_settings() and
     * wedocs_get_single_doc_renderer(), which the templates use.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $settings Settings as they are stored.
     *
     * @return array
     */
    public function effective( array $settings ): array {
        $settings = $this->without_flat_keys( $settings );

        // Until 2.2.7 the template was an on/off flag.
        if ( empty( $settings['general']['single_doc_template'] ) && isset( $settings['general']['use_legacy_template'] ) ) {
            $settings['general']['single_doc_template'] = 'on' === $settings['general']['use_legacy_template'] ? 'legacy' : 'block';
        }

        return $settings;
    }

    /**
     * Get the groups that some changes touch, whole and with the changes made.
     *
     * Nothing is written.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $changes Values by their place in the option, with dots.
     *
     * @return array
     */
    public function changed_groups( array $changes ): array {
        $settings = $this->without_flat_keys( $this->all() );
        $groups   = [];

        foreach ( $changes as $path => $value ) {
            $path               = explode( '.', $path );
            $groups[ $path[0] ] = true;

            _wp_array_set( $settings, $path, $value );
        }

        // The old flag decides while no template is stored, so it has to follow.
        if ( isset( $changes['general.single_doc_template'] ) ) {
            $template = $changes['general.single_doc_template'];

            unset( $settings['general']['use_legacy_template'] );

            if ( '' !== $template ) {
                $settings['general']['use_legacy_template'] = 'legacy' === $template ? 'on' : 'off';
            }
        }

        return array_intersect_key( $settings, $groups );
    }

    /**
     * Run a change of the settings while no other request changes them.
     *
     * The change starts from what the database holds: this request may have
     * read the option before another one saved it.
     *
     * @since WEDOCS_SINCE
     *
     * @param callable $change Reads and saves the settings.
     *
     * @return mixed|\WP_Error What the change returned.
     */
    public function one_at_a_time( callable $change ) {
        global $wpdb;

        // The lock belongs to the whole database server, not to this site.
        $lock   = 'wedocs_' . md5( DB_NAME . $wpdb->prefix );
        $locked = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', $lock, self::LOCK_SECONDS ) );

        // Null: a database without such locks. There the last save wins.
        if ( '0' === $locked ) {
            return new \WP_Error( 'wedocs_settings_busy', __( 'Somebody else is saving the settings. Please try again.', 'wedocs' ), [ 'status' => 503 ] );
        }

        try {
            $stored = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION ) );

            if ( maybe_unserialize( $stored ) !== get_option( self::OPTION, null ) ) {
                wp_cache_delete( self::OPTION, 'options' );
                wp_cache_delete( 'alloptions', 'options' );
                wp_cache_delete( 'notoptions', 'options' );
            }

            return $change();
        } finally {
            if ( $locked ) {
                $wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $lock ) );
            }
        }
    }

    /**
     * Store some groups; everything else in the option stays as it is.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $groups Whole groups by ID.
     *
     * @return array|\WP_Error All settings as they are stored now.
     */
    public function save( array $groups ) {
        $settings = $this->all();

        // changed_groups() moved the old keys into this group.
        if ( isset( $groups['general'] ) ) {
            $settings = $this->without_flat_keys( $settings );
        }

        $settings = array_merge( $settings, $groups );

        // False also means that nothing changed.
        if ( ! update_option( self::OPTION, $settings ) && $this->all() !== $settings ) {
            return new \WP_Error( 'wedocs_settings_not_saved', __( 'The settings could not be saved. Please try again.', 'wedocs' ), [ 'status' => 500 ] );
        }

        return $settings;
    }

    /**
     * Move the settings of a version before 2.0 into the `general` group.
     *
     * A value the group has already wins, unless it is empty.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $settings Settings.
     *
     * @return array
     */
    private function without_flat_keys( array $settings ): array {
        $old = array_intersect_key( $settings, array_flip( self::FLAT_KEYS ) );

        if ( $old ) {
            $general             = is_array( $settings['general'] ?? null ) ? $settings['general'] : [];
            $settings            = array_diff_key( $settings, $old );
            $settings['general'] = array_filter( $general ) + $old + $general;
        }

        return $settings;
    }
}
