<?php
/**
 * Draw the block "weDocs FAQ": what `[wedocs_faq]` draws.
 *
 * @since WEDOCS_SINCE
 *
 * @var array $attributes Attributes of the block.
 */

defined( 'ABSPATH' ) || exit;

echo \WeDevs\WeDocs\Frontend\PageBlock::draw( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- drawn by the shortcode.
    'wedocs_faq',
    [
        'group' => sanitize_text_field( (string) $attributes['group'] ),
        'limit' => absint( $attributes['limit'] ) ? absint( $attributes['limit'] ) : -1,
    ],
    __( 'No questions to show. Publish one under weDocs, FAQ.', 'wedocs' )
);
