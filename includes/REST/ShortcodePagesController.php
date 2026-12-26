<?php

namespace WeDevs\WeDocs\REST;

use WeDevs\WeDocs\Services\Settings;
use WeDevs\WeDocs\Services\ShortcodePages;

/**
 * Where the shortcodes of weDocs are used, for the settings screen: `wedocs/v1/shortcode-pages`.
 *
 * It only reads. A page is made or changed through `wp/v2/pages` of WordPress.
 *
 * @since WEDOCS_SINCE
 */
class ShortcodePagesController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'shortcode-pages';

    /**
     * Pages of the shortcodes.
     *
     * @var ShortcodePages
     */
    private $pages;

    /**
     * Settings.
     *
     * @var Settings
     */
    private $settings;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param ShortcodePages $pages    Pages of the shortcodes.
     * @param Settings       $settings Settings.
     */
    public function __construct( ShortcodePages $pages, Settings $settings ) {
        $this->pages    = $pages;
        $this->settings = $settings;
    }

    /**
     * Register the route.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_routes() {
        register_rest_route( $this->namespace, '/' . $this->rest_base, [
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'get_items_permissions_check' ],
            ],
        ] );
    }

    /**
     * Who may see the pages: who has the settings screen.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return bool|\WP_Error
     */
    public function get_items_permissions_check( $request ) {
        return $this->settings->current_user_can_manage()
            ? true
            : new \WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'wedocs' ), [ 'status' => rest_authorization_required_code() ] );
    }

    /**
     * Get the pages of each shortcode.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_REST_Request $request Request.
     *
     * @return \WP_REST_Response `pages` by shortcode, and `elsewhere`: the IDs of pages whose text nobody sees.
     */
    public function get_items( $request ) {
        return rest_ensure_response(
            [
                'pages'     => $this->pages->all(),
                'elsewhere' => $this->pages->drawn_elsewhere(),
            ]
        );
    }
}
