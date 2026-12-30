<?php
/**
 * What the window shows in place of results.
 *
 * @param string $title Short sentence.
 * @param string $hint  What the reader can do next.
 * @param bool   $none  Whether a search found nothing.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function.
echo wedocs_get_search_note( $title ?? __( 'Search the docs', 'wedocs' ), $hint ?? __( 'Type at least 2 characters to search...', 'wedocs' ), $none ?? false );
