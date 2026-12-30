<?php
/**
 * Draw the block "weDocs AI Document Actions" with the marks of ChatGPT and Claude.
 *
 * The icons are part of what each page has saved. They are changed here, so the
 * blocks that are on a page already get the new ones too.
 *
 * @since WEDOCS_SINCE
 *
 * @var string $content    Saved HTML of the block.
 * @var array  $attributes Attributes of the block.
 */

defined( 'ABSPATH' ) || exit;

static $marks = null;

if ( null === $marks ) {
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of weDocs.
    $marks = (array) json_decode( (string) file_get_contents( WEDOCS_PATH . '/includes/Frontend/brand-marks.json' ), true );
}

// Not saved with the others: a block without it would no longer be valid in the editor.
if ( ! empty( $attributes['showGemini'] ) ) {
    $button  = \WeDevs\WeDocs\Frontend\Html::el(
        'button',
        [
            'class'       => 'doc-action-button style-' . ( $attributes['buttonStyle'] ?? 'outlined' ) . ' size-' . ( $attributes['buttonSize'] ?? 'medium' ),
            'style'       => preg_match( '#<button[^>]* style="([^"]*)"#', $content, $found ) ? html_entity_decode( $found[1], ENT_QUOTES ) : null,
            'data-action' => 'open-gemini',
            'data-copied' => __( 'Copied. Paste it in Gemini.', 'wedocs' ),
        ],
        \WeDevs\WeDocs\Frontend\Html::el( 'svg' ),
        \WeDevs\WeDocs\Frontend\Html::el( 'span', [], __( 'Open in Gemini', 'wedocs' ) )
    );
    $content = (string) preg_replace_callback( '#</div>\s*</div>\s*$#', static fn( $end ) => $button . $end[0], $content );
}

foreach ( $marks as $action => $mark ) {
    $svg     = \WeDevs\WeDocs\Frontend\Html::el(
        'svg',
        [
            'width'       => '20',
            'height'      => '20',
            'viewBox'     => '0 0 24 24',
            'aria-hidden' => 'true',
        ],
        \WeDevs\WeDocs\Frontend\Html::el(
            'path',
            [
                'fill' => $mark['fill'],
                'd'    => $mark['path'],
            ]
        )
    );
    $content = (string) preg_replace( '#(data-action="' . preg_quote( $action, '#' ) . '"[^>]*>\s*)<svg.*?</svg>#s', '${1}' . $svg, $content );
}

echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the saved block, as WordPress prints it.
