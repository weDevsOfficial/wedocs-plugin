<?php
/**
 * The word above the title of a doc: its first tag.
 */

$wedocs_label = wedocs_get_container()->get( \WeDevs\WeDocs\Services\SingleDoc::class )->label( get_post() );

if ( '' !== $wedocs_label ) {
    ?>
    <p class="wedocs-docpage__label" data-testid="wedocs-doc-label"><?php echo esc_html( $wedocs_label ); ?></p>
    <?php
}
