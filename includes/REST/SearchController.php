<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\Analytics;
use WeDevs\WeDocs\Services\Search;

/**
 * Search for readers: `wedocs/v1/search`.
 *
 * Open to visitors. Every answer holds only docs the caller may read, and no
 * content of a doc. They only read, so they ask for no nonce. The one that
 * writes adds to a count, within the limits of Analytics.
 *
 * @since WEDOCS_SINCE
 */
class SearchController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'search';

    /**
     * Search.
     *
     * @var Search
     */
    private $search;

    /**
     * Analytics.
     *
     * @var Analytics
     */
    private $analytics;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param Search    $search    Search.
     * @param Analytics $analytics Analytics.
     */
    public function __construct( Search $search, Analytics $analytics ) {
        $this->search    = $search;
        $this->analytics = $analytics;
    }

    /**
     * Register the routes.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_routes() {
        $base = '/' . $this->rest_base;
        $args = $this->get_collection_params();

        register_rest_route( $this->namespace, $base, [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
                'args'                => $args,
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/quick', [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_quick_results' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
                'args'                => [
                    'query'    => $args['query'],
                    'per_page' => $args['per_page'],
                    'path'     => [
                        'description' => __( 'Whether each result also has the titles of the docs above it.', 'wedocs' ),
                        'type'        => 'boolean',
                        'default'     => false,
                    ],
                    'excerpt'  => [
                        'description' => __( 'Whether each result also has the text around the words, as plain text.', 'wedocs' ),
                        'type'        => 'boolean',
                        'default'     => false,
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, $base . '/count', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'count_search' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
                'args'                => [
                    'query'   => $args['query'],
                    'results' => [
                        'description' => __( 'Number of docs the reader was shown.', 'wedocs' ),
                        'type'        => 'integer',
                        'required'    => true,
                        'minimum'     => 0,
                        'maximum'     => 100000,
                    ],
                ],
            ],
        ] );
    }

    /**
     * Arguments of a search.
     *
     * @since WEDOCS_SINCE
     *
     * @return array
     */
    public function get_collection_params() {
        $params = parent::get_collection_params();

        $params['per_page']['default'] = 10;

        $params['query'] = [
            'description' => $params['search']['description'],
            'type'        => 'string',
            'required'    => true,
            'maxLength'   => 200,
        ];

        $params['in'] = [ 'description' => __( 'ID of the doc to search in.', 'wedocs' ) ] + $this->id_arg();

        unset( $params['search'] );

        return $params;
    }

    /**
     * Who may search: everybody. Search decides which docs each caller gets.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool
     */
    public function get_items_permissions_check( $request ) {
        return true;
    }

    /**
     * Search all docs, or one of them with `in`.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_items( $request ) {
        $found = $this->search->find( $request['query'], $request['page'], $request['per_page'], (int) $request['in'] );

        return is_wp_error( $found ) ? $found : $this->paginated( $found['items'], $found['total'], $request['per_page'] );
    }

    /**
     * Get the best matches while the reader types.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_quick_results( $request ) {
        return rest_ensure_response( $this->search->quick( $request['query'], $request['per_page'], $request['path'], $request['excerpt'] ) );
    }

    /**
     * Count a search for the dashboard. The browser asks once the reader stops
     * typing: only it knows that, and what it showed.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response Empty, whether it was counted or not.
     */
    public function count_search( $request ) {
        $this->analytics->count_search( $request['query'], $request['results'] );

        return new \WP_REST_Response( null, 204 );
    }
}
