<?php
/**
 * Base test case for the FAQ routes of wedocs/v1.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/class-wedocs-engagement-testcase.php';

/**
 * Groups and questions, and what is stored about them.
 */
abstract class WeDocs_Faq_TestCase extends WeDocs_Engagement_TestCase {

	/**
	 * Create a group.
	 *
	 * @param string $name  Name.
	 * @param int    $order Position.
	 * @param array  $meta  More term meta.
	 *
	 * @return int Term ID.
	 */
	protected function make_group( $name, $order = 0, $meta = [] ) {
		$id = wp_insert_term( $name, 'wedocs_faq_group' )['term_id'];

		foreach ( [ 'order' => $order ] + $meta as $key => $value ) {
			update_term_meta( $id, $key, $value );
		}

		return $id;
	}

	/**
	 * Create a question.
	 *
	 * @param string    $question Question.
	 * @param int|int[] $groups   Term IDs.
	 * @param int       $order    Position.
	 * @param array     $args     More post fields.
	 *
	 * @return int Post ID.
	 */
	protected function make_faq( $question, $groups, $order = 0, $args = [] ) {
		$id = self::factory()->post->create(
			$args + [
				'post_type'    => 'wedocs_faq',
				'post_title'   => $question,
				'post_content' => "<p>$question answered</p>",
				'menu_order'   => $order,
			]
		);

		wp_set_object_terms( $id, (array) $groups, 'wedocs_faq_group' );

		return $id;
	}

	/**
	 * What is stored about a question, without its ID and dates, so that twins compare.
	 *
	 * @param int $id Post ID.
	 *
	 * @return array|null
	 */
	protected function stored_faq( $id ) {
		$post = get_post( $id );

		return $post ? [
			'title'   => $post->post_title,
			'content' => $post->post_content,
			'status'  => $post->post_status,
			'order'   => $post->menu_order,
			'author'  => (int) $post->post_author,
			'groups'  => wp_get_object_terms( $id, 'wedocs_faq_group', [ 'fields' => 'names' ] ),
			'open'    => (bool) get_post_meta( $id, '_faq_open_by_default', true ),
		] : null;
	}

	/**
	 * What is stored about a group, without its ID.
	 *
	 * @param int $id Term ID.
	 *
	 * @return array|null
	 */
	protected function stored_group( $id ) {
		$term = get_term( $id, 'wedocs_faq_group' );

		return $term instanceof WP_Term ? [
			'name'   => $term->name,
			'icon'   => (int) get_term_meta( $id, 'icon', true ),
			'order'  => (int) get_term_meta( $id, 'order', true ),
			'status' => (bool) get_term_meta( $id, 'status', true ),
		] : null;
	}

	/**
	 * Every question, group and value of them, to tell whether a request changed anything.
	 *
	 * @return array
	 */
	protected function stored() {
		global $wpdb;

		return [
			$wpdb->get_results( "SELECT ID, post_title, post_content, post_status, menu_order, post_modified FROM {$wpdb->posts} ORDER BY ID", ARRAY_A ),
			$wpdb->get_results( "SELECT * FROM {$wpdb->postmeta} ORDER BY meta_id", ARRAY_A ),
			$wpdb->get_results( "SELECT * FROM {$wpdb->terms} ORDER BY term_id", ARRAY_A ),
			$wpdb->get_results( "SELECT * FROM {$wpdb->termmeta} ORDER BY meta_id", ARRAY_A ),
			$wpdb->get_results( "SELECT * FROM {$wpdb->term_relationships} ORDER BY object_id, term_taxonomy_id", ARRAY_A ),
		];
	}

	/**
	 * The questions of each group as the board lists them.
	 *
	 * @param array $params Parameters.
	 *
	 * @return array Name of the group => questions.
	 */
	protected function board( $params = [] ) {
		$response = $this->rest( 'GET', '/wedocs/v1/faq-groups', $params );

		$this->assertSame( 200, $response->get_status() );

		$board = [];

		foreach ( $response->get_data() as $group ) {
			$board[ $group['name'] ] = wp_list_pluck( $group['questions'], 'question' );
		}

		return $board;
	}

	/**
	 * Create a picture in the media library, without a file.
	 *
	 * @param string $mime Mime type.
	 *
	 * @return int Post ID.
	 */
	protected function make_attachment( $mime = 'image/png' ) {
		$id = self::factory()->attachment->create( [ 'post_mime_type' => $mime ] );

		update_post_meta( $id, '_wp_attached_file', 'icon.png' );

		return $id;
	}
}
