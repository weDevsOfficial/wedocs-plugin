<?php

namespace WeDevs\WeDocs\Frontend;

/**
 * Writes the HTML of a doc as Markdown: headings, lists, links, code and tables.
 *
 * The button "Copy page" of weDocs Pro does the same in the browser.
 *
 * @since WEDOCS_SINCE
 */
final class Markdown {

    /**
     * Elements that are no part of the text.
     *
     * @var string[]
     */
    const SKIP_TAGS = [ 'script', 'style', 'noscript', 'template', 'button', 'form', 'iframe', 'svg' ];

    /**
     * The same by their class.
     *
     * @var string[]
     */
    const SKIP_CLASSES = [ 'anchorjs-link', 'wedocs-glossary__tooltip', 'article-child', 'tags-links', 'page-links', 'screen-reader-text' ];

    /**
     * Elements that stand below each other.
     *
     * @var string[]
     */
    const BLOCKS = [ 'address', 'article', 'blockquote', 'details', 'div', 'dl', 'dt', 'dd', 'figure', 'figcaption', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'li', 'ol', 'p', 'pre', 'section', 'summary', 'table', 'ul' ];

    /**
     * Address that links without a host start from.
     *
     * @var string
     */
    private $base;

    /**
     * Constructor.
     *
     * @param string $base Address of the page.
     */
    private function __construct( string $base ) {
        $this->base = $base;
    }

    /**
     * Write HTML as Markdown.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $html HTML.
     * @param string $base Address of its page, for links without a host.
     *
     * @return string
     */
    public static function from_html( string $html, string $base ): string {
        if ( '' === trim( $html ) ) {
            return '';
        }

        // An extension that a server can be without.
        if ( ! class_exists( \DOMDocument::class ) ) {
            return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
        }

        $page   = new \DOMDocument();
        $before = libxml_use_internal_errors( true );
        $page->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $before );

        $body = $page->getElementsByTagName( 'body' )->item( 0 );

