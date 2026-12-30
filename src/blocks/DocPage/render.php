<?php
/**
 * Draw the block "weDocs Doc Page".
 *
 * @since WEDOCS_SINCE
 *
 * @var array $attributes Attributes of the block.
 */

defined( 'ABSPATH' ) || exit;

echo wedocs_get_container()->get( \WeDevs\WeDocs\Frontend\DocPageBlock::class )->render( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- drawn by the templates.
