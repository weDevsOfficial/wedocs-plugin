<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\REST\Contracts\RestRoute;

/**
 * Base of every REST controller of weDocs.
 *
 * A controller sets $rest_base and registers its routes. A method of it holds
 * the permission check, the validation and one call to a service.
 *
 * An argument that has a type and neither a sanitize nor a validate callback is
 * checked against its whole schema by WordPress and answers 400. Giving it a
 * sanitize_callback replaces that check, so leave it out.
 *
 * @since WEDOCS_SINCE
 */
abstract class RestController extends \WP_REST_Controller implements RestRoute {

    /**
     * Bytes a text column holds.
     *
     * @var int
     */
    const TEXT_BYTES = 65535;

    /**
     * Namespace of every weDocs route.
     *
     * @var string
     */
    protected $namespace = 'wedocs/v1';

    /**
     * Whether the current user has a capability, on one object when an ID is given.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $cap       Capability.
     * @param int    $object_id Object ID, for a capability such as `edit_post`.
     *
     * @return bool|\WP_Error True, or the error to answer with: 401 for a visitor, 403 for a user.
     */
    protected function permission_cap( string $cap, int $object_id = 0 ) {
        if ( $object_id ? current_user_can( $cap, $object_id ) : current_user_can( $cap ) ) {
            return true;
        }

        return new \WP_Error( 'wedocs_permission_failure', __( 'Sorry, you are not allowed to do that.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
    }

    /**
     * The error for a text that does not fit a text column, null when it does.
     *
     * The database would refuse it, or cut it without a word.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $text Text.
     *
     * @return \WP_Error|null
     */
    protected function too_long( string $text ): ?\WP_Error {
        if ( strlen( $text ) <= self::TEXT_BYTES ) {
            return null;
        }

        return new \WP_Error( 'wedocs_text_too_long', __( 'That text is too long.', 'wedocs' ), [ 'status' => 400 ] );
    }

    /**
     * Argument for the ID in a route.
     *
     * Its pattern in the route must let a minus sign through (`-?\d+`), so that
     * -1 is answered with a 400 that names the argument.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    protected function id_arg(): array {
        return [
            'type'    => 'integer',
            'minimum' => 1,
        ];
    }

    /**
     * Argument for the IDs of a bulk request.
     *
     * One ID that is not a positive whole number refuses the request: absint()
     * would turn -1 into 1 and change another object.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    protected function ids_arg(): array {
        return [
            'required'    => true,
            'type'        => 'array',
            'items'       => $this->id_arg(),
            'minItems'    => 1,
            'uniqueItems' => true,
        ];
    }

    /**
     * Arguments of a list.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    public function get_collection_params() {
        return [
            'page'     => [
                'description' => __( 'Current page of the collection.', 'wedocs' ),
                'type'        => 'integer',
                'default'     => 1,
                'minimum'     => 1,
                'maximum'     => 1000000,
            ],
            'per_page' => [
                'description' => __( 'Maximum number of items to be returned in result set.', 'wedocs' ),
                'type'        => 'integer',
                'default'     => 20,
                'minimum'     => 1,
                'maximum'     => 100,
            ],
            'search'   => [
                'description' => __( 'Limit results to those matching a string.', 'wedocs' ),
                'type'        => 'string',
                'default'     => '',
                'maxLength'   => 200,
            ],
        ];
    }

    /**
     * Answer with one page of a list.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $rows     Rows of the page.
     * @param int   $total    Rows on all pages.
     * @param int   $per_page Rows on a page.
     *
     * @return \WP_REST_Response
     */
    protected function paginated( array $rows, int $total, int $per_page ): \WP_REST_Response {
        $response = new \WP_REST_Response( $rows );

        $response->header( 'X-WP-Total', (string) $total );
        $response->header( 'X-WP-TotalPages', (string) (int) ceil( $total / $per_page ) );

        return $response;
    }

    /**
     * A stored date in the format of the REST API, null when there is none.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $date Date as the database holds it.
     *
     * @return string|null
     */
    protected function cast_date( string $date ): ?string {
        return '' === $date || '0000-00-00 00:00:00' === $date ? null : mysql_to_rfc3339( $date );
    }
}
