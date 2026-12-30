<?php
/**
 * The doc that is open, and the way to the other docs of the site.
 *
 * Used by the list of docs beside the text, here and in weDocs Pro.
 *
 * @var int $doc_id ID of the doc that is open.
 */

$wedocs_title = wp_strip_all_tags( get_the_title( $doc_id ) );
$wedocs_docs  = wedocs_get_container()->get( \WeDevs\WeDocs\Services\SingleDoc::class )->other_docs( $doc_id );

if ( ! $wedocs_docs ) {
    ?>
    <h3 class="widget-title"><?php echo esc_html( $wedocs_title ); ?></h3>
    <?php
    return;
}
?>
<details class="wedocs-docpage__picker" data-testid="wedocs-doc-picker">
    <summary title="<?php esc_attr_e( 'Choose another doc', 'wedocs' ); ?>" data-testid="wedocs-doc-picker-toggle">
        <h3 class="widget-title"><?php echo esc_html( $wedocs_title ); ?></h3>
    </summary>
    <ul>
        <?php foreach ( $wedocs_docs as $wedocs_doc ) { ?>
            <li><a href="<?php echo esc_url( get_permalink( $wedocs_doc ) ); ?>" data-testid="wedocs-doc-picker-<?php echo esc_attr( $wedocs_doc->ID ); ?>"><?php echo esc_html( wp_strip_all_tags( get_the_title( $wedocs_doc ) ) ); ?></a></li>
        <?php } ?>
    </ul>
</details>
