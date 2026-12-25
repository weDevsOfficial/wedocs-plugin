<?php

namespace WeDevs\WeDocs\API;

use WP_Error;
use WP_Query;
use WP_REST_Controller;
use WP_REST_Server;

class API extends WP_REST_Controller {

    /**
     * Post type
     *
     * @var string
     */
    protected $post_type = 'docs';

    /**
     * Parent API class
     *
     * @var \WeDevs\WeDocs\API
     */
    protected $api;

    /**
     * Initialize the class
     */
    public function __construct( $api ) {
        $this->namespace = 'wp/v2';
        $this->rest_base = 'docs';

        $this->api = $api;

        // Register settings api.
        $settings_api = new SettingsApi( $api );
        $settings_api->register_api();

        // Register upgrader api.
        $upgrader_api = new UpgraderApi( $api );
        $upgrader_api->register_api();
    }

    /**
     * Register the routes for the objects of the controller.
     */
    public function register_routes() {
        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)/feedback', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'handle_feedback' ],
                'permission_callback' => [ $this, 'create_item_permissions_check' ],
                'args'                => [
                    'name' => [
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'email' => [
                        'description' => __( 'Email address of the author.' ),
                        'type'        => 'string',
                        'format'      => 'email',
                    ],
                    'subject' => [
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'message' => [
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_textarea_field',
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)/helpfullness', [
            [
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => [ $this, 'update_helpfullness' ],
                'permission_callback' => [ $this, 'helpful_update_permissions_check', ],
                'args'                => [
                    'type' => [
                        'required' => true,
                        'type'     => 'string',
                        'enum'     => [ 'positive', 'negative' ],
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)/', [
            [
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => array( $this, 'delete_item' ),
                'permission_callback' => array( $this, 'delete_item_permissions_check' ),
                'args'                => array(
                    'force' => array(
                        'default' => false,
                    ),
                ),
            ]
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)/parents', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_parents' ],
                'permission_callback' => [ $this, 'get_parents_permissions_check' ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/helpfulness', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_helpful_docs' ),
                'permission_callback' => '__return_true',
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/contributors', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_documentation_contributors' ),
                'permission_callback' => '__return_true',
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/search', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'search_docs' ],
                'permission_callback' => '__return_true',
                'args'                => [
                    'context' => [
                        'description'       => __( 'Scope under which the request is made; determines fields present in response.', 'wedocs' ),
                        'type'              => 'string',
                        'enum'              => [ 'view', 'embed', 'edit' ],
                        'default'           => 'view',
                        'sanitize_callback' => 'sanitize_key',
                        'validate_callback' => 'rest_validate_request_arg',
                    ],
                    'query' => [
                        'required'          => true,
                        'type'              => 'string',
                        'description'       => __( 'Limit results to those matching a string.', 'wedocs' ),
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => 'rest_validate_request_arg',
                    ],
                    'in' => [
                        'required'          => false,
                        'type'              => 'integer',
                        'description'       => __( 'The ID for the parent of the object.', 'wedocs' ),
                        'sanitize_callback' => 'absint',
                        'validate_callback' => 'rest_validate_request_arg',
                    ],
                    'page' => [
                        'description'       => __( 'Current page of the collection.', 'wedocs' ),
                        'type'              => 'integer',
                        'default'           => 1,
                        'sanitize_callback' => 'absint',
                        'validate_callback' => 'rest_validate_request_arg',
                        'minimum'           => 1,
                    ],
                    'per_page' => [
                        'description'       => __( 'Maximum number of items to be returned in result set.', 'wedocs' ),
                        'type'              => 'integer',
                        'default'           => 10,
                        'minimum'           => 1,
                        'maximum'           => 100,
                        'sanitize_callback' => 'absint',
                        'validate_callback' => 'rest_validate_request_arg',
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/sorting_status', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_sortable_status' ],
                'permission_callback' => [ $this, 'sortable_item_permissions_check' ],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'update_sortable_status' ],
                'permission_callback' => [ $this, 'sortable_item_permissions_check' ],
                'args'                => [
                    'sortable_status' => [
                        'required'          => true,
                        'type'              => 'boolean',
                        'sanitize_callback' => 'rest_sanitize_boolean',
                    ],
                    'documentations'  => [
                        'required'    => true,
                        'type'        => 'object',
                        'description' => __( 'Documentations data', 'wedocs' ),
                    ]
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/need_sorting_status', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_need_sortable_status' ],
                'permission_callback' => [ $this, 'sortable_item_permissions_check' ],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'update_need_sortable_status' ],
                'permission_callback' => [ $this, 'sortable_item_permissions_check' ],
                'args'                => [
                    'need_sortable_status' => [
                        'required'          => true,
                        'type'              => 'boolean',
                        'sanitize_callback' => 'rest_sanitize_boolean',
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/update_docs_status', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'update_docs_status' ],
                'permission_callback' => [ $this, 'sortable_item_permissions_check' ],
                'args'                => [
                    'data' => array(
                        'type'        => 'object',
                        'description' => esc_html__( 'Collective documents object', 'wedocs' ),
                        'properties'  => array(
                            'docIds' => array(
                                'type' => 'object',
                            ),
                            'status' => array(
                                'type' => 'string',
                            ),
                            'parentId' => array(
                                'type' => 'integer',
                            ),
                        ),
                    ),
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/promotion-notice', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_promotional_notice' ],
                'permission_callback' => [ $this, 'get_promotional_notice_check' ],
            ]
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/hide-promotion-notice', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'handle_hide_promotion_notice' ],
                'permission_callback' => [ $this, 'get_promotional_notice_check' ],
            ]
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/ai/generate', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'generate_ai_content' ],
                'permission_callback' => [ $this, 'ai_generate_permissions_check' ],
                'args'                => [
                    'prompt'       => [
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_textarea_field',
                    ],
                    'provider'     => [
                        'required'          => false,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'model'        => [
                        'required'          => false,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'maxTokens'    => [
                        'required' => false,
                        'type'     => 'integer',
                        'default'  => 2000,
                    ],
                    'temperature'  => [
                        'required' => false,
                        'type'     => 'number',
                        'default'  => 0.7,
                    ],
                    'systemPrompt' => [
                        'required'          => false,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_textarea_field',
                    ],
                    'images'       => [
                        'required'          => false,
                        'type'              => 'array',
                        'default'           => [],
                        'description'       => __( 'Array of attachment IDs for vision analysis.', 'wedocs' ),
                        'sanitize_callback' => function( $images ) {
                            if ( ! is_array( $images ) ) {
                                return [];
                            }

                            $sanitized = [];

                            foreach ( $images as $item ) {
                                $attachment_id = null;

                                // Support both formats: [759] or [{"id": 759}]
                                if ( is_array( $item ) && isset( $item['id'] ) ) {
                                    // Object format from JSON: {"id": 759}
                                    $attachment_id = absint( $item['id'] );
                                } elseif ( is_object( $item ) && isset( $item->id ) ) {
                                    // Object format: stdClass with id property
                                    $attachment_id = absint( $item->id );
                                } elseif ( is_numeric( $item ) ) {
                                    // Direct integer format: 759
                                    $attachment_id = absint( $item );
                                }

                                // Only add valid attachment IDs
                                if ( $attachment_id > 0 ) {
                                    $sanitized[] = $attachment_id;
                                }
                            }

                            // Remove duplicates and reindex array
                            return array_values( array_unique( $sanitized ) );
                        },
                        'validate_callback' => function( $images ) {
                            if ( ! is_array( $images ) ) {
                                return new WP_Error(
                                    'wedocs_invalid_images_type',
                                    __( 'Images parameter must be an array.', 'wedocs' ),
                                    [ 'status' => 400 ]
                                );
                            }

                            if ( empty( $images ) ) {
                                // Empty array is valid
                                return true;
                            }

                            foreach ( $images as $index => $item ) {
                                $attachment_id = null;

                                // Support both formats
                                if ( is_array( $item ) && isset( $item['id'] ) ) {
                                    $attachment_id = absint( $item['id'] );
                                } elseif ( is_object( $item ) && isset( $item->id ) ) {
                                    $attachment_id = absint( $item->id );
                                } elseif ( is_numeric( $item ) ) {
                                    $attachment_id = absint( $item );
                                } else {
                                    return new WP_Error(
                                        'wedocs_invalid_image_format',
                                        sprintf(
                                            /* translators: %d: array index */
                                            __( 'Image at index %d must be an integer ID or object with id property. Example: [759] or [{"id": 759}]', 'wedocs' ),
                                            $index
                                        ),
                                        [ 'status' => 400 ]
                                    );
                                }

                                // Validate attachment ID is positive
                                if ( $attachment_id <= 0 ) {
                                    return new WP_Error(
                                        'wedocs_invalid_attachment_id',
                                        sprintf(
                                            /* translators: %d: array index */
                                            __( 'Invalid attachment ID at index %d.', 'wedocs' ),
                                            $index
                                        ),
                                        [ 'status' => 400 ]
                                    );
                                }

                                // Validate attachment exists and is an image
                                if ( ! wp_attachment_is_image( $attachment_id ) ) {
                                    return new WP_Error(
                                        'wedocs_invalid_attachment',
                                        sprintf(
                                            /* translators: %d: attachment ID */
                                            __( 'Attachment ID %d is not a valid image or does not exist.', 'wedocs' ),
                                            $attachment_id
                                        ),
                                        [ 'status' => 400 ]
                                    );
                                }
                            }

                            return true;
                        },
                    ],
                ],
            ],
        ] );

