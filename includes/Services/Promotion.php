<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\HousekeepingStore;

/**
 * The promotion weDocs shows to administrators, read once a day from a file of
 * weDevs.
 *
 * WeDevs\WeDocs\Admin\Promotion prints the same one on the screens of
 * WordPress, from the same transient.
 *
 * @since WEDOCS_SINCE
 */
class Promotion {

    /**
     * Texts taken from the file.
     *
     * @var string[]
     */
    const TEXTS = [ 'key', 'title', 'content', 'action_title', 'action_url', 'start_date', 'end_date' ];

    /**
     * Housekeeping store.
     *
     * @var HousekeepingStore
     */
    private $store;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param HousekeepingStore $store Housekeeping store.
     */
    public function __construct( HousekeepingStore $store ) {
        $this->store = $store;
    }

    /**
     * Get the promotion to show now.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, string>|null Null when there is none, or it was closed.
     */
    public function current(): ?array {
        /**
         * Whether to show the remote upgrade promo. weDocs Pro turns it off
         * while its licence is active, so paying customers are not asked to
         * buy Premium.
         *
         * @since 2.6.2
         *
         * @param bool $show Whether to show the promo.
         */
        if ( ! apply_filters( 'wedocs_show_promotional_notice', true ) ) {
            return null;
        }

        $promotion = $this->latest();

        if (
            '' === $promotion['key']
            || '' === $promotion['start_date']
            || $this->store->is_promotion_hidden( $promotion['key'] )
            || strtotime( $promotion['start_date'] ) >= time()
            || strtotime( $promotion['end_date'] ) <= time()
        ) {
            return null;
        }

        $promotion['action_url'] = esc_url_raw( $promotion['action_url'], [ 'http', 'https' ] );
        $promotion['logo_url']   = WEDOCS_LOGO_URL;

        return $promotion;
    }

    /**
     * Do not show a promotion again.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $key Its key. Only the latest promotion can be closed.
     *
     * @return true|\WP_Error
     */
    public function hide( string $key ) {
        if ( '' === $key || $this->latest()['key'] !== $key ) {
            return new \WP_Error( 'wedocs_promotion_invalid_key', __( 'There is no such promotion.', 'wedocs' ), [ 'status' => 404 ] );
        }

        $this->store->hide_promotion( $key );

        return true;
    }

    /**
     * Do not ask for a rating in the footer again.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function hide_rating(): void {
        $this->store->set_rated();
    }

    /**
     * Whether the user has followed the link to rate weDocs.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool
     */
    public function is_rated(): bool {
        return $this->store->is_rated();
    }

    /**
     * Get the latest promotion, whether or not it is shown now.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, string> Every key of TEXTS, empty when the file does not have it.
     */
    private function latest(): array {
        $promotion = get_transient( WEDOCS_PROMO_KEY );

        if ( false === $promotion ) {
            $response  = wp_remote_get( WEDOCS_PROMO_URL, [ 'timeout' => 15 ] );
            $promotion = 200 === wp_remote_retrieve_response_code( $response ) ? wp_remote_retrieve_body( $response ) : '[]';

            set_transient( WEDOCS_PROMO_KEY, $promotion, DAY_IN_SECONDS );
        }

        // Text from here, an array from weDocs 2.
        $promotion = is_string( $promotion ) ? json_decode( $promotion, true ) : $promotion;
        $texts     = array_fill_keys( self::TEXTS, '' );
        $found     = array_filter( is_array( $promotion ) ? array_intersect_key( $promotion, $texts ) : [], 'is_string' );

        return array_map( 'wp_strip_all_tags', $found ) + $texts;
    }
}
