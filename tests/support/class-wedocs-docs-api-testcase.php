<?php
/**
 * Base test case for the docs routes of wedocs/v1.
 *
 * @package WeDocs
 */

/**
 * One doc in every state a route can meet, and helpers to read them back.
 */
abstract class WeDocs_Docs_Api_TestCase extends WeDocs_Security_TestCase {

	/**
	 * The docs of make_docs_in_every_state(), in the order the tables use.
	 *
	 * @var string[]
	 */
	protected $states = [ 'PUBLISHED', 'DRAFT', 'PENDING', 'PRIVATE', 'PASSWORD', 'TRASHED', 'CHILD', 'VENDOR', 'OTHER' ];

	/**
	 * Create one doc in every state, and a page as the "other post type".
	 *
	 * CHILD is a published section under a private doc.
	 *
	 * @return void
	 */
	protected function make_docs_in_every_state() {
		$owner = self::factory()->user->create(
			[
				'role'       => 'administrator',
				'user_login' => 'secretlogin',
				'user_email' => 'owner@secret.test',
			]
		);
		$args  = [ 'post_author' => $owner ];

		$this->make_doc( 'PUBLISHED', 'publish', 0, $args );
		$this->make_doc( 'DRAFT', 'draft', 0, $args );
		$this->make_doc( 'PENDING', 'pending', 0, $args );
		$this->make_doc( 'PRIVATE', 'private', 0, $args );
		$this->make_doc( 'PASSWORD', 'publish', 0, $args + [ 'post_password' => 'pw123' ] );
		$this->make_doc( 'TRASHED', 'publish', 0, $args );
		$this->make_doc( 'HIDING', 'private', 0, $args );
		$this->make_doc( 'CHILD', 'publish', $this->docs['HIDING'], $args );
		$this->make_vendor_doc( 'VENDOR', $args + [ 'post_title' => 'VENDOR title' ] );
		$this->make_doc( 'OTHER', 'publish', 0, $args + [ 'post_type' => 'page' ] );

		wp_trash_post( $this->docs['TRASHED'] );
	}

	/**
	 * Create a doc with two sections, an article in the first one and a nested
	 * article below that.
	 *
	 * @param string $prefix Start of the fixture names: <prefix>, <prefix>_S1, <prefix>_S2, <prefix>_A, <prefix>_N.
	 *
	 * @return int[] Post IDs, root first.
	 */
	protected function make_branch( $prefix ) {
		return [
			$this->make_doc( $prefix ),
			$this->make_doc( $prefix . '_S1', 'publish', $this->docs[ $prefix ], [ 'menu_order' => 2 ] ),
			$this->make_doc( $prefix . '_S2', 'draft', $this->docs[ $prefix ], [ 'menu_order' => 1 ] ),
			$this->make_doc( $prefix . '_A', 'publish', $this->docs[ $prefix . '_S1' ] ),
			$this->make_doc( $prefix . '_N', 'private', $this->docs[ $prefix . '_A' ] ),
		];
	}

	/**
	 * Every stored post and its docs meta, to tell whether a request changed anything.
	 *
	 * @return array
	 */
	protected function stored() {
		global $wpdb;

		return [
			$wpdb->get_results( "SELECT ID, post_title, post_name, post_status, post_parent, menu_order, post_modified FROM {$wpdb->posts} ORDER BY ID", ARRAY_A ),
			$wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} ORDER BY meta_id", ARRAY_A ),
		];
	}

	/**
	 * A user who may edit docs, but holds only the capabilities given.
	 *
	 * @param string[] $caps Capabilities.
	 *
	 * @return void
	 */
	protected function act_with_caps( $caps ) {
		$user = self::factory()->user->create_and_get( [ 'role' => 'subscriber' ] );

		foreach ( $caps as $cap ) {
			$user->add_cap( $cap );
		}

		wp_set_current_user( $user->ID );
	}

	/**
	 * Let nobody edit some docs, as weDocs Pro does for articles kept to administrators.
	 *
	 * @param string ...$names Fixture names.
	 *
	 * @return void
	 */
	protected function forbid_editing( ...$names ) {
		$ids = $this->ids_of( ...$names );

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) use ( $ids ) {
				return 'edit_post' === $cap && in_array( (int) $args[0], $ids, true ) ? [ 'do_not_allow' ] : $caps;
			},
			10,
			4
		);
	}

	/**
	 * Statuses of some docs.
	 *
	 * @param int[] $ids Post IDs.
	 *
	 * @return array
	 */
	protected function statuses( $ids ) {
		return array_map( 'get_post_status', $ids );
	}
}
