<?php
/**
 * Plugin Name: BetterDocs stand-in for the migration tests
 * Text Domain: betterdocs
 *
 * @package WeDocs
 */

namespace WPDeveloper\BetterDocs;

/**
 * Its class is what tells weDocs that BetterDocs runs. The handler does what
 * the one of BetterDocs 4.9.5 does when a doc is saved outside its own edit screen.
 */
class Plugin {

	/**
	 * Empty the reading time of the doc, and put it into the lists of its categories.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return void
	 */
	public function save_docs( $post_id ) {
		update_post_meta( $post_id, '_betterdocs_est_reading_text', '' );

		foreach ( wp_get_post_terms( $post_id, 'doc_category', [ 'fields' => 'ids' ] ) as $term_id ) {
			$list = explode( ',', get_term_meta( $term_id, '_docs_order', true ) );

			if ( ! in_array( (string) $post_id, $list, true ) ) {
				update_term_meta( $term_id, '_docs_order', implode( ',', array_merge( [ $post_id ], $list ) ) );
			}
		}
	}
}
