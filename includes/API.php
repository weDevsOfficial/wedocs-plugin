<?php

namespace WeDevs\WeDocs;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\DocVisibility;

/**
 * API Class
 */
class API implements Hookable {

    /**
     * The route under `wp/v2/docs`.
     *
     * @var API\API
     */
    private $routes;

    /**
     * Doc visibility.
     *
     * @var DocVisibility
     */
    private $visibility;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE Takes the services.
     *
     * @param API\API       $routes     The route under `wp/v2/docs`.
     * @param DocVisibility $visibility Doc visibility.
     */
    public function __construct( API\API $routes, DocVisibility $visibility ) {
        $this->routes     = $routes;
        $this->visibility = $visibility;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'rest_api_init', [ $this, 'init_api' ] );

        add_filter( 'rest_prepare_docs', [ $this, 'set_pagination' ], 10, 3 );
    }

    /**
     * Initialize the API
     *
     * @return void
     */
    public function init_api() {
        $this->routes->register_routes();
    }

    /**
     * Set next and previous pagination.
     *
     * @param WP_REST_Response $response
     * @param WP_Post          $post
     * @param WP_REST_Request  $request  full data about the request
     */
    public function set_pagination( $response, $post, $request ) {
        // we don't want this for edit context
        if ( 'edit' == $request['context'] ) {
            return $response;
        }

        // is it a single request?
        $single = false;

        if ( isset( $request['id'] ) || $request['slug'] || 'sidebar' == $request['context'] ) {
            $single = true;
        }

        if ( !$single ) {
            return $response;
        }

        foreach ( [ 'next', 'prev' ] as $rel ) {
            $sibling = $this->visibility->sibling( $post->ID, 'next' === $rel );

            if ( $sibling ) {
                $response->add_link(
                    $rel,
                    rest_url( '/wp/v2/docs/' . $sibling->get_id() ),
                    [
                        'title' => $sibling->get_title(),
                        'link'  => get_permalink( $sibling->get_id() ),
                    ]
                );
            }
        }

        return $response;
    }
}
