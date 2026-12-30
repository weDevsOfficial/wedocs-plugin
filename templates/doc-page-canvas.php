<?php
/**
 * The doc page alone, which the block "weDocs Doc Page" shows in the editor.
 *
 * @since WEDOCS_SINCE
 */

defined( 'ABSPATH' ) || exit;

// Before the head, which holds its styles.
$wedocs_page = wedocs_get_container()->get( \WeDevs\WeDocs\Frontend\DocPageBlock::class )->render( [] );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
    <?php
    echo $wedocs_page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- drawn by the templates.

    wp_footer();
    ?>
</body>
</html>
