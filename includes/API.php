<?php

namespace WeDevs\WeDocs;

use WeDevs\WeDocs\Services\DocVisibility;
use WeDevs\WeDocs\Stores\DocStore;

/**
 * API Class
 */
class API {

    /**
     * Initialize the class
     */
    public function __construct() {
        add_action( 'rest_api_init', [ $this, 'init_api' ] );

        add_filter( 'rest_prepare_docs', [ $this, 'set_pagination' ], 10, 3 );
    }

    /**
     * Initialize the API
     *
     * @return void
     */
    public function init_api() {
        $api = new API\API();
        $api->register_routes();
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

        $store  = wedocs_get_container()->get( DocStore::class );
        $hidden = wedocs_get_container()->get( DocVisibility::class )->hidden_ids();

        foreach ( [ 'next', 'prev' ] as $rel ) {
            $sibling = $store->sibling( $post->ID, 'next' === $rel, $hidden );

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