        return $body ? ( new self( $base ) )->blocks( $body ) : '';
    }

    /**
     * Write text as a link.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $text Text, plain.
     * @param string $url  Address.
     *
     * @return string
     */
    public static function link( string $text, string $url ): string {
        return '[' . addcslashes( trim( (string) preg_replace( '/\s+/u', ' ', $text ) ), '[]\\' ) . '](' . self::address( $url ) . ')';
    }

    /**
     * Get an address that ends where the Markdown says it does.
     *
     * @param string $url Address.
     *
     * @return string
     */
    private static function address( string $url ): string {
        return str_replace( [ '(', ')', ' ' ], [ '%28', '%29', '%20' ], esc_url_raw( $url ) );
    }

    /**
     * Whether an element is no part of the text.
     *
     * @param \DOMElement $node Element.
     *
     * @return bool
     */
    private function is_skipped( \DOMElement $node ): bool {
        return in_array( $node->nodeName, self::SKIP_TAGS, true ) // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
            || $node->hasAttribute( 'hidden' )
            || array_intersect( self::SKIP_CLASSES, preg_split( '/\s+/', $node->getAttribute( 'class' ) ) );
    }

    /**
     * Whether an element stands below what is before it, or holds one that does.
     *
     * @param \DOMElement $node Element.
     *
     * @return bool
     */
    private function is_block( \DOMElement $node ): bool {
        if ( in_array( $node->nodeName, self::BLOCKS, true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
            return true;
        }

        foreach ( $this->elements( $node ) as $child ) {
            if ( $this->is_block( $child ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the elements directly in another one.
     *
     * @param \DOMNode $node Element.
     *
     * @return \DOMElement[]
     */
    private function elements( \DOMNode $node ): array {
        return array_filter( iterator_to_array( $node->childNodes, false ), static fn( $child ) => $child instanceof \DOMElement ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
    }

    /**
     * Write what is in an element as one run of words.
     *
     * @param \DOMNode $node Element.
     *
     * @return string
     */
    private function words( \DOMNode $node ): string {
        return implode( '', array_map( [ $this, 'word' ], iterator_to_array( $node->childNodes, false ) ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
    }

    /**
     * Write a text or an element that stands in a line.
     *
     * @param \DOMNode $node Text or element.
     *
     * @return string
     */
    private function word( \DOMNode $node ): string {
        if ( ! $node instanceof \DOMElement ) {
            return $node instanceof \DOMText ? (string) preg_replace( '/\s+/u', ' ', $node->textContent ) : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
        }

        if ( $this->is_skipped( $node ) ) {
            return '';
        }

        $text = $this->words( $node );
        $url  = static fn( $given, $base ) => self::address( \WP_Http::make_absolute_url( $given, $base ) );

        switch ( $node->nodeName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
            case 'br':
                return "\n";
            case 'strong':
            case 'b':
                return $this->around( $text, '**' );
            case 'em':
            case 'i':
                return $this->around( $text, '*' );
            case 'code':
            case 'kbd':
                return $this->around( $text, '`' );
            case 'a':
                $href = $node->getAttribute( 'href' );
                $href = '' === $href ? '' : $url( $href, $this->base );

                return '' !== trim( $text ) && '' !== $href ? '[' . trim( $text ) . "]($href)" : $text;
            case 'img':
                return sprintf( '![%s](%s)', addcslashes( $node->getAttribute( 'alt' ), '[]\\' ), $url( $node->getAttribute( 'src' ), $this->base ) );
            default:
                return $text;
        }
    }

    /**
     * Put a mark on both sides of the words, inside the spaces around them.
     *
     * @param string $text Words.
     * @param string $mark Mark.
     *
     * @return string
     */
    private function around( string $text, string $mark ): string {
        $words = trim( $text );

        return '' === $words ? $text : str_replace( $words, $mark . $words . $mark, $text );
    }

    /**
     * Write what is in an element, one part below the other. Words between them make a part, too.
     *
     * @param \DOMNode $node    Element.
     * @param string   $between What stands between two parts.
     *
     * @return string
     */
    private function blocks( \DOMNode $node, string $between = "\n\n" ): string {
        $parts = [];
        $words = '';

        foreach ( $node->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
            if ( ! $child instanceof \DOMElement || ! $this->is_block( $child ) ) {
                $words .= $this->word( $child );
                continue;
            }

            $parts[] = $words;
            $parts[] = $this->block( $child );
            $words   = '';
        }

        $parts[] = $words;
        $parts   = array_map( static fn( $part ) => trim( (string) preg_replace( '/ *\n(?! )/', "\n", $part ), " \n" ), $parts );

        return implode( $between, array_filter( $parts, 'strlen' ) );
    }

    /**
     * Write an element that stands below what is before it.
     *
     * @param \DOMElement $node Element.
     *
     * @return string
     */
    private function block( \DOMElement $node ): string {
        if ( $this->is_skipped( $node ) ) {
            return '';
        }

        $name = $node->nodeName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.

        if ( preg_match( '/^h([1-6])$/', $name, $level ) ) {
            $title = trim( str_replace( "\n", ' ', $this->words( $node ) ) );

            return '' === $title ? '' : str_repeat( '#', (int) $level[1] ) . " $title";
        }

        switch ( $name ) {
            case 'ul':
            case 'ol':
                return $this->items( $node );
            case 'pre':
                return "```\n" . rtrim( $node->textContent, "\n" ) . "\n```"; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
            case 'blockquote':
                return '> ' . str_replace( "\n", "\n> ", $this->blocks( $node ) );
            case 'table':
                return $this->table( $node );
            case 'hr':
                return '---';
            default:
                return $this->blocks( $node );
        }
    }

    /**
     * Write a list.
     *
     * @param \DOMElement $node List.
     *
     * @return string
     */
    private function items( \DOMElement $node ): string {
        $ordered = 'ol' === $node->nodeName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
        $number  = $node->hasAttribute( 'start' ) ? (int) $node->getAttribute( 'start' ) : 1;
        $items   = [];

        foreach ( $this->elements( $node ) as $item ) {
            if ( 'li' === $item->nodeName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- of PHP.
                $mark    = $ordered ? ( $number++ ) . '. ' : '- ';
                $items[] = $mark . preg_replace( '/\n(?=[^\n])/', "\n" . str_repeat( ' ', strlen( $mark ) ), $this->blocks( $item, "\n" ) );
            }
        }

        return implode( "\n", $items );
    }

    /**
     * Write a table.
     *
     * @param \DOMElement $node Table.
     *
     * @return string
     */
    private function table( \DOMElement $node ): string {
        $rows = [];

        foreach ( $node->getElementsByTagName( 'tr' ) as $row ) {
            $cells = array_map(
                fn( $cell ) => str_replace( '|', '\|', trim( (string) preg_replace( '/\s*\n\s*/', ' ', $this->words( $cell ) ) ) ),
                $this->elements( $row )
            );

            $rows[] = '| ' . implode( ' | ', $cells ) . ' |';

            if ( 1 === count( $rows ) ) {
                $rows[] = '|' . str_repeat( ' --- |', count( $cells ) );
            }
        }

        return implode( "\n", $rows );
    }
}
