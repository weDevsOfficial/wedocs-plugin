<?php
/**
 * The line above a doc: where it is, how long it takes to read, when it was
 * last changed, and the print button.
 */

$wedocs_minutes = wedocs_get_container()->get( \WeDevs\WeDocs\Services\SingleDoc::class )->minutes( get_post() );
?>
<div class="wedocs-docpage__top" data-testid="wedocs-doc-top">
    <?php wedocs_breadcrumbs(); ?>

    <div class="wedocs-docpage__meta">
        <?php if ( $wedocs_minutes ) { ?>
            <span class="wedocs-docpage__minutes">
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: %s: number of minutes. */
                        _n( '%s min read', '%s min read', $wedocs_minutes, 'wedocs' ),
                        number_format_i18n( $wedocs_minutes )
                    )
                );
                ?>
            </span>
        <?php } ?>

        <time datetime="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>" title="<?php esc_attr_e( 'Last updated', 'wedocs' ); ?>"><?php echo esc_html( get_the_modified_date() ); ?></time>

        <?php if ( wedocs_get_general_settings( 'print', 'on' ) === 'on' ) { ?>
            <a
                href="#"
                class="wedocs-print-article wedocs-hide-print wedocs-hide-mobile"
                title="<?php esc_attr_e( 'Print this article', 'wedocs' ); ?>"
                aria-label="<?php esc_attr_e( 'Print this article', 'wedocs' ); ?>"
                data-testid="wedocs-doc-print"
            >
                <i class="wedocs-icon wedocs-icon-print"></i>
            </a>
        <?php } ?>
    </div>
</div>
