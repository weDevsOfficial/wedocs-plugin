<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\HousekeepingStore;

/**
 * Bounds how often one address may call an endpoint.
 *
 * Counts in a fixed window per bucket and address or user. Two endpoints that
 * name the same bucket share one limit.
 *
 * @since WEDOCS_SINCE
 */
class RateLimiter {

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
     * Count a call and refuse it when the window is full.
     *
     * The address is REMOTE_ADDR, or what the site makes of it with the
     * wedocs_client_ip filter: a forwarded-for header is the caller's to choose.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $bucket  Logical action name.
     * @param int    $max     Calls allowed in one window.
     * @param int    $window  Window length in seconds.
     * @param int    $user_id User to count for, whatever their address. 0 counts by address.
     *
     * @return \WP_Error|null Null when the call is within the limit. The error has the
     *                        status 429 and, in `retry_after`, the seconds until the window ends.
     */
    public function hit( string $bucket, int $max, int $window, int $user_id = 0 ): ?\WP_Error {
        // Behind a proxy all visitors have its address, unless the site names theirs with the wedocs_client_ip filter.
        $ip   = wedocs_get_client_ip();
        $ip   = $ip ? $ip : 'unknown';
        $key  = $bucket . '_' . ( $user_id ? 'user_' . $user_id : md5( $ip ) );
        $data = $this->store->calls( $key ) ?? [
            'count' => 0,
            'start' => time(),
        ];

        // Counted from the first call, so that calling again does not move the end.
        $remaining = max( 1, $window - ( time() - (int) $data['start'] ) );

        if ( (int) $data['count'] >= $max ) {
            return new \WP_Error(
                'wedocs_rate_limited',
                __( 'Too many requests. Please try again later.', 'wedocs' ),
                [
                    'status'      => 429,
                    'retry_after' => $remaining,
                ]
            );
        }

        ++$data['count'];
        $this->store->set_calls( $key, $data, $remaining );

        return null;
    }
}
