<?php

namespace WeDevs\WeDocs\Services;

/**
 * Bounds how often one address may call an endpoint.
 *
 * Counts in a fixed window per bucket and address or user, by address in the same transient as
 * wedocs_rate_limit_ok(), so an old endpoint and its replacement that name the
 * same bucket share one limit.
 *
 * @since WEDOCS_SINCE
 */
class RateLimiter {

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
        $key  = 'wedocs_rl_' . $bucket . '_' . ( $user_id ? 'user_' . $user_id : md5( $ip ) );
        $data = get_transient( $key );

        if ( ! is_array( $data ) || ! isset( $data['count'], $data['start'] ) ) {
            $data = [
                'count' => 0,
                'start' => time(),
            ];
        }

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
        set_transient( $key, $data, $remaining );

        return null;
    }
}
