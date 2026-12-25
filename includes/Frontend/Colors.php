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
     * What stands in for that colour where text is on it, or where it is text.
     *
     * @var string
     */
    const READABLE_DEFAULT = '#2563eb';

    /**
     * Get the CSS that sets the tokens.
     *
     * @since WEDOCS_SINCE
     *
     * @return string '' for the colours of the stylesheet.
     */
    public static function css(): string {
        $picked = wedocs_get_search_modal_active_colors();

        return self::rule( self::tokens( $picked['active_primary_color'] ?? '', $picked['active_font_color'] ?? '' ) );
    }

    /**
     * Get the CSS that sets the tokens of the single doc page.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $picked {
     *     Colours as hex, with or without transparency.
     *
     *     @type string $active_text     Links, buttons and the other active parts.
     *     @type string $active_nav_bg   Behind the open article in the list of docs.
     *     @type string $active_nav_text Text of that article.
     * }
     *
     * @return string '' for the colours of the stylesheet.
     */
    public static function single_doc_css( array $picked ): string {
        $tokens = self::tokens( $picked['active_text'] ?? '' );
        $white  = [ 255, 255, 255 ];
        $fill   = self::parse( $picked['active_nav_bg'] ?? '' );
        $behind = $white;

        if ( $fill && self::opacity( $picked['active_nav_bg'] ) > 0 ) {
            $behind           = self::mix( $white, self::readable_default( $fill ), self::opacity( $picked['active_nav_bg'] ) );
            $tokens['nav-bg'] = $behind;
        }

        $text = self::parse( $picked['active_nav_text'] ?? '' );

        // Without a background, the same pick as for the links is the same colour as the links.
        if ( $text && ( $behind !== $white || self::parse( $picked['active_text'] ?? '' ) !== $text ) ) {
            $text = self::readable_default( $text );

            if ( self::contrast( $text, $behind ) < self::READABLE ) {
                $text = $behind === $white ? self::darken( $text, $white ) : self::text_on( $behind );
            }

            $tokens['nav-text'] = $text;
        }

        return self::rule( $tokens );
    }

    /**
     * Get the colour the theme gives its buttons, else the main one of its palette.
     *
     * shortcut: reads only what WordPress knows about the theme, as hex. For a
     * theme that keeps its colours elsewhere there is the filter.
     *
     * @since WEDOCS_SINCE
     *
     * @return string As `#rrggbb`, '' when the theme has none that can be read.
     */
    public static function of_theme(): string {
        $styles  = wp_get_global_styles( [ 'elements', 'button', 'color' ], [ 'transforms' => [ 'resolve-variables' ] ] );
        $button  = is_array( $styles ) ? ( $styles['background'] ?? '' ) : '';
        $palette = wp_get_global_settings( [ 'color', 'palette', 'theme' ] );
        $palette = is_array( $palette ) ? array_column( $palette, 'color', 'slug' ) : [];
        $found   = '';

        // WordPress gives the buttons of a theme without a colour this one.
        $colors = '#32373c' === $button ? [] : [ $button ];

        foreach ( [ 'primary', 'accent', 'accent-1', 'brand' ] as $slug ) {
            $colors[] = $palette[ $slug ] ?? '';
        }

        foreach ( $colors as $color ) {
            $solid = self::solid( $color );

            // A white button cannot be seen on a white page.
            if ( $solid && self::contrast( $solid, [ 255, 255, 255 ] ) >= 1.25 ) {
                $found = self::hex( $solid );
                break;
            }
        }

        /**
         * Filters the colour the docs take from the theme.
         *
         * @since WEDOCS_SINCE
         *
         * @param string $color Colour as hex, '' when the theme has none that can be read.
         */
        $solid = self::solid( apply_filters( 'wedocs_theme_color', $found ) );

        return $solid ? self::hex( $solid ) : '';
    }

    /**
     * Read a colour as it looks on a white page.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $color Hex colour.
     *
     * @return int[]|null Null when it is no hex colour.
     */
    private static function solid( $color ): ?array {
        $parsed = self::parse( $color );

        return $parsed ? self::mix( [ 255, 255, 255 ], $parsed, self::opacity( $color ) ) : null;
    }

    /**
     * Get the tokens that follow from one colour.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $picked Colour.
     * @param mixed $on_it  Colour picked for text on it, '' for none.
     *
     * @return array<string, int[]> Empty for the colours of the stylesheet.
     */
    private static function tokens( $picked, $on_it = '' ): array {
        $fill = self::parse( $picked );

        if ( ! $fill || self::hex( $fill ) === self::DEFAULT_COLOR ) {
            return [];
        }

        $text = self::parse( $on_it );

        if ( ! $text || self::contrast( $text, $fill ) < self::READABLE ) {
            $text = self::text_on( $fill );
        }

        return [
            'primary'      => $fill,
            'primary-text' => $text,
        ] + self::shades( $fill );
    }

    /**
     * Write tokens as CSS.
     *
     * @since WEDOCS_SINCE
     *
     * @param array<string, int[]> $tokens Colours by the name of their token.
     *
     * @return string
     */
    private static function rule( array $tokens ): string {
        $css = '';

        foreach ( $tokens as $name => $color ) {
            $css .= "--wedocs-fe-$name:" . self::hex( $color ) . ';';
        }

        return $css ? ".wedocs-frontend{{$css}}" : '';
    }

    /**
     * Get the colour for text on another one.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $color Hex colour.
     *
     * @return string White or black, whichever can be read.
     */
    public static function readable_on( string $color ): string {
        return self::hex( self::text_on( self::parse( $color ) ?? [ 255, 255, 255 ] ) );
    }

    /**
     * Get white or black, whichever can be read on a colour.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $color Colour.
     *
     * @return int[]
     */
    private static function text_on( array $color ): array {
        return self::contrast( [ 255, 255, 255 ], $color ) >= self::READABLE ? [ 255, 255, 255 ] : [ 0, 0, 0 ];
    }

    /**
     * Take the darker partner of the default colour, and any other colour as it is.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $color Colour.
     *
     * @return int[]
     */
    private static function readable_default( array $color ): array {
        return self::hex( $color ) === self::DEFAULT_COLOR ? self::parse( self::READABLE_DEFAULT ) : $color;
    }

    /**
     * Get how solid a hex colour is.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $hex Colour that parse() can read.
     *
     * @return float 0 for see-through, 1 for solid.
     */
    private static function opacity( string $hex ): float {
        $hex = trim( $hex );

        if ( 5 === strlen( $hex ) ) {
            return hexdec( $hex[4] ) / 15;
        }

        return 9 === strlen( $hex ) ? hexdec( substr( $hex, 7 ) ) / 255 : 1.0;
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

        return $color ? array_map( [ self::class, 'hex' ], self::shades( $color ) ) : null;
    }

    /**
     * The same as tint(), as colours.
     *
     * @since WEDOCS_SINCE
     *
     * @param int[] $color Colour.
     *
     * @return array<string, int[]>
     */
    private static function shades( array $color ): array {
        $soft = self::mix( [ 255, 255, 255 ], $color, 0.1 );

        return [
            'soft'   => $soft,
            'accent' => self::darken( $color, $soft ),
        ];
    }

    /**
     * Make a pair of picked colours readable, for a part with colours of its own.
     *
     * The colour behind gets a little darker when that is enough, so that the
     * pick stays recognisable. Otherwise the text turns white or black.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $fill   Colour behind the text.
     * @param string $text   Colour of the text.
     * @param string $behind Colour behind the fill, which shows when that is see-through.
     *
     * @return array{0: string, 1: string} Fill and text as `#rrggbb`.
     */
    public static function readable_pair( string $fill, string $text, string $behind = '#ffffff' ): array {
        $fill = self::flat( $fill, self::parse( $behind ) ?? [ 255, 255, 255 ] );
        $text = self::flat( $text, $fill );

        for ( $share = 0; $share <= 0.25; $share += 0.05 ) {
            $darker = self::mix( $fill, [ 0, 0, 0 ], $share );

            if ( self::contrast( $text, $darker ) >= self::READABLE ) {
                return [ self::hex( $darker ), self::hex( $text ) ];
            }
        }

        $white = [ 255, 255, 255 ];

        return [ self::hex( $fill ), self::hex( self::contrast( $white, $fill ) >= self::READABLE ? $white : [ 0, 0, 0 ] ) ];
    }

    /**
     * Get what a colour looks like on another one.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $color  Hex colour, see-through with 8 digits.
     * @param int[]  $behind Colour behind it.
     *
     * @return int[]
     */
    private static function flat( string $color, array $behind ): array {
        $alpha = 9 === strlen( $color ) ? hexdec( substr( $color, 7 ) ) / 255 : 1;

        return self::mix( $behind, self::parse( $color ) ?? $behind, $alpha );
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
