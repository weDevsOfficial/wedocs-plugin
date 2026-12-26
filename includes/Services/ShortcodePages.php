<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\PageStore;

/**
 * Knows which pages show which shortcode of weDocs, so that nobody has to remember it.
 *
 * @since WEDOCS_SINCE
 */
class ShortcodePages {

    /**
     * The shortcodes, and the block that shows the same.
     *
     * @var array<string, string>
     */
    const BLOCKS = [
        'wedocs'           => 'wedocs/wedocs-docs-grid',
        'wedocs_faq'       => 'wedocs/faq',
        'wedocs_changelog' => 'wedocs/changelog',
    ];

    /**
     * Pages.
     *
     * @var PageStore
     */
    private $store;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param PageStore $store Pages.
     */
    public function __construct( PageStore $store ) {
        $this->store = $store;
    }

    /**
     * Get the pages of each shortcode the current user may edit.
     *
     * @since WEDOCS_SINCE
     *
     * @return array<string, array[]> By shortcode. Each page has id, title, status, view and edit.
     */
    public function all(): array {
        $found = [];

        foreach ( array_keys( self::BLOCKS ) as $tag ) {
            if ( shortcode_exists( $tag ) ) {
                $found[ $tag ] = [];
            }
        }

        foreach ( $this->store->with_text( [ '[wedocs', '<!-- wp:wedocs/' ] ) as $page ) {
            if ( ! current_user_can( 'edit_post', $page->ID ) ) {
                continue;
            }

            // One in double brackets is shown as text.
            $text = (string) preg_replace( '/\[\[.*?\]\]/s', '', $page->post_content );

            foreach ( array_keys( $found ) as $tag ) {
                if ( has_shortcode( $text, $tag ) || has_block( self::BLOCKS[ $tag ], $page ) ) {
                    $found[ $tag ][] = [
                        'id'     => $page->ID,
                        'title'  => $page->post_title,
                        'status' => $page->post_status,
                        'view'   => 'publish' === $page->post_status ? (string) get_permalink( $page ) : '',
                        'edit'   => (string) get_edit_post_link( $page, 'raw' ),
                    ];
                }
            }
        }

        return $found;
    }

    /**
     * Get the pages that do not show a shortcode in their text.
     *
     * @since WEDOCS_SINCE
     *
     * @return int[] IDs.
     */
    public function drawn_elsewhere(): array {
        return $this->store->built_with_elementor();
    }
}
