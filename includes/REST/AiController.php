<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\Ai\DocWriter;
use WeDevs\WeDocs\Services\Ai\Images;
use WeDevs\WeDocs\Services\Ai\Models;

/**
 * The AI doc writer and its settings: `wedocs/v1/ai`.
 *
 * @since WEDOCS_SINCE
 */
class AiController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'ai';

    /**
     * Doc writer.
     *
     * @var DocWriter
     */
    private $writer;

    /**
     * Models of the providers.
     *
     * @var Models
     */
    private $models;

    /**
     * Images for a prompt.
     *
     * @var Images
     */
    private $images;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocWriter $writer Doc writer.
     * @param Models    $models Models of the providers.
     * @param Images    $images Images for a prompt.
     */
    public function __construct( DocWriter $writer, Models $models, Images $images ) {
        $this->writer = $writer;
        $this->models = $models;
        $this->images = $images;
    }

    /**
     * Register the routes.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_routes() {
        register_rest_route( $this->namespace, '/' . $this->rest_base . '/generate', [
            'methods'             => \WP_REST_Server::CREATABLE,
            'callback'            => [ $this, 'generate' ],
            'permission_callback' => [ $this, 'generate_permissions_check' ],
            'args'                => [
                // About 50,000 tokens: a long doc as context and the request, and a limit on what one call can cost.
                'prompt'        => [
                    'required'  => true,
                    'type'      => 'string',
                    'minLength' => 1,
                    'maxLength' => 200000,
                ],
                'system_prompt' => [
                    'type'      => 'string',
                    'default'   => '',
                    'maxLength' => 20000,
                ],
                'provider'      => [
                    'type'      => 'string',
                    'default'   => '',
                    'maxLength' => 200,
                ],
                'model'         => [
                    'type'      => 'string',
                    'default'   => '',
                    'maxLength' => 200,
                ],
                'max_tokens'    => [
                    'type'    => 'integer',
                    'default' => 2000,
                    'minimum' => 1,
                    'maximum' => 8000,
                ],
                'temperature'   => [
                    'type'    => 'number',
                    'default' => 0.7,
                    'minimum' => 0,
                    'maximum' => 2,
                ],
                'images'        => [
                    'description' => __( 'Array of attachment IDs for vision analysis.', 'wedocs' ),
                    'type'        => 'array',
                    'items'       => $this->id_arg(),
                    'default'     => [],
                    'maxItems'    => 5,
                    'uniqueItems' => true,
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/models/(?P<provider>[a-z0-9_-]+)', [
            'methods'             => \WP_REST_Server::READABLE,
            'callback'            => [ $this, 'get_models' ],
            'permission_callback' => [ $this, 'get_models_permissions_check' ],
            'args'                => [
                'provider' => [ 'type' => 'string' ],
                'refresh'  => [
                    'type'    => 'boolean',
                    'default' => false,
                ],
            ],
        ] );

        register_rest_route( $this->namespace, '/' . $this->rest_base . '/images', [
            'methods'             => \WP_REST_Server::CREATABLE,
            'callback'            => [ $this, 'upload_image' ],
            'permission_callback' => [ $this, 'upload_image_permissions_check' ],
        ] );
    }

    /**
     * Who may have a text written. DocWriter checks each image.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function generate_permissions_check( $request ) {
        $allowed = $this->permission_cap( 'edit_docs' );

        return true === $allowed && $request['images'] ? $this->images_permission() : $allowed;
    }

    /**
     * Who may see the models of a provider.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_models_permissions_check( $request ) {
        return $this->permission_cap( 'edit_docs' );
    }

    /**
     * Who may upload an image for a prompt. It goes into the media library.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function upload_image_permissions_check( $request ) {
        foreach ( [ 'edit_docs', 'upload_files' ] as $cap ) {
            $allowed = $this->permission_cap( $cap );

            if ( true !== $allowed ) {
                return $allowed;
            }
        }

        return $this->images_permission();
    }

    /**
     * Write a text from a prompt.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function generate( $request ) {
        return rest_ensure_response( $this->writer->write( $request->get_params() ) );
    }

    /**
     * Get the models of a provider.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_models( $request ) {
        return rest_ensure_response( $this->models->get( $request['provider'], $request['refresh'] ) );
    }

    /**
     * Upload an image for a prompt.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function upload_image( $request ) {
        return rest_ensure_response( $this->images->upload( (array) ( $request->get_file_params()['image'] ?? [] ) ) );
    }

    /**
     * Whether images can be used on this site.
     *
     * @since WEDOCS_SINCE
     *
     * @return bool|\WP_Error
     */
    private function images_permission() {
        if ( $this->images->are_available() ) {
            return true;
        }

        return new \WP_Error( 'wedocs_pro_feature', __( 'AI image analysis is a pro feature. Please upgrade to weDocs Pro to use this feature.', 'wedocs' ), [ 'status' => 403 ] );
    }
}
