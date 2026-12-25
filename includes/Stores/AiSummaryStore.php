<?php

namespace WeDevs\WeDocs\Stores;

/**
 * Reads and writes the AI summary of a doc, and reads the text it is made from.
 *
 * It asks no permission.
 *
 * @since WEDOCS_SINCE
 */
class AiSummaryStore {

    /**
     * Meta key of the summary.
     *
     * @var string
     */
    const META = '_wedocs_ai_summary';

    /**
     * Get the summary of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return string Empty when there is none.
     */
    public function find( int $doc_id ): string {
        return (string) get_post_meta( $doc_id, self::META, true );
    }

    /**
     * Save the summary of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int    $doc_id  Post ID.
     * @param string $summary Summary, safe to print as HTML.
     *
     * @return bool Whether it is stored now.
     */
    public function save( int $doc_id, string $summary ): bool {
        // False also means that nothing changed.
        return update_post_meta( $doc_id, self::META, wp_slash( $summary ) ) || $this->find( $doc_id ) === $summary;
    }

    /**
     * Delete the summary of a doc.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return void
     */
    public function delete( int $doc_id ): void {
        delete_post_meta( $doc_id, self::META );
    }

    /**
     * Get the title and the whole content of a doc, for the AI provider only.
     *
     * @since WEDOCS_SINCE
     *
     * @param int $doc_id Post ID.
     *
     * @return array{title: string, content: string}
     */
    public function source( int $doc_id ): array {
        $post = get_post( $doc_id );

        return [
            'title'   => $post->post_title,
            'content' => $post->post_content,
        ];
    }
}
