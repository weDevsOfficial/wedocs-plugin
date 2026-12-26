<?php
// Helper function to render header blocks
if (!function_exists('block_header_area')) {
    function block_header_area() {
        if (function_exists('block_template_part')) {
            block_template_part('header');
        } elseif (function_exists('wp_block_template_part')) {
            wp_block_template_part('header');
        }
    }
}

// Helper function to render footer blocks
if (!function_exists('block_footer_area')) {
    function block_footer_area() {
        if (function_exists('block_template_part')) {
            block_template_part('footer');
        } elseif (function_exists('wp_block_template_part')) {
            wp_block_template_part('footer');
        }
    }
}

/**
 * The template for displaying a single doc
 */

// The look of this template. Another single-docs.php, in a theme or in weDocs Pro, does without it.
wedocs_get_container()->get( \WeDevs\WeDocs\Frontend\Renderer::class )->enqueue_single_doc();

// For block themes, we need to output the minimal HTML structure
if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
    // Drawn before the head, which holds their styles and script modules. WordPress does the same in template-canvas.php.
    ob_start();
    block_header_area();
    $wedocs_header = ob_get_clean();

    ob_start();
    block_footer_area();
    $wedocs_footer = ob_get_clean();
    ?>
    <!DOCTYPE html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo( 'charset' ); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php wp_head(); ?>
    </head>
    <body <?php body_class(); ?>>
    <?php wp_body_open(); ?>
    <div class="wp-site-blocks">
        <?php echo $wedocs_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks of the theme. ?>
<?php
} else {
    wedocs_get_container()->get( \WeDevs\WeDocs\Frontend\Renderer::class )->theme_header();
}
/**
 * The template for displaying a single doc
 *
 * To customize this template, create a folder in your current theme named "wedocs" and copy it there.
 */
?>

    <?php
        /**
         * @since 1.4
         *
         * @hooked wedocs_template_wrapper_start - 10
         */
        do_action( 'wedocs_before_main_content' );
    ?>

    <?php while ( have_posts() ) {
        the_post(); ?>

        <?php wedocs_get_template_part( 'doc', 'page' ); ?>

    <?php } ?>

    <?php
        /**
         * @since 1.4
         *
         * @hooked wedocs_template_wrapper_end - 10
         */
        do_action( 'wedocs_after_main_content' );
    ?>

    <?php
    // Close out based on theme type
    if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
        ?>
            <?php echo $wedocs_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocks of the theme. ?>
        </div><!-- .wp-site-blocks -->
        <?php wp_footer(); ?>
        </body>
        </html>
        <?php
    } else {
        get_footer();
    }