        // Dynamic model list endpoint — proxies the provider's models API.
        register_rest_route( $this->namespace, '/' . $this->rest_base . '/ai/models/(?P<provider>[a-z0-9_-]+)', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_ai_models' ],
                'permission_callback' => [ $this, 'ai_generate_permissions_check' ],
                'args'                => [
                    'provider' => [
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                    'refresh'  => [
                        'required' => false,
                        'type'     => 'boolean',
                        'default'  => false,
                    ],
                ],
            ],
        ] );

        // Image upload endpoint for AI Doc Writer.
        register_rest_route( $this->namespace, '/' . $this->rest_base . '/ai/upload-image', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'upload_temp_image' ],
                'permission_callback' => [ $this, 'ai_upload_permissions_check' ],
            ],
        ] );


        // AI Summary endpoints
        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)/ai-summary', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_ai_summary' ],
                'permission_callback' => [ $this, 'get_ai_summary_permissions_check' ],
                'args'                => [
                    'id' => [
                        'validate_callback' => function( $param, $request, $key ) {
                            return is_numeric( $param );
                        }
                    ],
                ],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'save_ai_summary' ],
                'permission_callback' => [ $this, 'edit_ai_summary_permissions_check' ],
                'args'                => [
                    'id' => [
                        'validate_callback' => function( $param, $request, $key ) {
                            return is_numeric( $param );
                        }
                    ],
                    'summary' => [
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'wp_kses_post',
                    ],
                ],
            ],
            [
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => [ $this, 'delete_ai_summary' ],
                'permission_callback' => [ $this, 'edit_ai_summary_permissions_check' ],
                'args'                => [
                    'id' => [
                        'validate_callback' => function( $param, $request, $key ) {
                            return is_numeric( $param );
                        }
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)/ai-summary/generate', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [ $this, 'generate_ai_summary' ],
                'permission_callback' => [ $this, 'generate_summary_permissions_check' ],
                'args'                => [
                    'id' => [
                        'validate_callback' => function( $param, $request, $key ) {
                            return is_numeric( $param );
                        }
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/listing', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_docs_listing' ],
                'permission_callback' => [ $this, 'listing_permissions_check' ],
                'args'                => [
                    'page'     => [
                        'default'           => 1,
                        'type'              => 'integer',
                        'minimum'           => 1,
                        'sanitize_callback' => 'absint',
                        'validate_callback' => 'rest_validate_request_arg',
                    ],
                    'per_page' => [
                        'default'           => 20,
                        'type'              => 'integer',
                        'minimum'           => 1,
                        'maximum'           => 100,
                        'sanitize_callback' => 'absint',
                        'validate_callback' => 'rest_validate_request_arg',
                    ],
                    'search'   => [
                        'default'           => '',
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/children', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_docs_children' ],
                'permission_callback' => [ $this, 'listing_permissions_check' ],
                'args'                => [
                    'parent' => [
                        'required'          => true,
                        'type'              => 'array',
                        'items'             => [ 'type' => 'integer' ],
                        'sanitize_callback' => function ( $value ) {
                            return array_values( array_unique( array_filter( array_map( 'absint', (array) $value ) ) ) );
                        },
                    ],
                ],
            ],
        ] );
    }

    /**
     * Permission check for the admin listing endpoints.
     *
     * Mirrors the capability the weDocs admin menu itself is registered with, so
     * anyone who can reach the screen can populate it.
     *
     * @since 2.4.1
     *
     * @return \WP_Error|bool
     */
    public function listing_permissions_check() {
        if ( ! current_user_can( wedocs_get_publish_cap() ) && ! current_user_can( 'edit_docs' ) ) {
            return new WP_Error(
                'wedocs_permission_failure',
                __( 'Unauthorized permission error', 'wedocs' ),
                [ 'status' => rest_authorization_required_code() ]
            );
        }

        return true;
    }

    /**
     * Statuses the current user is allowed to see in the admin listing.
     *
     * @since 2.4.1
     *
     * @return array
     */
    protected function get_listing_statuses() {
        $statuses = [ 'publish' ];

        if ( current_user_can( 'edit_docs' ) || current_user_can( wedocs_get_publish_cap() ) ) {
            $statuses = [ 'publish', 'draft', 'pending', 'future', 'private' ];
        }

        return $statuses;
    }

    /**
     * Shape a doc row for the admin tree.
     *
     * Deliberately mirrors the handful of fields the tree reads from the
     * collection endpoint, so the store can treat both sources identically.
     *
     * @since 2.4.1
     *
     * @param \WP_Post $post
     *
     * @return array
     */
    protected function prepare_listing_item( $post ) {
        return [
            'id'            => (int) $post->ID,
            'parent'        => (int) $post->post_parent,
            'menu_order'    => (int) $post->menu_order,
            'title'         => [ 'rendered' => get_the_title( $post ) ],
            'status'        => $post->post_status,
            'slug'          => $post->post_name,
            'modified'      => mysql_to_rfc3339( $post->post_modified ),
            'comment_count' => (int) $post->comment_count,
            'link'          => get_permalink( $post ),
            'meta'          => [
                '_is_vendor_doc' => (string) get_post_meta( $post->ID, '_is_vendor_doc', true ),
            ],
        ];
    }

    /**
     * Paginated listing of top-level docs, with descendant counts attached.
     *
     * The admin tree used to fetch every doc just to render root cards and their
     * "N sections / N articles" badges. That meant pulling the entire tree — the
     * dominant cost on large sites. Here the roots are paginated and the counts
     * come from a single aggregate query, so children are only fetched when a
     * doc is actually opened.
     *
     * @since 2.4.1
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response
     */
    public function get_docs_listing( $request ) {
        global $wpdb;

        $page     = max( 1, (int) $request['page'] );
        $per_page = max( 1, (int) $request['per_page'] );
        $search   = trim( (string) $request['search'] );
        $statuses = $this->get_listing_statuses();

        $query_args = [
            'post_type'              => 'docs',
            'post_status'            => $statuses,
            'post_parent'            => 0,
            'posts_per_page'         => $per_page,
            'paged'                  => $page,
            'orderby'                => [ 'menu_order' => 'ASC', 'ID' => 'ASC' ],
            'ignore_sticky_posts'    => true,
            'no_found_rows'          => false,
            'update_post_term_cache' => false,
        ];

        // The tree's search box has always matched titles only, so keep WP_Query
        // from widening it to post content.
        $title_search = null;

        if ( '' !== $search ) {
            $title_search = $search;

            $filter_title_search = function ( $where, $wp_query ) use ( &$filter_title_search, $title_search ) {
                global $wpdb;

                remove_filter( 'posts_where', $filter_title_search, 10 );

                return $where . $wpdb->prepare(
                    " AND {$wpdb->posts}.post_title LIKE %s",
                    '%' . $wpdb->esc_like( $title_search ) . '%'
                );
            };

            add_filter( 'posts_where', $filter_title_search, 10, 2 );
        }

        $query = new \WP_Query( $query_args );
        $items = array_map( [ $this, 'prepare_listing_item' ], $query->posts );

        // Attach section/article counts for the roots on this page using a single
        // aggregate query rather than loading their descendants.
        $root_ids = wp_list_pluck( $items, 'id' );

        if ( ! empty( $root_ids ) ) {
            $counts = $this->get_descendant_counts( $root_ids, $statuses );

            foreach ( $items as $index => $item ) {
                $items[ $index ]['sections_count'] = isset( $counts[ $item['id'] ] ) ? $counts[ $item['id'] ]['sections'] : 0;
                $items[ $index ]['articles_count'] = isset( $counts[ $item['id'] ] ) ? $counts[ $item['id'] ]['articles'] : 0;
            }
        }

        $response = rest_ensure_response( $items );
        $response->header( 'X-WP-Total', (int) $query->found_posts );
        $response->header( 'X-WP-TotalPages', (int) $query->max_num_pages );

        return $response;
    }

    /**
     * Section and article counts for a set of root docs.
     *
     * "Sections" are the direct children of a root. "Articles" are every doc
     * below the sections, nested sub-articles included, so the count matches
     * what the tree and the sidebar list. The tree is walked one level per
     * query, so the cost grows with the depth, not with the number of docs.
     *
     * @since 2.4.1
     * @since 2.6.1 Articles include nested sub-articles.
     *
     * @param array $root_ids
     * @param array $statuses
     *
     * @return array Keyed by root ID, each with `sections` and `articles` counts.
     */
    protected function get_descendant_counts( $root_ids, $statuses ) {
        $root_ids = array_values( array_filter( array_map( 'absint', (array) $root_ids ) ) );

        if ( empty( $root_ids ) || empty( $statuses ) ) {
            return [];
        }

        $counts = [];

        foreach ( $root_ids as $root_id ) {
            $counts[ $root_id ] = [
                'sections' => 0,
                'articles' => 0,
            ];
        }

        // Map each doc of the current level to the root it belongs to.
        $root_of = array_combine( $root_ids, $root_ids );
        $level   = 0;

        while ( ! empty( $root_of ) ) {
            $children = $this->get_children_parent_map( array_keys( $root_of ), $statuses );
            $next     = [];

            foreach ( $children as $child_id => $parent_id ) {
                $root_id = $root_of[ $parent_id ];
                $key     = 0 === $level ? 'sections' : 'articles';

                ++$counts[ $root_id ][ $key ];
                $next[ $child_id ] = $root_id;
            }

            $root_of = $next;
            ++$level;
        }

        return $counts;
    }

    /**
     * Child ID to parent ID map for the direct children of a set of docs.
     *
     * @since 2.6.1
     *
     * @param array $parent_ids
     * @param array $statuses
     *
     * @return array Keyed by child ID, valued by its parent ID.
     */
    protected function get_children_parent_map( $parent_ids, $statuses ) {
        global $wpdb;

        $parent_ids = array_map( 'absint', (array) $parent_ids );

        if ( empty( $parent_ids ) ) {
            return [];
        }

        $id_placeholders     = implode( ', ', array_fill( 0, count( $parent_ids ), '%d' ) );
        $status_placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders built above, values passed to prepare().
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ID, post_parent
                 FROM {$wpdb->posts}
                 WHERE post_type = 'docs'
                   AND post_status IN ( {$status_placeholders} )
                   AND post_parent IN ( {$id_placeholders} )",
                array_merge( $statuses, $parent_ids )
            )
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        $map = [];

        foreach ( $rows as $row ) {
            $map[ (int) $row->ID ] = (int) $row->post_parent;
        }

        return $map;
    }

    /**
     * Fetch the direct children of one or more docs.
     *
     * Used to expand a branch of the tree on demand instead of shipping every
     * descendant up front.
     *
     * @since 2.4.1
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response
     */
    public function get_docs_children( $request ) {
        $parents = array_map( 'absint', (array) $request['parent'] );
        $parents = array_values( array_filter( $parents ) );

        if ( empty( $parents ) ) {
            return rest_ensure_response( [] );
        }

        $query = new \WP_Query( [
            'post_type'              => 'docs',
            'post_status'            => $this->get_listing_statuses(),
            'post_parent__in'        => $parents,
            'posts_per_page'         => -1,
            'orderby'                => [ 'menu_order' => 'ASC', 'ID' => 'ASC' ],
            'ignore_sticky_posts'    => true,
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ] );

        return rest_ensure_response( array_map( [ $this, 'prepare_listing_item' ], $query->posts ) );
    }

    /**
     * Get need sortable status.
     *
     * @since 2.0.0
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure.
     */
    public function get_need_sortable_status() {
        $need_sortable_status = get_option( 'wedocs_need_sortable_status', false );
        return rest_ensure_response( $need_sortable_status );
    }

    /**
     * Get sortable status.
     *
     * @since 2.0.0
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure.
     */
    public function get_sortable_status() {
        $need_sortable_status = get_option( 'wedocs_sortable_status', false );
        return rest_ensure_response( $need_sortable_status );
    }

    /**
     * Update need sortable status.
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure.
     */
    public function update_need_sortable_status( $request ) {
        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'rest_not_logged_in', __( 'You are not currently logged in.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
        }

        if ( ! current_user_can( 'edit_docs' ) ) {
            return new WP_Error( 'wedocs_permission_failure', __( 'Unauthorized permission error', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
        }

        if ( ! isset( $request['need_sortable_status'] ) ) {
            return new WP_Error( 'wedocs_required_args', __( 'Currently sortable status not given', 'wedocs' ) );
        }

        update_option( 'wedocs_need_sortable_status', $request['need_sortable_status'] );
        return rest_ensure_response( $request['need_sortable_status'] );
    }

    /**
     * Update sortable status.
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure.
     */
    public function update_sortable_status( $request ) {
        // Check log in status.
        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'rest_not_logged_in', __( 'You are not currently logged in.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
        }

        // Check current user is admin.
        if ( ! current_user_can( 'edit_docs' ) ) {
            return new WP_Error( 'wedocs_permission_failure', __( 'Unauthorized permission error', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
        }

        // Check sortable status is running or not.
        if ( ! isset( $request['sortable_status'] ) ) {
            return new WP_Error( 'wedocs_required_args', __( 'Currently sortable status not given', 'wedocs' ) );
        }

        // Make sortable status running.
        update_option( 'wedocs_sortable_status', true );
        foreach ( $request['documentations'] as $index => $doc ) {
            $doc_id = isset( $doc['id'] ) ? absint( $doc['id'] ) : 0;

            // Only reorder docs the current user can edit; never touch other post types.
            if ( 'docs' !== get_post_type( $doc_id ) || ! current_user_can( 'edit_post', $doc_id ) ) {
                continue;
            }

            $post_data = [
                'ID'          => $doc_id,
                'menu_order'  => $index,
            ];

            wp_update_post( $post_data, true );
        }

        // Reset sortable statuses.
        update_option( 'wedocs_sortable_status', false );
        update_option( 'wedocs_need_sortable_status', false );
        return rest_ensure_response( false );
    }

    /**
     * Update collective docs status.
     *
     * @since 2.0.2
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure.
     */
    public function update_docs_status( $request ) {
        $status     = false;
        $new_status = ! empty( $request['status'] ) ? sanitize_key( $request['status'] ) : 'publish';
        $doc_ids    = ! empty( $request['docIds'] ) ? array_map( 'intval', (array) $request['docIds'] ) : array();

        if ( ! in_array( $new_status, array( 'publish', 'private' ), true ) ) {
            return new WP_Error( 'wedocs_invalid_status', __( 'Invalid documentation status.', 'wedocs' ), [ 'status' => 400 ] );
        }

        // Both allowed statuses publish content, so the user needs the docs publish cap.
        $docs_type = get_post_type_object( 'docs' );
        if ( ! current_user_can( $docs_type->cap->publish_posts ) ) {
            return rest_ensure_response( $status );
        }

        // Collect every descendant of the given doc on the server. The admin
        // screen only holds top-level docs, so a client-built list came out
        // empty and a private doc left its sections and articles public.
        $parent_id = ! empty( $request['parentId'] ) ? absint( $request['parentId'] ) : 0;
        if ( $parent_id && 'docs' === get_post_type( $parent_id ) ) {
            $doc_ids = array_merge( $doc_ids, wedocs_get_doc_descendant_ids( $parent_id ) );
        }

        foreach ( array_unique( $doc_ids ) as $doc_id ) {
            // Only docs the current user can edit; never touch other post types.
            if ( 'docs' !== get_post_type( $doc_id ) || ! current_user_can( 'edit_post', $doc_id ) ) {
                continue;
            }

            $doc_status = get_post_status( $doc_id );
            if ( ! in_array( $doc_status, array( 'publish', 'private' ), true ) ) {
                continue;
            }

            $post_data = array(
                'ID'          => $doc_id,
                'post_status' => $new_status,
            );

            $status = wp_update_post( $post_data );
        }

        return rest_ensure_response( $status );
    }

    /**
     * Check sortable items permission check.
     *
     * @since 2.0.0
     *
     * @return \WP_Error|bool
     */
    public function sortable_item_permissions_check() {
        if ( ! current_user_can( 'edit_docs' ) ) {
            return new WP_Error( 'wedocs_permission_failure', __( 'Unauthorized permission error', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
        }

        return true;
    }

    /**
     * [handle_feedback description].
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure
     */
    public function handle_feedback( $request ) {
        $id = (int) $request['id'];

        if ( 'docs' !== get_post_type( $id ) ) {
            return new WP_Error( 'rest_doc_invalid_id', __( 'Invalid doc ID.', 'wedocs' ), [ 'status' => 404 ] );
        }

        // Anyone can call this and it sends mail, so throttle per IP.
        if ( ! wedocs_rate_limit_ok( 'doc_feedback', 5, HOUR_IN_SECONDS ) ) {
            return new WP_Error( 'wedocs_rate_limited', __( 'Too many requests. Please try again later.', 'wedocs' ), [ 'status' => 429 ] );
        }

        if ( !is_user_logged_in() ) {
            $name  = $request['name'];
            $email = $request['email'];
        } else {
            $user  = wp_get_current_user();
            $name  = $user->display_name;
            $email = $user->user_email;
        }

        if ( ! wedocs_doc_feedback_email( $id, $name, $email, $request['subject'], $request['message'] ) ) {
            return new WP_Error( 'wedocs_mail_failed', __( 'Your message could not be sent. Please try again later.', 'wedocs' ), [ 'status' => 500 ] );
        }

        return rest_ensure_response( [
            'success' => true,
        ] );
    }

    /**
     * [handle_feedback description].
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure
     */
    public function update_helpfullness( $request ) {
        $valid_check = $this->get_doc( $request['id'] );

        if ( is_wp_error( $valid_check ) ) {
            return $valid_check;
        }

        $type  = $request['type'];
        $count = (int) get_post_meta( $request['id'], $type, true );

        update_post_meta( $request['id'], $type, $count + 1 );

        return rest_ensure_response( [
            'success' => true,
        ] );
    }

    /**
     * Get parents of a document.
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response
     */
    public function get_parents( $request ) {
        $doc = $this->get_doc( $request['id'] );

        if ( is_wp_error( $doc ) ) {
            return $doc;
        }

        // forcefully set the context
        $request['context'] = 'sidebar';

        $ancestors = [];
        $root      = $parent      = false;

        if ( $doc->post_parent ) {
            $ancestors = get_post_ancestors( $doc->ID );
            $root      = count( $ancestors ) - 1;
            $parent    = $ancestors[$root];
        } else {
            $parent = $doc->ID;
        }

        $docs = get_pages( [
            'order'     => 'menu_order',
            'child_of'  => $parent,
            'post_type' => 'docs',
        ] );

        $result = [];

        // add the parent by-default as the first element
        $parent_doc = ( $parent == $doc->ID ) ? $doc : get_post( $parent );

        if ( $parent_doc && $this->can_read_doc( $parent_doc ) ) {
            $data     = $this->prepare_item_for_response( $parent_doc, $request );
            $result[] = $this->prepare_response_for_collection( $data );
        }

        // now, process the child
        foreach ( $docs as $key => $doc ) {
            if ( ! $this->can_read_doc( $doc ) ) {
                continue;
            }

            $data = $this->prepare_item_for_response( $doc, $request );
            $data = $this->api->set_pagination( $data, $doc, $request );

            $result[] = $this->prepare_response_for_collection( $data );
        }

        $response = rest_ensure_response( $result );

        return $response;
    }

    /**
     * Get top helpful documentations.
     *
     * @since 2.0.0
     *
     * @return mixed
     */
    public function get_helpful_docs() {
        // Get all docs, excluding vendor-only docs.
        $args = array(
            'post_type'      => 'docs',
            'posts_per_page' => -1,
            'meta_query'     => wedocs_exclude_vendor_doc_meta_query(),
        );

        $docs = get_posts( $args );

        // Create an array to store the vote counts
        $vote_counts = array();

        // Loop through each post and calculate the vote count
        foreach ( $docs as $doc ) {
            if ( empty( $doc->ID ) ) {
                continue;
            }

            // Get feedback counts
            $positive = (int) get_post_meta($doc->ID, 'positive', true);
            $negative = (int) get_post_meta($doc->ID, 'negative', true);
            if ( empty( $positive ) && empty( $negative ) ) {
                continue;
            }

            $vote_count              = $positive - $negative;
            $vote_counts[ $doc->ID ] = $vote_count;
        }

        // Sort the vote counts in descending order
        arsort( $vote_counts );

        // Get the top 10 post IDs
        $top_10_post_ids = array_slice( array_keys( $vote_counts ), 0, 10 );

        return rest_ensure_response( $top_10_post_ids );
    }

    /**
     * Get documentation contributors.
     *
     * @since 2.0.0
     *
     * @param \WP_REST_Request $request
     *
     * @return mixed
     */
    public function get_documentation_contributors( $request ) {
        $args = array(
            'post_type'      => 'docs',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => array(
                'relation' => 'AND',
                array(
                    'key'     => 'wedocs_contributors',
                    'value'   => '',
                    'compare' => '!=',
                ),
                wedocs_exclude_vendor_doc_meta_query(),
            ),
        );

        $docs         = get_posts( $args );
        $contributors = array();
        $hidden       = wedocs_get_container()->get( \WeDevs\WeDocs\Services\DocVisibility::class )->hidden_ids();
        foreach ( $docs as $doc ) {
            if ( in_array( (int) $doc->ID, $hidden, true ) ) {
                continue;
            }

            $data             = array();
            $doc_contributors = (array) get_post_meta( $doc->ID, 'wedocs_contributors', true );
            foreach ( $doc_contributors as $contributor_id ) {
                $user_data = get_userdata( $contributor_id );
                if ( ! $user_data ) {
                    continue;
                }
                $data[ $contributor_id ] = array(
                    'name' => $user_data->display_name,
                    'src' => get_avatar_url( $contributor_id )
                );
            }

            $contributors[ $doc->ID ] = $data;
        }

        return rest_ensure_response( $contributors );
    }

    /**
     * Search docs.
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response
     */
    public function search_docs( $request ) {
        $args = [
            'post_type'      => 'docs',
            'posts_per_page' => $request['per_page'],
            'paged'          => $request['page'],
            's'              => $request['query'],
        ];

        if ( $request['in'] ) {
            $post__in      = [ $request['in'] => $request['in'] ];
            $children_docs = wedocs_get_posts_children( $request['in'], 'docs' );

            if ( $children_docs ) {
                $post__in = array_merge( $post__in, wp_list_pluck( $children_docs, 'ID' ) );

                $args['post__in'] = $post__in;
            }
        }

        // post__in overrides post__not_in in WP_Query, so hidden docs leave both.
        $args = wedocs_get_container()->get( \WeDevs\WeDocs\Services\DocVisibility::class )->restrict_query_args( $args );

        $query  = new WP_Query( $args );
        $docs   = $query->get_posts();
        $result = [];

        foreach ( $docs as $doc ) {
            $data     = $this->prepare_item_for_response( $doc, $request );
            $result[] = $this->prepare_response_for_collection( $data );
        }

        $page        = (int) $args['paged'];
        $total_posts = $query->found_posts;

        if ( $total_posts < 1 ) {
            // Out-of-bounds, run the query again without LIMIT for total count.
            unset( $args['paged'] );

            $count_query = new WP_Query();
            $count_query->query( $args );
            $total_posts = $count_query->found_posts;
        }

        $max_pages = ceil( $total_posts / (int) $query->query_vars['posts_per_page'] );

        if ( $page > $max_pages && $total_posts > 0 ) {
            return new WP_Error( 'rest_docs_invalid_page_number', __( 'The page number requested is larger than the number of pages available.', 'wedocs' ), [ 'status' => 400 ] );
        }

        $response = rest_ensure_response( $result );

        $response->header( 'X-WP-Total', (int) $total_posts );
        $response->header( 'X-WP-TotalPages', (int) $max_pages );

        return $response;
    }

    /**
     * Prepares a single doc output for response.
     *
     * @param WP_Post         $doc    post object
     * @param WP_REST_Request $request request object
     *
     * @return WP_REST_Response response object
     */
    public function prepare_item_for_response( $doc, $request ) {
        $data = [
            'id'           => $doc->ID,
            'date'         => mysql_to_rfc3339( $doc->post_date ),
            'date_gmt'     => mysql_to_rfc3339( $doc->post_date_gmt ),
            'modified'     => mysql_to_rfc3339( $doc->post_modified ),
            'modified_gmt' => mysql_to_rfc3339( $doc->post_modified_gmt ),
            'slug'         => $doc->post_name,
            'permalink'    => get_permalink( $doc ),
            'title'        => [
                'rendered' => get_the_title( $doc->ID ),
            ],
            'content' => [
                'rendered' => post_password_required( $doc ) ? '' : apply_filters( 'the_content', $doc->post_content ),
            ],
            'parent' => $doc->post_parent,
            'order'  => $doc->menu_order,
        ];

        // Raw fields are edit-only data, so the caller must be able to edit the doc.
        // Otherwise `context=edit` on public routes would leak password-protected content.
        if ( 'edit' === $request['context'] && current_user_can( 'edit_post', $doc->ID ) ) {
            $data['title']['raw']   = $doc->post_title;
            $data['content']['raw'] = $doc->post_content;
        }

        $response = rest_ensure_response( $data );

        $links = $this->prepare_links( $doc );
        $response->add_links( $links );

        return $response;
    }

    /**
     * Prepares links for the request.
     *
     * @param WP_Post $post post object
     *
     * @return array links for the given post
     */
    protected function prepare_links( $doc ) {
        $base = sprintf( '%s/%s', $this->namespace, $this->rest_base );

        $links = [
            'self' => [
                'href' => rest_url( trailingslashit( $base ) . $doc->ID ),
            ],
            'collection' => [
                'href' => rest_url( $base ),
            ],
        ];

        return $links;
    }

    /**
     * Check feedback create permission.
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|bool true on success
     */
    public function create_item_permissions_check( $request ) {
        if ( is_user_logged_in() ) {
            return true;
        }

        if ( empty( $request['name'] ) ) {
            return new WP_Error( 'rest_doc_invalid_name', __( 'No name given', 'wedocs' ) );
        }

        if ( empty( $request['email'] ) ) {
            return new WP_Error( 'rest_doc_invalid_email', __( 'No email given', 'wedocs' ) );
        }

        return true;
    }

    /**
     * Check helpful item permission.
     *
     * @since 2.1.5
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|bool true on success
     */
    public function helpful_update_permissions_check( $request ) {
        $doc_id       = absint( $request->get_param( 'id' ) );
        $doc_status   = get_post_status( $doc_id );
        $doc_statuses = array( 'publish', 'private' );

        // Check doc status is valid.
        if ( 'docs' !== get_post_type( $doc_id ) || ! in_array( $doc_status, $doc_statuses, true ) || ! wedocs_get_container()->get( \WeDevs\WeDocs\Services\DocVisibility::class )->is_visible( $doc_id ) ) {
            return new WP_Error( 'rest_doc_invalid_status', __( 'Doc status not valid for update helpful data', 'wedocs' ), [ 'status' => 403 ] );
        }

        $user_id = get_current_user_id();

        // Logged-out readers vote the way the article's own Yes/No buttons let
        // them: one vote per doc, remembered in the wedocs_response cookie.
        if ( ! $user_id ) {
            if ( 'private' === $doc_status ) {
                return new WP_Error( 'rest_not_logged_in', __( 'You are not currently logged in.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
            }

            $previous = isset( $_COOKIE['wedocs_response'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_COOKIE['wedocs_response'] ) ) ) : [];

            if ( in_array( (string) $doc_id, $previous, true ) ) {
                return new WP_Error( 'rest_doc_invalid_helpful_update', __( 'Sorry, we have already recorded your feedback!', 'wedocs' ), [ 'status' => 409 ] );
            }

            $previous[] = $doc_id;
            if ( ! headers_sent() ) {
                setcookie( 'wedocs_response', implode( ',', array_filter( $previous ) ), time() + WEEK_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN );
            }

            return true;
        }

        $updated_doc_ids = get_user_meta( $user_id, 'wedocs_response', true );
        $previous        = ! empty( $updated_doc_ids ) ? explode( ',', $updated_doc_ids ) : [];

        // Check doc status is valid.
        if ( in_array( $doc_id, $previous ) ) {
            return new WP_Error( 'rest_doc_invalid_helpful_update', __( 'Sorry, we have already recorded your feedback!', 'wedocs' ), [ 'status' => 409 ] );
        }

        array_push( $previous, $doc_id );
        $responsed_doc_ids = implode( ',', $previous );

        update_user_meta( $user_id, 'wedocs_response', $responsed_doc_ids );

        return true;
    }

    /**
     * Whether the current user may read a doc returned by a tree route.
     *
     * An unpublished doc needs read_post, and nothing under a hidden doc is
     * shown, so the route does not depend on the REST guard alone.
     *
     * @since 2.6.4
     *
     * @param \WP_Post $doc Doc.
     *
     * @return bool
     */
    private function can_read_doc( $doc ) {
        if ( 'publish' !== $doc->post_status && ! current_user_can( 'read_post', $doc->ID ) ) {
            return false;
        }

        return wedocs_get_container()->get( \WeDevs\WeDocs\Services\DocVisibility::class )->is_visible( $doc->ID );
    }

    /**
     * Check if a given request has access to get parents.
     *
     * @since 2.1.19
     *
     * @param WP_REST_Request $request Full details about the request.
     *
     * @return bool|WP_Error True if the request has read access, WP_Error object otherwise.
     */
    public function get_parents_permissions_check( $request ) {
        $doc = $this->get_doc( $request['id'] );

        if ( is_wp_error( $doc ) ) {
            return $doc;
        }

        // Check if the user can read this post based on its status
        $post_status = get_post_status( $doc );

        // Trashed posts should not be accessible via this API endpoint
        if ( 'trash' === $post_status ) {
            return new WP_Error(
                'rest_cannot_read',
                __( 'Sorry, you are not allowed to view this documentation.', 'wedocs' ),
                array( 'status' => 403 )
            );
        }

        // Published posts are readable by everyone
        if ( 'publish' === $post_status ) {
            return true;
        }

        // For non-published posts, check if user is logged in and has proper capabilities
        if ( ! is_user_logged_in() ) {
            return new WP_Error(
                'rest_cannot_read',
                __( 'Sorry, you are not allowed to view this documentation.', 'wedocs' ),
                array( 'status' => 401 )
            );
        }

        // Check if user can read private posts
        if ( 'private' === $post_status && ! current_user_can( 'read_private_docs' ) ) {
            return new WP_Error(
                'rest_cannot_read',
                __( 'Sorry, you are not allowed to view this documentation.', 'wedocs' ),
                array( 'status' => 403 )
            );
        }

        // For draft, pending, and future statuses, check if user can edit docs or is the author
        if ( in_array( $post_status, array( 'draft', 'pending', 'future' ) ) ) {
            if ( ! current_user_can( 'edit_docs' ) && (int) get_current_user_id() !== (int) $doc->post_author ) {
                return new WP_Error(
                    'rest_cannot_read',
                    __( 'Sorry, you are not allowed to view this documentation.', 'wedocs' ),
                    array( 'status' => 403 )
                );
            }
        }

        return true;
    }

    /**
     * Get the post, if the ID is valid.
     *
     * @param int $id supplied ID
     *
     * @return WP_Post|WP_Error post object if ID is valid, WP_Error otherwise
     */
    protected function get_doc( $id ) {
        $error = new WP_Error( 'rest_doc_invalid_id', __( 'Invalid doc ID.' ), [ 'status' => 404 ] );

        if ( (int) $id <= 0 ) {
            return $error;
        }

        $post = get_post( (int) $id );

        if ( empty( $post ) || empty( $post->ID ) || 'docs' !== $post->post_type ) {
            return $error;
        }

        return $post;
    }

    /**
     * Check permissions for the documentation delete.
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request Current request.
     *
     * @return bool|WP_Error
     */
    public function delete_item_permissions_check( $request ) {
        $doc = $this->get_doc( $request->get_param( 'id' ) );
        if ( is_wp_error( $doc ) ) {
            return $doc;
        }

        // weDocs gates doc deletion on edit caps (no delete_*_docs caps are granted), checked per doc here.
        if ( ! current_user_can( 'edit_post', $doc->ID ) ) {
            return new WP_Error( 'wedocs_permission_failure', __( 'You cannot delete the documentation resource.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
        }

        // DocTrash moves everything under the doc to Trash with it, so the user
        // must be able to edit each of those too (e.g. Pro's admin-only articles).
        foreach ( wedocs_get_doc_descendant_ids( $doc->ID ) as $child_id ) {
            if ( (int) $child_id !== (int) $doc->ID && ! current_user_can( 'edit_post', $child_id ) ) {
                return new WP_Error( 'wedocs_permission_failure', __( 'This documentation contains articles you cannot delete.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
            }
        }

        return true;
    }

    /**
     * Delete a single documentation.
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request Current request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function delete_item( $request ) {
        $doc_id = absint( $request->get_param( 'id' ) );
        $doc    = get_post( $doc_id );

        if ( ! $doc ) {
            return new WP_Error( 'rest_invalid_documentation', __( 'Invalid Documentation.', 'wedocs' ) );
        }

        // DocTrash moves the sections and articles below to Trash with it.
        $deleted_doc = wp_trash_post( $doc_id );

        // force=true deletes for good, as the REST contract says. Going through
        // Trash first lets DocTrash take the descendants along.
        if ( $deleted_doc && rest_sanitize_boolean( $request->get_param( 'force' ) ) ) {
            $deleted_doc = wp_delete_post( $doc_id, true );
        }

        return rest_ensure_response( $deleted_doc );
    }

    /**
     * Remove all children docs if exists.
     *
     * @since 2.0.0
     *
     * @param int $parent_id
     *
     * @return WP_REST_Response|WP_Error
     */
    public function remove_child_docs( $parent_id ) {
        // Only child docs; attachments and other post types parented to a doc are left alone.
        $childrens = get_children(
            array(
                'post_parent' => $parent_id,
                'post_type'   => 'docs',
                'post_status' => 'any',
            )
        );

        if ( $childrens ) {
            foreach ( $childrens as $child_post ) {
                // Recursively delete documentations.
                $this->remove_child_docs( $child_post->ID );
                wp_trash_post( $child_post->ID );
            }
        }
    }

    /**
     * Check permissions for getting
     *  promotion notice.
     *
     * @since 2.1.11
     *
     * @param WP_REST_Request $request Current request.
     *
     * @return bool|WP_Error
     */
    public function get_promotional_notice_check( $request ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'wedocs_permission_failure', __( 'You cannot see promotion notices.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
        }

        return true;
    }

    /**
     * Get the data needed for promotional notice.
     *
     * @since 2.1.11
     *
     * @return bool|WP_Error|WP_REST_Response response object on success, or WP_Error object on failure.
     */
    public function get_promotional_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return false;
        }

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
            return false;
        }

		$promos = get_transient( WEDOCS_PROMO_KEY );

		if ( false === $promos ) {
            $promo_notice_url   = WEDOCS_PROMO_URL;
            $response           = wp_remote_get( $promo_notice_url, array( 'timeout'  => 15 ) );
            $promos             = wp_remote_retrieve_body( $response );
            $promos             = json_decode( $promos, true );

            if ( is_wp_error( $response ) || $response['response']['code'] !== 200 ) {
                $promos = '[]';
            }

            set_transient( WEDOCS_PROMO_KEY, $promos, DAY_IN_SECONDS );
        }

        $promos = ! is_array( $promos ) ? json_decode( $promos, true ) : $promos;

        if ( empty( $promos ) || ! is_array( $promos ) ) {
            return false;
        }

        if ( ! isset( $promos['key'] ) || 'hide' === get_option( $promos['key'], 'no' ) ) {
            return false;
        }

        $promos['logo_url'] = WEDOCS_LOGO_URL;

		$current_time = wedocs_convert_utc_to_est();

		if (
			isset( $promos['start_date'] )
			&& isset( $promos['end_date'] )
            && strtotime( $promos['start_date'] ) < strtotime( $current_time )
            && strtotime( $current_time ) < strtotime( $promos['end_date'] )
            ) {
            return rest_ensure_response( $promos );
        }

        return false;
    }

    /**
     * Handle promotional notice hidden action
     *
     * @since 2.1.11
     *
     * @param WP_REST_Request $request Current request.
     *
     */
    public function handle_hide_promotion_notice( $request ) {
        if ( ! empty( $request->get_param('option_name') ) ) {
			$offer_key = sanitize_text_field( wp_unslash( $request->get_param('option_name') ) );

			update_option( $offer_key, 'hide' );

            wp_send_json_success( 'Successfully dismissed.' );
		}

        wp_send_json_error( 'Failed to dismiss.' );
    }

    /**
     * Check permissions for AI content generation.
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request Current request.
     *
     * @return bool|WP_Error
     */
    public function ai_generate_permissions_check( $request ) {
        if ( ! current_user_can( 'edit_docs' ) ) {
            return new WP_Error(
                'wedocs_permission_failure',
                __( 'You do not have permission to generate AI content.', 'wedocs' ),
                [ 'status' => 403 ]
            );
        }

        return true;
    }

    /**
     * Check permissions for AI image upload.
     *
     * @since 2.2.0
     *
     * @param WP_REST_Request $request Current request.
     *
     * @return bool|WP_Error
     */
    public function ai_upload_permissions_check( $request ) {
        // Image analysis is a PRO feature only.
        if ( ! wedocs_is_pro_active() ) {
            return new WP_Error(
                'wedocs_pro_feature',
                __( 'AI image analysis is a pro feature. Please upgrade to weDocs Pro to use this feature.', 'wedocs' ),
                [ 'status' => 403 ]
            );
        }

        if ( ! current_user_can( 'edit_docs' ) ) {
            return new WP_Error(
                'wedocs_permission_failure',
                __( 'You do not have permission to upload images.', 'wedocs' ),
                [ 'status' => 403 ]
            );
        }

        if ( ! current_user_can( 'upload_files' ) ) {
            return new WP_Error(
                'wedocs_upload_permission_failure',
                __( 'You do not have permission to upload files.', 'wedocs' ),
                [ 'status' => 403 ]
            );
        }

        return true;
    }

    /**
     * Upload an image to WordPress media library for AI analysis.
     *
     * @since 2.2.0
     *
     * @param WP_REST_Request $request Current request.
     *
     * @return WP_Error|WP_REST_Response
     */
    public function upload_temp_image( $request ) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $files = $request->get_file_params();

        if ( empty( $files['image'] ) ) {
            return new WP_Error(
                'wedocs_no_image',
                __( 'No image file provided.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        $file = $files['image'];

        // Validate file type - Check actual file contents, not just extension.
        $allowed_types = [ 'image/png', 'image/jpeg', 'image/webp' ];

        // MIME type normalization map - handles variations across different systems.
        $mime_normalization = [
            'image/jpg'     => 'image/jpeg',
            'image/pjpeg'   => 'image/jpeg', // Progressive JPEG
            'image/x-png'   => 'image/png',
            'image/x-webp'  => 'image/webp',
        ];

        /**
         * Normalize MIME type to standard format.
         *
         * @param string $mime The MIME type to normalize.
         * @return string Normalized MIME type.
         */
        $normalize_mime = function( $mime ) use ( $mime_normalization ) {
            $mime = strtolower( trim( $mime ) );
            return isset( $mime_normalization[ $mime ] ) ? $mime_normalization[ $mime ] : $mime;
        };

        // First check: WordPress file type validation (checks both name and content).
        $file_type_check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
        $mime_type       = $normalize_mime( $file_type_check['type'] );

        // Second check: Use finfo to verify actual file content.
        $real_mime = null;
        if ( class_exists( 'finfo' ) ) {
            $finfo    = new \finfo( FILEINFO_MIME_TYPE );
            $detected = $finfo->file( $file['tmp_name'] );

            if ( $detected ) {
                $real_mime = $normalize_mime( $detected );
            }
        }

        // SECURITY: Cross-validate MIME types - both must be in allowed list.
        // This prevents attacks while allowing legitimate MIME variations.
        if ( $real_mime ) {
            $mime_in_allowed = in_array( $mime_type, $allowed_types, true );
            $real_in_allowed = in_array( $real_mime, $allowed_types, true );

            // If either is not allowed, it's potentially malicious.
            if ( ! $mime_in_allowed || ! $real_in_allowed ) {
                return new WP_Error(
                    'wedocs_file_type_mismatch',
                    __( 'File type validation failed. The file may be corrupted or malicious.', 'wedocs' ),
                    [ 'status' => 400 ]
                );
            }

            // Use the more specific type from finfo.
            $mime_type = $real_mime;
        }

        // Verify file type detection succeeded.
        if ( empty( $mime_type ) ) {
            return new WP_Error(
                'wedocs_invalid_file_type',
                __( 'Could not determine file type.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Verify MIME type is in allowed list.
        if ( ! in_array( $mime_type, $allowed_types, true ) ) {
            return new WP_Error(
                'wedocs_invalid_file_type',
                __( 'Only PNG, JPG, and WEBP images are allowed.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Third check: Verify it's actually a valid image by attempting to read it.
        $image_info = @getimagesize( $file['tmp_name'] );
        if ( ! $image_info ) {
            return new WP_Error(
                'wedocs_invalid_image',
                __( 'File is not a valid image.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Verify image dimensions are reasonable (prevent decompression bombs).
        if ( $image_info[0] > 10000 || $image_info[1] > 10000 ) {
            return new WP_Error(
                'wedocs_image_too_large',
                __( 'Image dimensions are too large. Maximum 10000x10000 pixels.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Get max file size from settings (default 1MB).
        $ai_settings = wedocs_get_option( 'ai', 'wedocs_settings', [] );
        $max_size_kb = isset( $ai_settings['image_analysis']['max_size'] )
            ? absint( $ai_settings['image_analysis']['max_size'] )
            : 1024; // Default 1MB in KB

        // Ensure max_size_kb is within safe bounds to prevent integer overflow.
        $max_size_kb = max( 100, min( 5120, $max_size_kb ) );
        $max_size = $max_size_kb * 1024; // Convert KB to bytes

        if ( $file['size'] > $max_size ) {
            return new WP_Error(
                'wedocs_file_too_large',
                sprintf(
                    /* translators: %s: Maximum file size in MB or KB */
                    __( 'Image must be under %s.', 'wedocs' ),
                    $max_size_kb >= 1024
                        ? number_format( $max_size_kb / 1024, 1 ) . 'MB'
                        : $max_size_kb . 'KB'
                ),
                [ 'status' => 400 ]
            );
        }

        // Add unique prefix to uploaded filename to prevent conflicts.
        $unique_id = uniqid( 'wedocs-ai-', true );
        $upload_filter = function( $file ) use ( $unique_id ) {
            $file['name'] = $unique_id . '-' . sanitize_file_name( basename( $file['name'] ) );
            return $file;
        };

        add_filter( 'wp_handle_upload_prefilter', $upload_filter, 10, 1 );

        // Upload to WordPress media library.
        $attachment_id = media_handle_upload( 'image', 0, [], [
            'test_form'   => false,
            'test_size'   => true,
            'test_upload' => true,
        ] );

        // Always remove the filter, even on error.
        remove_filter( 'wp_handle_upload_prefilter', $upload_filter, 10 );

        if ( is_wp_error( $attachment_id ) ) {
            return new WP_Error(
                'wedocs_upload_failed',
                $attachment_id->get_error_message(),
                [ 'status' => 400 ]
            );
        }

        // Get attachment metadata.
        $attachment_url  = wp_get_attachment_url( $attachment_id );
        $attachment_meta = wp_get_attachment_metadata( $attachment_id );
        $width           = \is_array( $attachment_meta ) ? ( $attachment_meta['width']  ?? 0 ) : 0;
        $height          = \is_array( $attachment_meta ) ? ( $attachment_meta['height'] ?? 0 ) : 0;

        // Check for low resolution warning.
        $low_resolution = ( $width < 600 || $height < 600 );

        return rest_ensure_response( [
            'id'             => $attachment_id,
            'attachment_id'  => $attachment_id,
            'url'            => $attachment_url,
            'width'          => $width,
            'height'         => $height,
            'low_resolution' => $low_resolution,
        ] );
    }



    /**
     * Get image as base64 encoded string from attachment ID.
     *
     * @since 2.2.0
     *
     * @param int $attachment_id The attachment ID.
     *
     * @return string Base64 encoded image data.
     */
    private function get_image_base64( $attachment_id ) {
        $attachment_id = absint( $attachment_id );

        // Validate attachment exists and is an image.
        if ( ! wp_attachment_is_image( $attachment_id ) ) {
            return '';
        }

        // Get the file path from attachment.
        $filepath = get_attached_file( $attachment_id );

        if ( ! $filepath || ! file_exists( $filepath ) ) {
            return '';
        }

        // Validate the file is within WordPress uploads directory.
        $upload_dir      = wp_upload_dir();
        $real_path       = realpath( $filepath );
        $real_upload_dir = realpath( $upload_dir['basedir'] );

        // Validate all paths resolved successfully and upload dir is not empty.
        if ( ! $real_path || ! $real_upload_dir || empty( $real_upload_dir ) ) {
            return '';
        }

        // Ensure file is within uploads directory (prevent path traversal).
        // Add DIRECTORY_SEPARATOR to prevent partial path matches.
        if ( strpos( $real_path, $real_upload_dir . DIRECTORY_SEPARATOR ) !== 0 &&
             $real_path !== $real_upload_dir ) {
            return '';
        }

        // Re-validate file is actually an image before reading.
        if ( ! @getimagesize( $filepath ) ) {
            return '';
        }

        return base64_encode( file_get_contents( $filepath ) );
    }

    /**
     * Get image media type from attachment ID.
     *
     * @since 2.2.0
     *
     * @param int $attachment_id The attachment ID.
     *
     * @return string The media type.
     */
    private function get_image_media_type( $attachment_id ) {
        $attachment_id = absint( $attachment_id );

        // Re-validate file content instead of trusting database.
        $filepath = get_attached_file( $attachment_id );

        if ( ! $filepath || ! file_exists( $filepath ) ) {
            return 'image/jpeg';
        }

        // Use finfo to check actual file content.
        $real_mime = 'image/jpeg'; // Default fallback

        if ( class_exists( 'finfo' ) ) {
            $finfo         = new \finfo( FILEINFO_MIME_TYPE );
            $detected_mime = $finfo->file( $filepath );

            if ( $detected_mime ) {
                $real_mime = $detected_mime;
            }
        }

        // Strict whitelist - only allow exact matches and normalize.
        $allowed_types = [
            'image/png'  => 'image/png',
            'image/jpeg' => 'image/jpeg',
            'image/webp' => 'image/webp',
            'image/jpg'  => 'image/jpeg', // Normalize jpg to jpeg
        ];

        if ( isset( $allowed_types[ $real_mime ] ) ) {
            return $allowed_types[ $real_mime ];
        }

        // Log unexpected MIME type for security monitoring.
        if ( $real_mime !== 'image/jpeg' ) {
            error_log( sprintf(
                'WeDocs Unexpected MIME type "%s" for attachment %d at %s',
                $real_mime,
                $attachment_id,
                $filepath
            ) );
        }

        return 'image/jpeg';
    }


    /**
     * Generate AI content.
     *
     * @since 2.0.0
     * @since 2.2.0 Added support for image analysis.
     *
     * @param WP_REST_Request $request Current request.
     *
     * @return WP_Error|WP_REST_Response
     */
    public function generate_ai_content( $request ) {
        $prompt        = $request->get_param( 'prompt' );
        $provider      = $request->get_param( 'provider' );
        $model         = $request->get_param( 'model' );
        $max_tokens    = $request->get_param( 'maxTokens' );
        $temperature   = $request->get_param( 'temperature' );
        $system_prompt = $request->get_param( 'systemPrompt' );
        $images        = $request->get_param( 'images' ) ?: [];

        // Validate numeric parameters.
        if ( $max_tokens && ( $max_tokens < 1 || $max_tokens > 8000 ) ) {
            return new WP_Error(
                'wedocs_ai_invalid_max_tokens',
                __( 'Max tokens must be between 1 and 8000.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        if ( $temperature !== null && ( $temperature < 0.0 || $temperature > 2.0 ) ) {
            return new WP_Error(
                'wedocs_ai_invalid_temperature',
                __( 'Temperature must be between 0.0 and 2.0.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Validate images array.
        if ( ! empty( $images ) && count( $images ) > 5 ) {
            return new WP_Error(
                'wedocs_ai_too_many_images',
                __( 'Maximum 5 images allowed.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Image analysis is a PRO feature only.
        if ( ! empty( $images ) && ! wedocs_is_pro_active() ) {
            return new WP_Error(
                'wedocs_pro_feature',
                __( 'AI image analysis is a pro feature. Please upgrade to weDocs Pro to use this feature.', 'wedocs' ),
                [ 'status' => 403 ]
            );
        }

        // Verify user has permission to access the attachments.
        if ( ! empty( $images ) ) {
            $current_user_id = get_current_user_id();

            foreach ( $images as $attachment_id ) {
                $attachment = get_post( $attachment_id );

                if ( ! $attachment ) {
                    return new WP_Error(
                        'wedocs_attachment_not_found',
                        sprintf(
                            /* translators: %d: attachment ID */
                            __( 'Attachment ID %d not found.', 'wedocs' ),
                            $attachment_id
                        ),
                        [ 'status' => 404 ]
                    );
                }

                // Check if user owns the attachment OR has manage_options capability.
                if ( (int) $attachment->post_author !== $current_user_id && ! current_user_can( 'manage_options' ) ) {
                    return new WP_Error(
                        'wedocs_attachment_permission_denied',
                        sprintf(
                            /* translators: %d: attachment ID */
                            __( 'You do not have permission to analyze attachment ID %d.', 'wedocs' ),
                            $attachment_id
                        ),
                        [ 'status' => 403 ]
                    );
                }
            }
        }

        // Get AI settings.
        $ai_settings = wedocs_get_option( 'ai', 'wedocs_settings', '' );

        if ( empty( $ai_settings ) || empty( $ai_settings['providers'] ) ) {
            return new WP_Error(
                'wedocs_ai_not_configured',
                __( 'AI settings are not configured.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Use provided provider or default.
        $selected_provider = $provider ?: ( $ai_settings['default_provider'] ?? 'openai' );

        // Get provider config.
        $provider_config = $ai_settings['providers'][ $selected_provider ] ?? null;

        if ( ! $provider_config || empty( $provider_config['api_key'] ) ) {
            return new WP_Error(
                'wedocs_ai_provider_not_configured',
                __( 'AI provider is not configured or API key is missing.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Get provider endpoint and config.
        $provider_configs         = wedocs_get_ai_provider_configs();
        $provider_endpoint_config = $provider_configs[ $selected_provider ] ?? null;

        if ( ! $provider_endpoint_config ) {
            return new WP_Error(
                'wedocs_ai_invalid_provider',
                __( 'Invalid AI provider specified.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        $selected_model = $model ?: ( $provider_config['selected_model'] ?? null );

        // Google retired the Gemini 2.0 models that older versions offered and
        // preselected. Use the current default instead of failing every request.
        if ( 'google' === $selected_provider && $selected_model && preg_match( '/^gemini-2\.0-/', $selected_model ) ) {
            $selected_model = 'gemini-2.5-flash';
        }

        if ( ! $selected_model ) {
            return new WP_Error(
                'wedocs_ai_model_not_specified',
                __( 'AI model is not specified.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Check if model supports vision when images provided.
        if ( ! empty( $images ) ) {
            $supports_vision = wedocs_model_supports_vision( $selected_provider, $selected_model );

            if ( ! $supports_vision ) {
                return new WP_Error(
                    'wedocs_ai_vision_not_supported',
                    __( 'Selected model does not support image analysis. Please select a vision-capable model.', 'wedocs' ),
                    [ 'status' => 400 ]
                );
            }
        }

        // Make API call.
        try {
            $response = $this->make_ai_api_call(
                $selected_provider,
                $provider_endpoint_config,
                $selected_model,
                $provider_config['api_key'],
                $prompt,
                $system_prompt ?: __( 'You are an expert documentation assistant. Generate detailed, comprehensive, and well-structured documentation using HTML tags (h2, h3, h4, p, ul, ol, strong, code, span class=\'highlight\'). Adapt your tone and style to match the content type — technical, informational, policy, or general. Write thorough content with multiple paragraphs per section, aiming for depth and completeness. If screenshots are provided, use them to understand the context and write accurately — but never include image tags in your output. Only return the inner HTML content body, no document structure tags. Follow the user\'s instructions as the primary directive for what to generate.', 'wedocs' ),
                $max_tokens ?: 2000,
                $temperature ?: 0.7,
                $images
            );

            // Sanitize AI-generated HTML to prevent XSS attacks.
            if ( isset( $response['content'] ) && ! empty( $response['content'] ) ) {
                // Define allowed HTML tags and attributes for documentation content.
                $allowed_html = [
                    'p'      => [],
                    'h1'     => [],
                    'h2'     => [],
                    'h3'     => [],
                    'h4'     => [],
                    'h5'     => [],
                    'h6'     => [],
                    'span'   => [
                        'class' => true,
                    ],
                    'strong' => [],
                    'em'     => [],
                    'b'      => [],
                    'i'      => [],
                    'u'      => [],
                    'ul'     => [],
                    'ol'     => [],
                    'li'     => [],
                    'br'     => [],
                    'code'   => [],
                    'pre'    => [],
                    'a'      => [
                        'href'   => true,
                        'title'  => true,
                        'target' => true,
                        'rel'    => true,
                    ],
                    'img'    => [
                        'src'    => true,
                        'alt'    => true,
                        'title'  => true,
                        'width'  => true,
                        'height' => true,
                    ],
                    'table'  => [],
                    'thead'  => [],
                    'tbody'  => [],
                    'tr'     => [],
                    'th'     => [],
                    'td'     => [],
                    'blockquote' => [],
                ];

                // Apply wp_kses to strip dangerous HTML/JS.
                $response['content'] = wp_kses( $response['content'], $allowed_html );
            }

            return rest_ensure_response( $response );
        } catch ( \Exception $e ) {
            // Check if it's a timeout or fatal error.
            $error_message = $e->getMessage();

            if ( strpos( $error_message, 'Maximum execution time' ) !== false || strpos( $error_message, 'Fatal error' ) !== false ) {
                $error_message = __( 'The request took too long to complete. Please try again with a shorter prompt.', 'wedocs' );
            }

            return new WP_Error(
                'wedocs_ai_generation_failed',
                $error_message,
                [ 'status' => 500 ]
            );
        }
    }

    /**
     * Make AI API call based on provider.
     *
     * @since 2.0.0
     * @since 2.2.0 Added images parameter for vision support.
     *
     * @param string $provider        Provider name.
     * @param array  $provider_config Provider configuration.
     * @param string $model           Model to use.
     * @param string $api_key         API key.
     * @param string $prompt          User prompt.
     * @param string $system_prompt   System prompt.
     * @param int    $max_tokens      Max tokens.
     * @param float  $temperature     Temperature.
     * @param array  $images          Optional array of images for vision analysis.
     *
     * @return array Response with content and usage.
     * @throws \Exception When API call fails.
     */
    private function make_ai_api_call( $provider, $provider_config, $model, $api_key, $prompt, $system_prompt, $max_tokens, $temperature, $images = [] ) {
        $endpoint = $provider_config['endpoint'];

        // Increase timeout for vision requests.
        $timeout = ! empty( $images ) ? 120 : 60;

        switch ( $provider ) {
            case 'openai':
                return $this->call_openai_api( $endpoint, $api_key, $model, $prompt, $system_prompt, $max_tokens, $temperature, $images, $timeout );
            case 'anthropic':
                return $this->call_anthropic_api( $endpoint, $api_key, $model, $prompt, $system_prompt, $max_tokens, $temperature, $images, $timeout );
            case 'google':
                return $this->call_google_api( $endpoint, $api_key, $model, $prompt, $system_prompt, $max_tokens, $temperature, $images, $timeout );
            default:
                throw new \Exception( __( 'Unsupported AI provider', 'wedocs' ) );
        }
    }

    /**
     * Call OpenAI API.
     *
     * @since 2.0.0
     * @since 2.2.0 Added vision support with images parameter.
     *
     * @param string $endpoint      API endpoint.
     * @param string $api_key       API key.
     * @param string $model         Model to use.
     * @param string $prompt        User prompt.
     * @param string $system_prompt System prompt.
     * @param int    $max_tokens    Max tokens.
     * @param float  $temperature   Temperature.
     * @param array  $images        Optional array of images for vision.
     * @param int    $timeout       Request timeout in seconds.
     *
     * @return array Response with content and usage.
     * @throws \Exception When API call fails.
     */
    private function call_openai_api( $endpoint, $api_key, $model, $prompt, $system_prompt, $max_tokens, $temperature, $images = [], $timeout = 60 ) {
        // Validate API key.
        if ( empty( $api_key ) || ! is_string( $api_key ) ) {
            throw new \Exception( __( 'OpenAI API key is missing or invalid', 'wedocs' ) );
        }

        $headers = [
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json',
        ];

        $messages = [
            [
                'role'    => 'system',
                'content' => $system_prompt,
            ],
        ];

        // Build user message with or without images.
        if ( ! empty( $images ) ) {
            $content = [];

            // Add text prompt first.
            $content[] = [
                'type' => 'text',
                'text' => $prompt,
            ];

            // Add images.
            foreach ( $images as $attachment_id ) {
                $attachment_id = absint( $attachment_id );

                if ( ! $attachment_id ) {
                    continue;
                }

                $image_data = $this->get_image_base64( $attachment_id );

                if ( empty( $image_data ) ) {
                    continue;
                }

                $media_type = $this->get_image_media_type( $attachment_id );

                $content[] = [
                    'type'      => 'image_url',
                    'image_url' => [
                        'url'    => 'data:' . $media_type . ';base64,' . $image_data,
                        'detail' => 'high',
                    ],
                ];
            }

            $messages[] = [
                'role'    => 'user',
                'content' => $content,
            ];
        } else {
            $messages[] = [
                'role'    => 'user',
                'content' => $prompt,
            ];
        }

        $data = [
            'model'       => $model,
            'messages'    => $messages,
            'max_tokens'  => $max_tokens,
            'temperature' => $temperature,
        ];

        $response = wp_remote_post( $endpoint, [
            'headers' => $headers,
            'body'    => wp_json_encode( $data ),
            'timeout' => $timeout,
        ] );

        if ( is_wp_error( $response ) ) {
            $error_message = $response->get_error_message();

            // Handle timeout errors.
            if ( strpos( $error_message, 'timeout' ) !== false || strpos( $error_message, 'timed out' ) !== false ) {
                throw new \Exception( __( 'The request took too long. Please try again with a shorter prompt or check your connection.', 'wedocs' ) );
            }

            throw new \Exception( sprintf( __( 'OpenAI API error: %s', 'wedocs' ), $error_message ) );
        }

        $response_code = wp_remote_retrieve_response_code( $response );
        $body          = wp_remote_retrieve_body( $response );
        $decoded       = json_decode( $body, true );

        // Check for HTTP errors.
        if ( $response_code >= 400 ) {
            $this->handle_api_error( $response_code, $decoded, 'OpenAI' );
        }

        if ( isset( $decoded['choices'][0]['message']['content'] ) ) {
            return [
                'content'   => $decoded['choices'][0]['message']['content'],
                'usage'     => $decoded['usage'] ?? null,
                'truncated' => 'length' === ( $decoded['choices'][0]['finish_reason'] ?? '' ),
            ];
        }

        $error_message = $decoded['error']['message'] ?? __( 'Invalid OpenAI API response', 'wedocs' );
        throw new \Exception( $error_message );
    }

    /**
     * Call Anthropic API.
     *
     * @since 2.0.0
     * @since 2.2.0 Added vision support with images parameter.
     *
     * @param string $endpoint      API endpoint.
     * @param string $api_key       API key.
     * @param string $model         Model to use.
     * @param string $prompt        User prompt.
     * @param string $system_prompt System prompt.
     * @param int    $max_tokens    Max tokens.
     * @param float  $temperature   Temperature.
     * @param array  $images        Optional array of images for vision.
     * @param int    $timeout       Request timeout in seconds.
     *
     * @return array Response with content and usage.
     * @throws \Exception When API call fails.
     */
    private function call_anthropic_api( $endpoint, $api_key, $model, $prompt, $system_prompt, $max_tokens, $temperature, $images = [], $timeout = 60 ) {
        // Validate API key.
        if ( empty( $api_key ) || ! is_string( $api_key ) ) {
            throw new \Exception( __( 'Anthropic API key is missing or invalid', 'wedocs' ) );
        }

        $headers = [
            'x-api-key'         => $api_key,
            'Content-Type'      => 'application/json',
            'anthropic-version' => '2023-06-01',
        ];

        // Build message content with or without images.
        if ( ! empty( $images ) ) {
            $content = [];

            // Add images first for Anthropic.
            foreach ( $images as $attachment_id ) {
                $attachment_id = absint( $attachment_id );

                if ( ! $attachment_id ) {
                    continue;
                }

                $image_data = $this->get_image_base64( $attachment_id );

                if ( empty( $image_data ) ) {
                    continue;
                }

                $media_type = $this->get_image_media_type( $attachment_id );

                $content[] = [
                    'type'   => 'image',
                    'source' => [
                        'type'       => 'base64',
                        'media_type' => $media_type,
                        'data'       => $image_data,
                    ],
                ];
            }

            // Add text prompt.
            $content[] = [
                'type' => 'text',
                'text' => $system_prompt . "\n\n" . $prompt,
            ];

            $message_content = $content;
        } else {
            $message_content = $system_prompt . "\n\n" . $prompt;
        }

        $data = [
            'model'       => $model,
            'max_tokens'  => $max_tokens,
            'temperature' => (float) $temperature,
            'messages'    => [
                [
                    'role'    => 'user',
                    'content' => $message_content,
                ],
            ],
        ];

        $response = wp_remote_post( $endpoint, [
            'headers' => $headers,
            'body'    => wp_json_encode( $data ),
            'timeout' => $timeout,
        ] );

        if ( is_wp_error( $response ) ) {
            $error_message = $response->get_error_message();

            // Handle timeout errors.
            if ( strpos( $error_message, 'timeout' ) !== false || strpos( $error_message, 'timed out' ) !== false ) {
                throw new \Exception( __( 'The request took too long. Please try again with a shorter prompt or check your connection.', 'wedocs' ) );
            }

            throw new \Exception( sprintf( __( 'Anthropic API error: %s', 'wedocs' ), $error_message ) );
        }

        $response_code = wp_remote_retrieve_response_code( $response );
        $body          = wp_remote_retrieve_body( $response );
        $decoded       = json_decode( $body, true );

        // Check for HTTP errors.
        if ( $response_code >= 400 ) {
            $this->handle_api_error( $response_code, $decoded, 'Anthropic' );
        }

        if ( isset( $decoded['content'][0]['text'] ) ) {
            return [
                'content'   => $decoded['content'][0]['text'],
                'usage'     => $decoded['usage'] ?? null,
                'truncated' => 'max_tokens' === ( $decoded['stop_reason'] ?? '' ),
            ];
        }

        $error_message = $decoded['error']['message'] ?? __( 'Invalid Anthropic API response', 'wedocs' );
        throw new \Exception( $error_message );
    }

    /**
     * Call Google API.
     *
     * @since 2.0.0
     * @since 2.2.0 Added vision support with images parameter.
     *
     * @param string $endpoint      API endpoint.
     * @param string $api_key       API key.
     * @param string $model         Model to use.
     * @param string $prompt        User prompt.
     * @param string $system_prompt System prompt.
     * @param int    $max_tokens    Max tokens.
     * @param float  $temperature   Temperature.
     * @param array  $images        Optional array of images for vision.
     * @param int    $timeout       Request timeout in seconds.
     *
     * @return array Response with content and usage.
     * @throws \Exception When API call fails.
     */
    private function call_google_api( $endpoint, $api_key, $model, $prompt, $system_prompt, $max_tokens, $temperature, $images = [], $timeout = 60 ) {
        // Validate API key.
        if ( empty( $api_key ) || ! is_string( $api_key ) ) {
            throw new \Exception( __( 'Google API key is missing or invalid', 'wedocs' ) );
        }

        $endpoint = str_replace( '{model}', $model, $endpoint );
        $endpoint = add_query_arg( 'key', $api_key, $endpoint );

        // Build parts array with or without images.
        $parts = [];

        // Add images first.
        if ( ! empty( $images ) ) {
            foreach ( $images as $attachment_id ) {
                $attachment_id = absint( $attachment_id );

                if ( ! $attachment_id ) {
                    continue;
                }

                $image_data = $this->get_image_base64( $attachment_id );

                if ( empty( $image_data ) ) {
                    continue;
                }

                $media_type = $this->get_image_media_type( $attachment_id );

                $parts[] = [
                    'inline_data' => [
                        'mime_type' => $media_type,
                        'data'      => $image_data,
                    ],
                ];
            }
        }

        // Add text prompt.
        $parts[] = [
            'text' => $system_prompt . "\n\n" . $prompt,
        ];

        $data = [
            'contents'         => [
                [
                    'parts' => $parts,
                ],
            ],
            'generationConfig' => [
                'maxOutputTokens' => $max_tokens,
                'temperature'     => $temperature,
            ],
        ];

        // Gemini 2.5 and later "think" before answering, and those thinking
        // tokens count against maxOutputTokens. With the plain cap most of the
        // budget went on thinking and the article stopped mid-sentence, so
        // give thinking its own allowance on top of the requested length.
        if ( ! preg_match( '/^gemini-(1\.|2\.0)/', $model ) ) {
            $is_gemini_25 = 0 === strpos( $model, 'gemini-2.5' );

            // 2.5 models take an explicit thinking budget. Newer models and the
            // "-latest" aliases pick their own, so leave them more headroom.
            $thinking_budget = (int) apply_filters( 'wedocs_ai_google_thinking_budget', $is_gemini_25 ? 1024 : 4096, $model );
            $thinking_budget = max( 0, $thinking_budget );

            $data['generationConfig']['maxOutputTokens'] = $max_tokens + $thinking_budget;
            if ( $is_gemini_25 ) {
                // 2.5 Pro cannot turn thinking off; keep at least its minimum.
                $data['generationConfig']['thinkingConfig'] = [
                    'thinkingBudget' => max( false !== strpos( $model, 'pro' ) ? 128 : 0, $thinking_budget ),
                ];
            }
        }

        $response = wp_remote_post( $endpoint, [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body'    => wp_json_encode( $data ),
            'timeout' => $timeout,
        ] );

        if ( is_wp_error( $response ) ) {
            $error_message = $response->get_error_message();

            // Handle timeout errors.
            if ( strpos( $error_message, 'timeout' ) !== false || strpos( $error_message, 'timed out' ) !== false ) {
                throw new \Exception( __( 'The request took too long. Please try again with a shorter prompt or check your connection.', 'wedocs' ) );
            }

            throw new \Exception( sprintf( __( 'Google API error: %s', 'wedocs' ), $error_message ) );
        }

        $response_code = wp_remote_retrieve_response_code( $response );
        $body          = wp_remote_retrieve_body( $response );
        $decoded       = json_decode( $body, true );

        // Check for HTTP errors.
        if ( $response_code >= 400 ) {
            $error_message = $decoded['error']['message'] ?? $decoded['error']['status'] ?? __( 'Google API request failed', 'wedocs' );
            $this->handle_api_error( $response_code, [ 'error' => [ 'message' => $error_message ] ], 'Google' );
        }

        if ( isset( $decoded['candidates'][0]['content']['parts'][0]['text'] ) ) {
            $text = '';
            foreach ( $decoded['candidates'][0]['content']['parts'] as $part ) {
                if ( isset( $part['text'] ) && empty( $part['thought'] ) ) {
                    $text .= $part['text'];
                }
            }

            return [
                'content'   => $text,
                'usage'     => $decoded['usageMetadata'] ?? null,
                'truncated' => 'MAX_TOKENS' === ( $decoded['candidates'][0]['finishReason'] ?? '' ),
            ];
        }

        $error_message = $decoded['error']['message'] ?? __( 'Invalid Google API response', 'wedocs' );
        throw new \Exception( $error_message );
    }

    /**
     * Handle API error responses
     *
     * @since 2.0.0
     *
     * @param int $response_code HTTP response code
     * @param array $decoded Decoded response body
     * @param string $provider_name Provider name for error messages
     *
     * @throws \Exception
     */
    private function handle_api_error( $response_code, $decoded, $provider_name ) {
        $error_message = $decoded['error']['message'] ?? $decoded['error']['type'] ?? $decoded['error']['status'] ?? sprintf( __( '%s API request failed', 'wedocs' ), $provider_name );

        // User-friendly error messages
        if ( $response_code === 401 ) {
            if ( strpos( strtolower( $error_message ), 'invalid' ) !== false || strpos( strtolower( $error_message ), 'api' ) !== false ) {
                throw new \Exception( sprintf( __( 'Invalid %s API key. Please check your API key in the AI settings.', 'wedocs' ), $provider_name ) );
            }
            throw new \Exception( sprintf( __( 'Authentication failed. Please verify your %s API key is correct.', 'wedocs' ), $provider_name ) );
        } elseif ( $response_code === 403 ) {
            if ( strpos( strtolower( $error_message ), 'invalid' ) !== false || strpos( strtolower( $error_message ), 'api' ) !== false ) {
                throw new \Exception( sprintf( __( 'Invalid %s API key. Please check your API key in the AI settings.', 'wedocs' ), $provider_name ) );
            }
            throw new \Exception( sprintf( __( 'Authentication failed. Please verify your %s API key is correct.', 'wedocs' ), $provider_name ) );
        } elseif ( $response_code === 429 ) {
            throw new \Exception( __( 'Rate limit exceeded. Please wait a moment and try again.', 'wedocs' ) );
        } elseif ( $response_code === 500 || $response_code === 503 ) {
            throw new \Exception( sprintf( __( '%s service is temporarily unavailable. Please try again later.', 'wedocs' ), $provider_name ) );
        }

        // Generic error
        throw new \Exception( sprintf( __( '%s API error: %s', 'wedocs' ), $provider_name, $error_message ) );
    }

    // -------------------------------------------------------------------------
    // Dynamic model listing
    // -------------------------------------------------------------------------

    /**
     * Return the available models for an AI provider.
     *
     * Proxies the provider's model-list API using the saved API key, caches the
     * result for one hour, and falls back to the static list when no key is
     * configured or the remote request fails.
     *
     * @since 2.2.1
     *
     * @param \WP_REST_Request $request Accepts `provider` (path) and `refresh` (query).
     *
     * @return \WP_Error|\WP_REST_Response
     */
    public function get_ai_models( $request ) {
        $provider         = $request->get_param( 'provider' );
        $refresh          = (bool) $request->get_param( 'refresh' );
        $provider_configs = wedocs_get_ai_provider_configs();

        if ( ! isset( $provider_configs[ $provider ] ) ) {
            return new WP_Error(
                'wedocs_ai_invalid_provider',
                __( 'Invalid AI provider.', 'wedocs' ),
                [ 'status' => 404 ]
            );
        }

        $static_models = $this->normalize_static_models( $provider_configs[ $provider ]['models'] );

        $all_settings = get_option( 'wedocs_settings', [] );
        $ai_settings  = \is_array( $all_settings['ai'] ?? null ) ? $all_settings['ai'] : [];
        $api_key      = $ai_settings['providers'][ $provider ]['api_key'] ?? '';

        if ( empty( $api_key ) ) {
            return rest_ensure_response( [
                'models'  => $static_models,
                'dynamic' => false,
                'source'  => 'static',
            ] );
        }

        // The cache key encodes the first 8 hex chars of the key's MD5 so a new
        // key automatically bypasses the old entry without explicit purging.
        $cache_key = 'wedocs_ai_models_' . $provider . '_' . substr( md5( $api_key ), 0, 8 );

        if ( ! $refresh ) {
            $cached = get_transient( $cache_key );
            if ( $cached !== false ) {
                return rest_ensure_response( [
                    'models'  => $cached,
                    'dynamic' => true,
                    'source'  => 'cache',
                ] );
            }
        }

        $live_models = $this->fetch_provider_models( $provider, $api_key );

        if ( \is_wp_error( $live_models ) || empty( $live_models ) ) {
            return rest_ensure_response( [
                'models'  => $static_models,
                'dynamic' => false,
                'source'  => 'static_fallback',
            ] );
        }

        set_transient( $cache_key, $live_models, HOUR_IN_SECONDS );

        return rest_ensure_response( [
            'models'  => $live_models,
            'dynamic' => true,
            'source'  => 'live',
        ] );
    }

    /**
     * Convert the static model map `['model-id' => ['name'=>…,'vision'=>…]]`
     * to a flat array `[['id'=>…,'name'=>…,'vision'=>…]]`.
     *
     * @since 2.2.1
     *
     * @param array $models_map Associative map from model ID to config.
     *
     * @return array[]
     */
    private function normalize_static_models( array $models_map ) {
        $out = [];
        foreach ( $models_map as $id => $config ) {
            $out[] = [
                'id'     => $id,
                'name'   => \is_array( $config ) ? ( $config['name'] ?? $id ) : $config,
                'vision' => \is_array( $config ) ? ! empty( $config['vision'] ) : false,
            ];
        }
        return $out;
    }

    /**
     * Dispatch a live model-list request to the correct provider.
     *
     * @since 2.2.1
     *
     * @param string $provider Provider key (openai | anthropic | google).
     * @param string $api_key  Saved API key.
     *
     * @return array[]|\WP_Error Normalized `[['id','name','vision']]` list or error.
     */
    private function fetch_provider_models( $provider, $api_key ) {
        switch ( $provider ) {
            case 'openai':
                return $this->fetch_openai_models( $api_key );
            case 'anthropic':
                return $this->fetch_anthropic_models( $api_key );
            case 'google':
                return $this->fetch_google_models( $api_key );
            default:
                return new WP_Error(
                    'wedocs_ai_unsupported_provider',
                    __( 'Dynamic model listing is not supported for this provider.', 'wedocs' )
                );
        }
    }

    /**
     * Fetch chat-completion capable models from the OpenAI API.
     *
     * Only models whose IDs begin with a known chat prefix (gpt-4, gpt-3.5-turbo,
     * o1, o3, o4, chatgpt-4o) are included.  Vision capability is detected by
     * matching well-known sub-strings in the model ID.
     *
     * @since 2.2.1
     *
     * @param string $api_key OpenAI API key.
     *
     * @return array[]|\WP_Error
     */
    private function fetch_openai_models( $api_key ) {
        $response = wp_remote_get( 'https://api.openai.com/v1/models', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 15,
        ] );

        if ( \is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            return new WP_Error(
                'wedocs_openai_models_error',
                /* translators: %d: HTTP status code */
                \sprintf( __( 'OpenAI API returned HTTP %d.', 'wedocs' ), $code )
            );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        $data = $body['data'] ?? [];

        $chat_prefixes = [ 'gpt-4', 'gpt-3.5-turbo', 'o1', 'o3', 'o4', 'chatgpt-4o' ];
        $models        = [];

        foreach ( $data as $item ) {
            $id = $item['id'] ?? '';
            if ( ! $id ) {
                continue;
            }

            $is_chat = false;
            foreach ( $chat_prefixes as $prefix ) {
                if ( strpos( $id, $prefix ) === 0 ) {
                    $is_chat = true;
                    break;
                }
            }

            if ( ! $is_chat ) {
                continue;
            }

            $vision =
                strpos( $id, 'gpt-4o' ) !== false       ||
                strpos( $id, 'gpt-4-turbo' ) !== false  ||
                strpos( $id, 'gpt-4-vision' ) !== false ||
                strpos( $id, 'chatgpt-4o' ) !== false   ||
                preg_match( '/^o[1-9][-_]/', $id ) === 1;

            $models[] = [
                'id'     => $id,
                'name'   => $id,
                'vision' => $vision,
            ];
        }

        // Vision-capable first, then alphabetical within each group.
        usort( $models, static function ( $a, $b ) {
            if ( $a['vision'] !== $b['vision'] ) {
                return $a['vision'] ? -1 : 1;
            }
            return strcmp( $a['id'], $b['id'] );
        } );

        return $models;
    }

    /**
     * Fetch models from the Anthropic API.
     *
     * All Claude 3 and later models support vision.
     *
     * @since 2.2.1
     *
     * @param string $api_key Anthropic API key.
     *
     * @return array[]|\WP_Error
     */
    private function fetch_anthropic_models( $api_key ) {
        $response = wp_remote_get( 'https://api.anthropic.com/v1/models', [
            'headers' => [
                'x-api-key'         => $api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type'      => 'application/json',
            ],
            'timeout' => 15,
        ] );

        if ( \is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            return new WP_Error(
                'wedocs_anthropic_models_error',
                /* translators: %d: HTTP status code */
                \sprintf( __( 'Anthropic API returned HTTP %d.', 'wedocs' ), $code )
            );
        }

        $body   = json_decode( wp_remote_retrieve_body( $response ), true );
        $data   = $body['data'] ?? [];
        $models = [];

        foreach ( $data as $item ) {
            $id   = $item['id'] ?? '';
            $name = $item['display_name'] ?? $id;

            if ( ! $id || strpos( $id, 'claude' ) !== 0 ) {
                continue;
            }

            // claude-3 and all claude-4 families support multimodal input.
            $vision = (bool) preg_match( '/^claude-(3|3-[57]|opus-4|sonnet-4|haiku-4)/', $id );

            $models[] = [
                'id'     => $id,
                'name'   => $name,
                'vision' => $vision,
            ];
        }

        return $models;
    }

    /**
     * Fetch generateContent-capable models from the Google Gemini API.
     *
     * Models that only support `countTokens` or `embedContent` are excluded.
     *
     * @since 2.2.1
     *
     * @param string $api_key Google AI API key.
     *
     * @return array[]|\WP_Error
     */
    private function fetch_google_models( $api_key ) {
        $url      = add_query_arg( 'key', $api_key, 'https://generativelanguage.googleapis.com/v1beta/models' );
        $response = wp_remote_get( $url, [ 'timeout' => 15 ] );

        if ( \is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            return new WP_Error(
                'wedocs_google_models_error',
                /* translators: %d: HTTP status code */
                \sprintf( __( 'Google API returned HTTP %d.', 'wedocs' ), $code )
            );
        }

        $body   = json_decode( wp_remote_retrieve_body( $response ), true );
        $data   = $body['models'] ?? [];
        $models = [];

        foreach ( $data as $item ) {
            // Raw name is "models/gemini-…"; strip the prefix for the ID.
            $raw  = $item['name'] ?? '';
            $id   = str_replace( 'models/', '', $raw );
            $name = $item['displayName'] ?? $id;

            if ( ! $id || strpos( $id, 'gemini' ) === false ) {
                continue;
            }

            $methods = $item['supportedGenerationMethods'] ?? [];
            if ( ! \in_array( 'generateContent', $methods, true ) ) {
                continue;
            }

            // Most Gemini models support vision; exclude the AQA (text-only) variant.
            $vision = strpos( $id, 'aqa' ) === false;

            $models[] = [
                'id'     => $id,
                'name'   => $name,
                'vision' => $vision,
            ];
        }

        return $models;
    }

    /**
     * Get AI-generated summary for a doc
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure
     */
    public function get_ai_summary( $request ) {
        $post_id = (int) $request->get_param( 'id' );

        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'docs' ) {
            return new WP_Error(
                'wedocs_invalid_doc',
                __( 'Invalid documentation post.', 'wedocs' ),
                [ 'status' => 404 ]
            );
        }

        $summary = get_post_meta( $post_id, '_wedocs_ai_summary', true );

        return rest_ensure_response( [
            'summary' => $summary ?: '',
            'exists'  => ! empty( $summary ),
        ] );
    }

    /**
     * Save AI-generated summary for a doc
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure
     */
    public function save_ai_summary( $request ) {
        $post_id = (int) $request->get_param( 'id' );
        $summary = $request->get_param( 'summary' );

        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'docs' ) {
            return new WP_Error(
                'wedocs_invalid_doc',
                __( 'Invalid documentation post.', 'wedocs' ),
                [ 'status' => 404 ]
            );
        }

        update_post_meta( $post_id, '_wedocs_ai_summary', $summary );

        return rest_ensure_response( [
            'success' => true,
            'message' => __( 'Summary saved successfully.', 'wedocs' ),
        ] );
    }

    /**
     * Delete AI-generated summary for a doc
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure
     */
    public function delete_ai_summary( $request ) {
        $post_id = (int) $request->get_param( 'id' );

        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'docs' ) {
            return new WP_Error(
                'wedocs_invalid_doc',
                __( 'Invalid documentation post.', 'wedocs' ),
                [ 'status' => 404 ]
            );
        }

        delete_post_meta( $post_id, '_wedocs_ai_summary' );

        return rest_ensure_response( [
            'success' => true,
            'message' => __( 'Summary deleted successfully.', 'wedocs' ),
        ] );
    }

    /**
     * Permission check for reading a stored AI summary.
     *
     * The summary is built from the full doc body, so it is only served when
     * the doc itself is readable: published and unlocked, or editable by the
     * current user. Anything else gets the same 404 as a missing doc.
     *
     * @since 2.6.2
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return bool|WP_Error
     */
    public function get_ai_summary_permissions_check( $request ) {
        $doc = get_post( (int) $request->get_param( 'id' ) );

        if ( $doc && 'docs' === $doc->post_type ) {
            if ( current_user_can( 'edit_post', $doc->ID ) ) {
                return true;
            }

            if ( 'publish' === $doc->post_status && ! post_password_required( $doc ) ) {
                return true;
            }
        }

        return new WP_Error( 'wedocs_invalid_doc', __( 'Invalid documentation post.', 'wedocs' ), [ 'status' => 404 ] );
    }

    /**
     * Permission check for saving or deleting a stored AI summary.
     *
     * @since 2.6.2
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return bool|WP_Error
     */
    public function edit_ai_summary_permissions_check( $request ) {
        $doc = get_post( (int) $request->get_param( 'id' ) );

        if ( ! $doc || 'docs' !== $doc->post_type ) {
            return new WP_Error( 'wedocs_invalid_doc', __( 'Invalid documentation post.', 'wedocs' ), [ 'status' => 404 ] );
        }

        if ( ! current_user_can( 'edit_post', $doc->ID ) ) {
            return new WP_Error( 'wedocs_permission_failure', __( 'You are not allowed to change this summary.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
        }

        return true;
    }

    /**
     * Permission check for AI summary generation.
     *
     * Keeps the public "Generate AI Summary" button working for published docs
     * while preventing anonymous callers from summarising unpublished content
     * and rate-limiting anonymous requests to curb paid-API cost abuse.
     *
     * @since 2.3.2
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return bool|WP_Error
     */
    public function generate_summary_permissions_check( $request ) {
        $doc = get_post( (int) $request->get_param( 'id' ) );

        if ( ! $doc || 'docs' !== $doc->post_type ) {
            return new WP_Error( 'wedocs_invalid_doc', __( 'Invalid documentation post.', 'wedocs' ), [ 'status' => 404 ] );
        }

        // Users who can edit this doc may summarise it in any status.
        if ( current_user_can( 'edit_post', $doc->ID ) ) {
            return true;
        }

        // Anonymous / low-privilege callers: published, unlocked docs only.
        if ( 'publish' !== $doc->post_status || post_password_required( $doc ) || ! $this->can_read_doc( $doc ) ) {
            return new WP_Error( 'wedocs_forbidden', __( 'You are not allowed to generate this summary.', 'wedocs' ), [ 'status' => 403 ] );
        }

        // Rate-limit anonymous requests to prevent AI cost abuse.
        if ( ! wedocs_rate_limit_ok( 'ai_summary', 5, HOUR_IN_SECONDS ) ) {
            return new WP_Error( 'wedocs_rate_limited', __( 'Too many requests. Please try again later.', 'wedocs' ), [ 'status' => 429 ] );
        }

        return true;
    }

    /**
     * Generate AI summary for a doc
     *
     * @since 2.0.0
     *
     * @param WP_REST_Request $request full data about the request
     *
     * @return WP_Error|WP_REST_Response response object on success, or WP_Error object on failure
     */
    public function generate_ai_summary( $request ) {
        $post_id = (int) $request->get_param( 'id' );

        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'docs' ) {
            return new WP_Error(
                'wedocs_invalid_doc',
                __( 'Invalid documentation post.', 'wedocs' ),
                [ 'status' => 404 ]
            );
        }

        // Get post content
        $content = wp_strip_all_tags( $post->post_content );
        $title = $post->post_title;

        if ( empty( $content ) ) {
            return new WP_Error(
                'wedocs_empty_content',
                __( 'Cannot generate summary for empty content.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        // Create prompt for AI
        $prompt = sprintf(
            __( 'Please create a concise summary (2-3 sentences, maximum 150 words) of the following documentation article titled "%s":\n\n%s', 'wedocs' ),
            $title,
            $content
        );

        $system_prompt = __( 'You are a technical documentation assistant. Create concise, accurate summaries that capture the key points of documentation articles. Keep summaries brief and to the point.', 'wedocs' );

        // Use the existing AI generation logic
        $ai_settings = wedocs_get_option( 'ai', 'wedocs_settings', '' );

        if ( empty( $ai_settings ) || empty( $ai_settings['providers'] ) ) {
            return new WP_Error(
                'wedocs_ai_not_configured',
                __( 'AI settings are not configured.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        $selected_provider = $ai_settings['default_provider'] ?? 'openai';
        $provider_config = $ai_settings['providers'][ $selected_provider ] ?? null;

        if ( ! $provider_config || empty( $provider_config['api_key'] ) ) {
            return new WP_Error(
                'wedocs_ai_provider_not_configured',
                __( 'AI provider is not configured or API key is missing.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        $provider_configs = wedocs_get_ai_provider_configs();
        $provider_endpoint_config = $provider_configs[ $selected_provider ] ?? null;

        if ( ! $provider_endpoint_config ) {
            return new WP_Error(
                'wedocs_ai_invalid_provider',
                __( 'Invalid AI provider specified.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        $selected_model = $provider_config['selected_model'] ?? null;

        if ( ! $selected_model ) {
            return new WP_Error(
                'wedocs_ai_model_not_specified',
                __( 'AI model is not specified.', 'wedocs' ),
                [ 'status' => 400 ]
            );
        }

        try {
            $response = $this->make_ai_api_call(
                $selected_provider,
                $provider_endpoint_config,
                $selected_model,
                $provider_config['api_key'],
                $prompt,
                $system_prompt,
                500, // Shorter max tokens for summaries
                0.5  // Lower temperature for more focused summaries
            );

            // Save the generated summary (sanitize AI HTML before storing).
            $summary = wp_kses_post( $response['content'] );
            update_post_meta( $post_id, '_wedocs_ai_summary', $summary );

            return rest_ensure_response( [
                'success' => true,
                'summary' => $summary,
                'usage'   => $response['usage'] ?? null,
            ] );
        } catch ( \Exception $e ) {
            return new WP_Error(
                'wedocs_ai_generation_failed',
                $e->getMessage(),
                [ 'status' => 500 ]
            );
        }
    }
}
