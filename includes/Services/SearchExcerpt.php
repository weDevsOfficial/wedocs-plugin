<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\DocStore;

/**
 * The piece of a doc in which a search found its words, as plain text.
 *
 * @since WEDOCS_SINCE
 */
class SearchExcerpt {

    /**
     * How many letters it has, and how many of them stand before the first word.
     *
     * @var int
     */
    const LENGTH = 160;
    const BEFORE = 50;

    /**
     * Doc store.
     *
     * @var DocStore
     */
    private $docs;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocStore $docs Doc store.
     */
    public function __construct( DocStore $docs ) {
        $this->docs = $docs;
    }

    /**
     * Get the text around the first of the words, or the start of the doc while they are only in its title.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id Post ID of a doc the reader may read.
     * @param string $words  What was searched for.
     *
     * @return string Plain text, '' for a doc with a password, or below one.
     */
    public function around( int $doc_id, string $words ): string {
        foreach ( array_merge( [ $doc_id ], $this->docs->ancestor_ids( $doc_id ) ) as $id ) {
            // Not only while it is locked for this reader: a cache can keep the answer for the next one.
            if ( '' !== get_post_field( 'post_password', $id, 'raw' ) ) {
                return '';
            }
        }

        /**
         * Filters the piece of a doc that a search shows. Return '' to show none,
         * for example of a doc that a membership plugin closes.
         *
         * @since WEDOCS_SINCE
         *
         * @param string $excerpt Plain text.
         * @param int    $doc_id  Post ID.
         * @param string $words   What was searched for.
         */
        return (string) apply_filters( 'wedocs_search_excerpt', $this->cut( $this->text( $doc_id ), self::terms( $words ) ), $doc_id, $words );
    }

    /**
     * Get the words to look for, the longest first.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $words What was searched for.
     *
     * @return string[]
     */
    public static function terms( string $words ): array {
        $terms = array_filter(
            (array) preg_split( '/[\s"]+/u', $words, -1, PREG_SPLIT_NO_EMPTY ),
            // Bytes on purpose, as in Search::quick(): one Chinese letter can be a word.
            static fn( $term ) => strlen( $term ) > 1
        );

        usort( $terms, static fn( $one, $other ) => mb_strlen( $other ) <=> mb_strlen( $one ) );

        return $terms;
    }

    /**
     * Put the words of a search in a text into `<mark>`.
     *
     * @since WEDOCS_SINCE
     *
     * @param string $text  Plain text.
     * @param string $words What was searched for.
     *
     * @return string HTML. The text is escaped.
     */
    public static function mark( string $text, string $words ): string {
        $terms = self::terms( $words );
        $parts = $terms
            ? preg_split( '/(' . implode( '|', array_map( static fn( $term ) => preg_quote( $term, '/' ), $terms ) ) . ')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE )
            : false;

        if ( ! $parts ) {
            return esc_html( $text );
        }

        $html = '';

        foreach ( $parts as $index => $part ) {
            // Every second part is one of the words.
            $html .= $index % 2 ? '<mark class="wedocs-mark">' . esc_html( $part ) . '</mark>' : esc_html( $part );
        }

        return $html;
    }

    /**
     * Get the text of a doc without what only its page may show: shortcodes, and blocks that are not text.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return string
     */
    private function text( int $doc_id ): string {
        $html = strip_shortcodes( excerpt_remove_blocks( (string) get_post_field( 'post_content', $doc_id, 'raw' ) ) );
        // A space for each tag, or the last word of a line grows into the first of the next.
        $text = wp_strip_all_tags( str_replace( '<', ' <', $html ) );

        return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
    }

    /**
     * Cut the piece out of a text, at the ends of words.
     *
     * @since WEDOCS_SINCE
     *
     * @param string   $text  Text.
     * @param string[] $terms Words.
     *
     * @return string
     */
    private function cut( string $text, array $terms ): string {
        $places = array_filter( array_map( static fn( $term ) => mb_stripos( $text, $term ), $terms ), 'is_int' );
        $start  = $places ? max( 0, min( $places ) - self::BEFORE ) : 0;

        if ( $start ) {
            $space = mb_strpos( $text, ' ', $start );
            $start = false !== $space && $space < min( $places ) ? $space + 1 : $start;
        }

        $piece = mb_substr( $text, $start, self::LENGTH );
        $rest  = mb_strlen( $text ) > $start + self::LENGTH;

        if ( $rest ) {
            $space = mb_strrpos( $piece, ' ' );
            $piece = false !== $space && $space > self::BEFORE + 40 ? mb_substr( $piece, 0, $space ) : $piece;
        }

        return ( $start ? '… ' : '' ) . $piece . ( $rest ? '…' : '' );
    }
}
