<?php

namespace WeDevs\WeDocs\Services;

use WeDevs\WeDocs\Stores\DocListStore;

/**
 * What the single doc page, drawn by the PHP templates, shows around the text.
 *
 * @since WEDOCS_SINCE
 */
class SingleDoc {

    /**
     * Words a reader gets through in a minute.
     *
     * @var int
     */
    const WORDS_PER_MINUTE = 200;

    /**
     * The same for scripts that put no space between words, in characters.
     *
     * @var int
     */
    const CHARACTERS_PER_MINUTE = 500;

    /**
     * Doc list store.
     *
     * @var DocListStore
     */
    private $store;

    /**
     * Constructor.
     *
     * @since WEDOCS_SINCE
     *
     * @param DocListStore $store Doc list store.
     */
    public function __construct( DocListStore $store ) {
        $this->store = $store;
    }

    /**
     * Get the docs a reader can go to from the one that is open.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $open_id ID of the doc that is open, the one at the top of its tree.
     *
     * @return \WP_Post[] Without the open one, and without what the reader may not see.
     */
    public function other_docs( int $open_id ): array {
        $docs = $this->store->docs(
            [
                'parent'      => 0,
                'post_type'   => 'docs',
                'sort_column' => 'menu_order,post_title',
                'post_status' => current_user_can( 'read_private_docs' ) ? [ 'publish', 'private' ] : [ 'publish' ],
            ]
        );

        // Nothing is above these docs, so DocAccess would only add a query for each.
        return array_filter( $docs, fn( $doc ) => $doc->ID !== $open_id && ( 'publish' === $doc->post_status || current_user_can( 'read_post', $doc->ID ) ) );
    }

    /**
     * Get how long a doc takes to read.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post $doc Doc.
     *
     * @return int Minutes, at least 1. 0 while its password is asked for.
     */
    public function minutes( \WP_Post $doc ): int {
        if ( post_password_required( $doc ) ) {
            return 0;
        }

        $text       = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $doc->post_content ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $words      = preg_replace( '/[\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}]/u', ' ', $text, -1, $characters );
        $word_count = count( preg_split( '/\s+/u', (string) $words, -1, PREG_SPLIT_NO_EMPTY ) );

        return max( 1, (int) round( $word_count / self::WORDS_PER_MINUTE + $characters / self::CHARACTERS_PER_MINUTE ) );
    }

    /**
     * Get the word above the title: the first tag of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param \WP_Post $doc Doc.
     *
     * @return string '' without a tag.
     */
    public function label( \WP_Post $doc ): string {
        $tags = get_the_terms( $doc, 'doc_tag' );

        return is_array( $tags ) ? reset( $tags )->name : '';
    }
}
