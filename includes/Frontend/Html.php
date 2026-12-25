<?php

namespace WeDevs\WeDocs\Frontend;

/**
 * An HTML element, built like createElement() of React.
 *
 * A part is drawn twice, here and in src/frontend, and React only takes the
 * first drawing over when both have the same elements and the same text, with
 * no white space between the elements. A template file cannot promise that.
 *
 * A string among the children is plain text and gets escaped, so markup only
 * comes from another Html object, or from raw(), which says so.
 *
 * @since WEDOCS_SINCE
 */
final class Html {

    /**
     * Elements without children.
     *
     * @var string[]
     */
    const VOID_TAGS = [ 'img', 'input', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse' ];

    /**
     * Attributes that hold an address.
     *
     * @var string[]
     */
    const URL_ATTRIBUTES = [ 'href', 'src', 'action' ];

    /**
     * Escaped markup.
     *
     * @var string
     */
    private $markup;

    /**
     * Private: use el() or raw().
     *
     * @param string $markup Escaped markup.
     */
    private function __construct( string $markup ) {
        $this->markup = $markup;
    }

    /**
     * Build an element.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $tag         Tag, never from data.
     * @param array  $attributes  Values by name, names never from data. True prints the bare name;
     *                            null and false leave the attribute out.
     * @param mixed  ...$children Text, Html, lists of them, or null and false for nothing.
     *
     * @return Html
     */
    public static function el( string $tag, array $attributes = [], ...$children ): Html {
        $markup = "<$tag";

        foreach ( $attributes as $name => $value ) {
            if ( null === $value || false === $value ) {
                continue;
            }

            if ( true === $value ) {
                $markup .= " $name";
                continue;
            }

            $markup .= " $name=\"" . ( in_array( $name, self::URL_ATTRIBUTES, true ) ? esc_url( $value ) : self::escape( $value ) ) . '"';
        }

        if ( in_array( $tag, self::VOID_TAGS, true ) ) {
            return new self( $markup . ' />' );
        }

        return new self( $markup . '>' . self::join( $children ) . "</$tag>" );
    }

    /**
     * Take markup as it is.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $markup Markup that is safe to print.
     *
     * @return Html
     */
    public static function raw( string $markup ): Html {
        return new self( $markup );
    }

    /**
     * Get the markup.
     *
     * @since WEDOCS_SINCE
     *
     * @return string
     */
    public function __toString(): string {
        return $this->markup;
    }

    /**
     * Turn a title or a label into the text a reader sees.
     *
     * WordPress stores some characters as entities, and a block theme turns the
     * quotes of the whole page into typographic ones. Both happen here, so that
     * React gets the very text that is in the page.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $text  Text as it is stored.
     * @param int    $limit Most characters to keep, 0 for all.
     *
     * @return string Plain text, not markup.
     */
    public static function plain( string $text, int $limit = 0 ): string {
        $text = trim( html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

        if ( $limit ) {
            $text = wedocs_apply_short_content( $text, $limit );
        }

        return html_entity_decode( wptexturize( htmlspecialchars( $text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    }

    /**
     * Join the children of an element.
     *
     * @since WEDOCS_SINCE
     *
     * @param array $children Children.
     *
     * @return string
     */
    private static function join( array $children ): string {
        $markup = '';

        foreach ( $children as $child ) {
            if ( is_array( $child ) ) {
                $markup .= self::join( $child );
            } elseif ( $child instanceof self ) {
                $markup .= $child->markup;
            } elseif ( null !== $child && false !== $child ) {
                $markup .= self::escape( $child );
            }
        }

        return $markup;
    }

    /**
     * Escape plain text for an element or an attribute.
     *
     * Not esc_html(): it leaves an entity alone, and a title that shows `&lt;`
     * would come out as `<`.
     *
     * @since WEDOCS_SINCE
     *
     * @param mixed $text Text.
     *
     * @return string
     */
    private static function escape( $text ): string {
        return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
    }
}
