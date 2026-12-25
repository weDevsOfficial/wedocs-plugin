<?php

namespace WeDevs\WeDocs\Frontend;

/**
 * The colours of the site frontend, from the ones the owner picked.
 *
 * A picked colour can be too light to read. Text then changes, not the pick:
 * on the colour it turns black, and as a text colour on white it gets darker
 * until it has a contrast of 4.5:1.
 *
 * @since WEDOCS_SINCE
 */
final class Colors {

    /**
     * Contrast WCAG 2.2 asks for between text and what is behind it.
     *
     * @var float
     */
    const READABLE = 4.5;

    /**
     * The colour of weDocs when nobody picked one. The stylesheet has the
     * tokens for it, a step darker, so nothing is printed.
     *
     * @var string
     */
    const DEFAULT_COLOR = '#3b82f6';

    /**
     * Get the CSS that sets the tokens.
     *
     * @since WEDOCS_SINCE
     *
     * @return string '' for the colours of the stylesheet.
     */
    public static function css(): string {
        $picked = wedocs_get_search_modal_active_colors();
        $fill   = self::parse( $picked['active_primary_color'] ?? '' );

        if ( ! $fill || self::hex( $fill ) === self::DEFAULT_COLOR ) {
            return '';
        }

        $white = [ 255, 255, 255 ];
        $text  = self::parse( $picked['active_font_color'] ?? '' );

        if ( ! $text || self::contrast( $text, $fill ) < self::READABLE ) {
            $text = self::contrast( $white, $fill ) >= self::READABLE ? $white : [ 0, 0, 0 ];
        }

        $tokens = [
            'primary'      => self::hex( $fill ),
            'primary-text' => self::hex( $text ),
        ] + self::tint( self::hex( $fill ) );

        $css = '';

        foreach ( $tokens as $name => $color ) {
            $css .= "--wedocs-fe-$name:$color;";
        }

        return ".wedocs-frontend{{$css}}";
    }

    /**
     * Get a light tint of a colour, and a shade of it that can be read on the
     * tint and on white.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $color Hex colour.
     *
     * @return array{soft: string, accent: string}|null Null when it is no hex colour.
     */
    public static function tint( $color ): ?array {
        $color = self::parse( $color );

        if ( ! $color ) {
            return null;
        }

        $soft = self::mix( [ 255, 255, 255 ], $color, 0.1 );

        return [
            'soft'   => self::hex( $soft ),
            'accent' => self::hex( self::darken( $color, $soft ) ),
        ];
    }

    /**
     * Make a colour darker until it can be read on a light one.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $color Colour.
     * @param int[] $on    Colour behind it.
     *
     * @return int[]
     */
    private static function darken( array $color, array $on ): array {
        for ( $share = 0; $share < 1; $share += 0.05 ) {
            $darker = self::mix( $color, [ 0, 0, 0 ], $share );

            if ( self::contrast( $darker, $on ) >= self::READABLE ) {
                return $darker;
            }
        }

        return [ 0, 0, 0 ];
    }

    /**
     * Read a hex colour of 3, 4, 6 or 8 digits. Transparency is ignored.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $hex Colour.
     *
     * @return int[]|null Red, green and blue; null when it is no hex colour.
     */
    private static function parse( $hex ): ?array {
        if ( ! is_string( $hex ) || ! preg_match( '/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', trim( $hex ), $match ) ) {
            return null;
        }

        $digits = $match[1];
        $pairs  = strlen( $digits ) < 6 ? array_map( fn( $digit ) => $digit . $digit, str_split( $digits ) ) : str_split( $digits, 2 );

        return array_map( 'hexdec', array_slice( $pairs, 0, 3 ) );
    }

    /**
     * Write a colour as hex.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $color Colour.
     *
     * @return string
     */
    private static function hex( array $color ): string {
        return vsprintf( '#%02x%02x%02x', $color );
    }

    /**
     * Mix a share of one colour into another.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $color Colour.
     * @param int[] $other Colour to mix in.
     * @param float $share Its share, 0 to 1.
     *
     * @return int[]
     */
    private static function mix( array $color, array $other, float $share ): array {
        return array_map( fn( $a, $b ) => (int) round( $a + ( $b - $a ) * $share ), $color, $other );
    }

    /**
     * Get the contrast of two colours, as WCAG defines it.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $one Colour.
     * @param int[] $two Colour.
     *
     * @return float 1 to 21.
     */
    private static function contrast( array $one, array $two ): float {
        $light = array_map(
            static function ( $color ) {
                $channels = array_map(
                    static function ( $value ) {
                        $value /= 255;

                        return $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
                    },
                    $color
                );

                return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
            },
            [ $one, $two ]
        );

        return ( max( $light ) + 0.05 ) / ( min( $light ) + 0.05 );
    }
}
