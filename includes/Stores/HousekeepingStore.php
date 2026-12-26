<?php

namespace WeDevs\WeDocs\Stores;

/**
 * Reads and writes the small options weDocs keeps about itself: its version,
 * how far the database update is, and which promotions were closed.
 *
 * @since WEDOCS_SINCE
 */
class HousekeepingStore {

    /**
     * Option holding how far the database update is.
     *
     * @var string
     */
    const UPGRADE_OPTION = 'wedocs_upgrader_runner';

    /**
     * Option that is there once a user has followed the link to rate weDocs.
     *
     * @var string
     */
    const RATED_OPTION = 'wedocs_admin_footer_text_rated';

    /**
     * Get the version whose update of the database ran last.
     *
     * @since WEDOCS_SINCE
     *
     * @return string Empty when none is stored.
     */
    public function installed_version(): string {
        return (string) get_option( 'wedocs_version', '' );
    }

    /**
     * Remember the version whose update of the database ran.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $version Version.
     *
     * @return void
     */
    public function set_installed_version( string $version ): void {
        update_option( 'wedocs_version', $version );
    }

    /**
     * Get how far the database update is.
     *
     * @since WEDOCS_SINCE
     *
     * @return string `running`, `done`, `close` once the user has seen the result, or empty when none ran.
     */
    public function upgrade_status(): string {
        return (string) get_option( self::UPGRADE_OPTION, '' );
    }

    /**
     * Set how far the database update is.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $status See upgrade_status().
     *
     * @return void
     */
    public function set_upgrade_status( string $status ): void {
        update_option( self::UPGRADE_OPTION, $status );
    }

    /**
     * Whether a promotion was closed.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $key Key of the promotion, which is the name of its option.
     *
     * @return bool
     */
    public function is_promotion_hidden( string $key ): bool {
        return 'hide' === get_option( $key );
    }

    /**
     * Remember that a promotion was closed.
     *
     * The key comes from a file on another server. An option that exists is
     * left alone, so no key can overwrite a setting of the site.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $key Key of the promotion.
     *
     * @return void
     */
    public function hide_promotion( string $key ): void {
        add_option( $key, 'hide' );
    }

    /**
     * Remember that weDocs was rated.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function set_rated(): void {
        update_option( self::RATED_OPTION, 'yes' );
    }
}
