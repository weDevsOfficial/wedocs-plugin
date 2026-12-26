<?php
/**
 * The handle between the list of docs and the article, which makes one wider and the other narrower.
 *
 * In docs-sidebar.php and below the block "weDocs Sidebar". Off, there is none and the list has the width of its layout.
 *
 * @since WEDOCS_SINCE
 */
if ( 'on' !== wedocs_get_container()->get( \WeDevs\WeDocs\Services\DocTemplates::class )->part( 'resize', 'off' ) ) {
    return;
}
?>
<div class="wedocs-list-handle wedocs-hide-print" role="separator" tabindex="0" aria-orientation="vertical" aria-label="<?php esc_attr_e( 'Width of the list of docs', 'wedocs' ); ?>" title="<?php esc_attr_e( 'Drag to resize, double-click to reset', 'wedocs' ); ?>" data-testid="wedocs-doc-resize"></div>
<?php
// Here and not in src/frontend/list-handle.ts, so that the page does not jump once it is drawn.
wp_print_inline_script_tag( "try{var w=parseInt(localStorage.getItem('wedocs-doc-list-width'),10);w&&document.currentScript.closest('.wedocs-docpage,.wp-block-column').style.setProperty('--doc-list','clamp(200px,'+w+'px,40%)')}catch(e){}" );
