<?php

namespace WeDevs\WeDocs\Frontend;

/**
 * A block that draws what a shortcode of weDocs draws.
 *
 * @since WEDOCS_SINCE
 */
class PageBlock {

    /**
     * Draw the block.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $shortcode  Name of the shortcode.
     * @param array  $attributes Attributes of the shortcode.
     * @param string $empty_note What its owner reads when there is nothing to show.
     *
     * @return string '' without the shortcode, and for a reader when there is nothing to show.
     */
    public static function draw( string $shortcode, array $attributes, string $empty_note ): string {
        global $shortcode_tags;

        // Not through do_shortcode(), which would read the attributes out of a text.
        $html = shortcode_exists( $shortcode ) ? (string) call_user_func( $shortcode_tags[ $shortcode ], $attributes, '', $shortcode ) : '';

        if ( '' === trim( $html ) ) {
            if ( ! current_user_can( 'edit_docs' ) ) {
                return '';
            }

            $html = '<p data-testid="wedocs-block-empty">' . esc_html( $empty_note ) . '</p>';
        }

        return '<div ' . get_block_wrapper_attributes() . ">$html</div>";
    }
}
