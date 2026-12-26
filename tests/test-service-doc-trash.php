<?php
/**
 * The trash rules: sections and articles share the fate of their doc.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-docs-api-testcase.php';

use WeDevs\WeDocs\Services\DocTrash;

/**
 * On the hooks of WordPress, whatever trashes, restores or deletes the doc.
 */
class WeDocs_Service_Doc_Trash_Test extends WeDocs_Docs_Api_TestCase {

	public function test_the_rules_hang_on_the_hooks_of_wordpress() {
		$service = wedocs_get_container()->get( DocTrash::class );

		$this->assertSame( 10, has_action( 'wp_trash_post', [ $service, 'trash_descendants' ] ) );
		$this->assertSame( 10, has_action( 'untrashed_post', [ $service, 'untrash_descendants' ] ) );
		$this->assertSame( 10, has_filter( 'wp_untrash_post_status', [ $service, 'keep_previous_status' ] ) );
		$this->assertSame( 10, has_action( 'before_delete_post', [ $service, 'delete_descendants' ] ) );
	}

	/**
	 * A branch goes to Trash marked, and comes back with its statuses and slugs.
	 */
	public function test_a_branch_is_trashed_and_restored() {
		$this->act_as( 'editor' );

		$ids   = $this->make_branch( 'DOC' );
		$ids[] = $this->make_doc( 'NO_SLUG', 'pending', $ids[1], [ 'post_title' => 'Waiting for review' ] );
		$was   = $this->statuses( $ids );
		$slugs = array_map( [ $this, 'slug' ], $ids );

		// A draft and a pending doc have no slug yet; coming back gives them one without "__trashed".
		$this->assertSame( [ '', '' ], [ $slugs[2], $slugs[5] ] );

		wp_trash_post( $ids[0] );

		$this->assertSame( array_fill( 0, 6, 'trash' ), $this->statuses( $ids ) );
		$this->assertSame( '', get_post_meta( $ids[0], '_wedocs_trashed_with', true ) );

		foreach ( array_slice( $ids, 1 ) as $id ) {
			$this->assertSame( (string) $ids[0], get_post_meta( $id, '_wedocs_trashed_with', true ) );
		}

		wp_untrash_post( $ids[0] );

		$this->assertSame( $was, $this->statuses( $ids ) );
		$this->assertSame( array_replace( $slugs, [ 2 => 'doc_s2-title', 5 => 'waiting-for-review' ] ), array_map( [ $this, 'slug' ], $ids ) );

		foreach ( $ids as $id ) {
			$this->assertSame( '', get_post_meta( $id, '_wedocs_trashed_with', true ) );
		}
	}

	/**
	 * Slug of a doc.
	 *
	 * @param int $id Post ID.
	 *
	 * @return string
	 */
	public function slug( $id ) {
		return get_post( $id )->post_name;
	}

	/**
	 * What was trashed first stays with what it was trashed with.
	 */
	public function test_content_trashed_before_keeps_its_own_mark() {
		$ids = $this->make_branch( 'DOC' );

		wp_trash_post( $ids[1] );
		wp_trash_post( $ids[0] );
		wp_untrash_post( $ids[0] );

		// Section 1 with its two articles was trashed by itself.
		$this->assertSame( [ 'publish', 'trash', 'draft', 'trash', 'trash' ], $this->statuses( $ids ) );
		$this->assertSame( (string) $ids[1], get_post_meta( $ids[3], '_wedocs_trashed_with', true ) );
	}

	/**
	 * An article restored on its own while its doc is in Trash comes back as a draft.
	 */
	public function test_an_article_restored_without_its_doc_is_a_draft() {
		$ids = $this->make_branch( 'DOC' );

		wp_trash_post( $ids[0] );
		wp_untrash_post( $ids[3] );

		$this->assertSame( [ 'trash', 'trash', 'trash', 'draft', 'trash' ], $this->statuses( $ids ) );
	}

	/**
	 * Emptying the Trash removes the branch, and nothing of another post type.
	 */
	public function test_deleting_a_trashed_doc_deletes_what_went_with_it() {
		$ids  = $this->make_branch( 'DOC' );
		$page = self::factory()->post->create( [ 'post_type' => 'page', 'post_parent' => $ids[0] ] );

		wp_trash_post( $ids[0] );
		wp_delete_post( $ids[0], true );

		$this->assertSame( array_fill( 0, 5, false ), $this->statuses( $ids ) );
		$this->assertSame( 'publish', get_post_status( $page ) );
	}

	/**
	 * Other post types are left to WordPress.
	 */
	public function test_other_post_types_are_left_alone() {
		$page  = self::factory()->post->create( [ 'post_type' => 'page' ] );
		$child = $this->make_doc( 'UNDER_PAGE', 'publish', $page );

		wp_trash_post( $page );
		$this->assertSame( 'publish', get_post_status( $child ) );

		wp_untrash_post( $page );
		$this->assertSame( 'draft', get_post_status( $page ) );
	}

	/**
	 * Administrators and editors delete docs. An add-on names other roles with the filter.
	 */
	public function test_an_add_on_says_which_roles_delete_docs() {
		$editor = $this->user_id( 'editor' );
		$author = $this->user_id( 'author' );

		$this->assertSame( [ true, false ], [ user_can( $editor, 'delete_others_docs' ), user_can( $author, 'delete_others_docs' ) ] );

		add_filter(
			'wedocs_doc_delete_roles',
			static function ( $roles ) {
				return 'administrator,editor' === implode( ',', $roles ) ? [ 'author' ] : [];
			}
		);

		$this->assertSame( [ false, true ], [ user_can( $editor, 'delete_others_docs' ), user_can( $author, 'delete_others_docs' ) ] );
	}
}
