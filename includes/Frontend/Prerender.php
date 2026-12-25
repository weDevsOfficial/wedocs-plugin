<?php

namespace WeDevs\WeDocs\Frontend;

use WeDevs\WeDocs\Framework\Contracts\Hookable;
use WeDevs\WeDocs\Services\Analytics;

/**
 * Gets the next doc ready while the reader is still on the way to it.
 *
 * The browser loads and draws the doc whose link the pointer rests on, and
 * shows it at once when it is clicked. A browser that cannot do that follows
 * the link as before. The fade between the two is in single-doc.css.
 *
 * @since WEDOCS_SINCE
 */
class Prerender implements Hookable {

    /**
     * Links from one doc to another: the list of docs, the other docs, what is
     * below the doc, and the next and previous one.
     *
     * Not the headings of the open doc, whose list has the same class, and not the
     * links in the text: one of those can do something when it is opened.
     *
     * @var string
     */
    const LINKS = '.wedocs-docpage :is(.doc-nav-list, .wedocs-docpage__picker, .wedocs-docpage__rows, .wedocs-doc-nav) a:not([target="_blank"], [href^="#"])';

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
     * @param Analytics $analytics Analytics.
     */
    public function __construct( Analytics $analytics ) {
        $this->analytics = $analytics;
    }

    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_action( 'wp_footer', [ $this, 'print_rules' ] );
        add_action( 'wp_footer', [ $this, 'print_count' ] );
    }

    /**
     * Tell the browser which links to get ready.
     *
     * For `wp_footer`, on the single doc page that weDocs draws itself.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function print_rules() {
        /**
         * Filters whether the next doc is loaded before its link is clicked.
         *
         * @since WEDOCS_SINCE
         *
         * @param bool $prerender Whether it is.
         */
        if ( ! wp_style_is( 'wedocs-single-doc' ) || ! apply_filters( 'wedocs_prerender_docs', true ) ) {
            return;
        }

        $rules = [
            'prerender' => [
                [
                    'source'    => 'document',
                    'where'     => [ 'selector_matches' => self::LINKS ],
                    // When the pointer rests on a link, not for each one on the page.
                    'eagerness' => 'moderate',
                ],
            ],
        ];

        wp_print_inline_script_tag( (string) wp_json_encode( $rules, JSON_HEX_TAG | JSON_HEX_AMP ), [ 'type' => 'speculationrules' ] );
    }

    /**
     * Have the view of a doc that was loaded early counted once it is shown.
     *
     * For `wp_footer`.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function print_count() {
        $doc_id = $this->analytics->uncounted();

        if ( ! $doc_id ) {
            return;
        }

        $headers = [ 'Content-Type' => 'application/json' ];

        // A private doc is counted only for who may read it.
        if ( is_user_logged_in() ) {
            $headers['X-WP-Nonce'] = wp_create_nonce( 'wp_rest' );
        }

        $request = [
            'method'    => 'POST',
            'headers'   => $headers,
            'body'      => (string) wp_json_encode( [ 'doc' => $doc_id ] ),
            'keepalive' => true,
        ];

        wp_print_inline_script_tag(
            sprintf(
                '( () => { const count = () => fetch( %1$s, %2$s ).catch( () => {} ); document.prerendering ? document.addEventListener( "prerenderingchange", count, { once: true } ) : count(); } )();',
                wp_json_encode( rest_url( 'wedocs/v1/analytics/view' ), JSON_HEX_TAG | JSON_HEX_AMP ),
                wp_json_encode( $request, JSON_HEX_TAG | JSON_HEX_AMP )
            )
        );
    }
}
