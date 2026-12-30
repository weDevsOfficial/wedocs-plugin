<?php
/**
 * Draw the block "weDocs Changelog": what `[wedocs_changelog]` of weDocs Pro draws.
 *
 * @since WEDOCS_SINCE
 *
 * @var array $attributes Attributes of the block.
 */

defined( 'ABSPATH' ) || exit;

echo \WeDevs\WeDocs\Frontend\PageBlock::draw( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- drawn by the shortcode.
    'wedocs_changelog',
    [
        'channel'  => sanitize_title( (string) $attributes['channel'] ),
        'rail'     => $attributes['rail'] ? 'yes' : 'no',
        'switcher' => $attributes['switcher'] ? 'yes' : 'no',
    ],
    __( 'No entries to show. Publish one under weDocs, Changelogs.', 'wedocs' )
);
