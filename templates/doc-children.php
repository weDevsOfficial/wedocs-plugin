<?php
/**
 * What is below a doc: a row for each section or article, with what is further
 * below folded into it.
 */

use WeDevs\WeDocs\Frontend\Kit;
use WeDevs\WeDocs\Services\SingleDoc;

$wedocs_rows = wedocs_get_container()->get( SingleDoc::class )->rows( get_the_ID() );

if ( ! $wedocs_rows ) {
    return;
}
?>
<div class="article-child well" data-testid="wedocs-doc-children">
    <h3><?php esc_html_e( 'Articles', 'wedocs' ); ?></h3>
    <ul class="wedocs-docpage__rows">
        <?php
        foreach ( $wedocs_rows as $wedocs_row ) {
            $wedocs_id = $wedocs_row['doc']->ID;
            /* translators: %d: ID of a doc without a title. */
            $wedocs_title = '' === $wedocs_row['doc']->post_title ? sprintf( __( '#%d (no title)', 'wedocs' ), $wedocs_id ) : apply_filters( 'the_title', $wedocs_row['doc']->post_title, $wedocs_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a filter of WordPress.
            ?>
            <li class="wedocs-docpage__row page_item page-item-<?php echo esc_attr( $wedocs_id ); ?>" data-testid="wedocs-doc-child-<?php echo esc_attr( $wedocs_id ); ?>">
                <?php if ( $wedocs_row['icon'] ) { ?>
                    <span class="wedocs-docpage__row-icon wedocs-hide-print"><?php echo Kit::drawing( $wedocs_row['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Html escapes every value. ?></span>
                <?php } ?>
                <div class="wedocs-docpage__row-about">
                    <a class="wedocs-docpage__row-link" href="<?php echo esc_url( get_permalink( $wedocs_id ) ); ?>"><?php echo wp_kses_post( $wedocs_title ); ?></a>
                    <?php if ( '' !== $wedocs_row['text'] ) { ?>
                        <p class="wedocs-docpage__row-text"><?php echo esc_html( $wedocs_row['text'] ); ?></p>
                    <?php } ?>
                    <?php
                    if ( $wedocs_row['below'] ) {
                        $wedocs_count = count( $wedocs_row['below'] );
                        /* translators: %s: number of articles. */
                        $wedocs_label = sprintf( _n( '%s article', '%s articles', $wedocs_count, 'wedocs' ), number_format_i18n( $wedocs_count ) );
                        ?>
                        <details class="wedocs-docpage__row-more" data-testid="wedocs-doc-child-more-<?php echo esc_attr( $wedocs_id ); ?>">
                            <summary aria-label="<?php echo esc_attr( $wedocs_label . ': ' . wp_strip_all_tags( $wedocs_title ) ); ?>"><?php echo esc_html( $wedocs_label ); ?></summary>
                            <ul>
                                <?php
                                // The list WordPress draws, with its classes and filters.
                                echo walk_page_tree( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- as wp_list_pages().
                                    $wedocs_row['below'],
                                    0,
                                    0,
                                    [
                                        'link_before'  => '',
                                        'link_after'   => '',
                                        'item_spacing' => 'discard',
                                    ]
                                );
                                ?>
                            </ul>
                        </details>
                    <?php } ?>
                </div>
            </li>
        <?php } ?>
    </ul>
</div>
