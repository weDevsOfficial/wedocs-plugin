<?php
/**
 * The docs routes of wedocs/v1 against the old routes they replace.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-docs-api-testcase.php';

/**
 * The same request to both, as every role, gives the same status and the same
 * data. Where the two differ on purpose, the test says so.
 */
class WeDocs_Docs_Rest_Parity_Test extends WeDocs_Docs_Api_TestCase {

	/**
	 * Roles.
	 *
	 * @return array[]
	 */
	public function data_roles() {
		return [
			'guest'         => [ 'guest' ],
			'subscriber'    => [ 'subscriber' ],
			'author'        => [ 'author' ],
			'editor'        => [ 'editor' ],
			'administrator' => [ 'administrator' ],
		];
	}

	/**
	 * Rows of the new routes without what the old ones do not have.
	 *
	 * @param array $rows Rows.
	 *
	 * @return array
	 */
	private function as_old_rows( $rows ) {
		foreach ( $rows as $index => $row ) {
			unset( $rows[ $index ]['title']['raw'] );
		}

		return $rows;
	}

	/**
	 * Assert that two refusals are the same, or that neither is one.
	 *
	 * @param WP_REST_Response $old Response of the old route.
	 * @param WP_REST_Response $new Response of the new route.
	 *
	 * @return bool Whether both succeeded.
	 */
	private function both_allowed( $old, $new ) {
		$old = $this->rest_result( $old );
		$new = $this->rest_result( $new );

		$this->assertSame( $old['status'], $new['status'], $new['text'] );
		$this->assertSame( $old['code'], $new['code'] );

		return 200 === $new['status'] || 201 === $new['status'];
	}

	/**
	 * What is stored about some docs, with the ids left out so that twins compare.
	 *
	 * @param int[] $ids Post IDs.
	 *
	 * @return array
	 */
	private function stored_docs( $ids ) {
		return array_map(
			static function ( $id ) use ( $ids ) {
				$post = get_post( $id );

				if ( ! $post ) {
					return null;
				}

				$mark = array_search( (int) get_post_meta( $id, '_wedocs_trashed_with', true ), $ids, true );

				return [
					'title'          => str_replace( [ 'OLD', 'NEW' ], '', $post->post_title ),
					'slug'           => str_replace( [ 'old', 'new' ], '', $post->post_name ),
					'content'        => str_replace( [ 'OLD', 'NEW' ], '', $post->post_content ),
					'status'         => $post->post_status,
					'parent'         => array_search( $post->post_parent, $ids, true ),
					'order'          => $post->menu_order,
					'author'         => $post->post_author,
					'comment_status' => $post->comment_status,
					'trashed_with'   => $mark,
					'vendor'         => get_post_meta( $id, '_is_vendor_doc', true ),
				];
			},
			$ids
		);
	}

	/**
	 * GET wp/v2/docs/listing and GET wedocs/v1/docs.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_list( $role ) {
		$this->make_docs_in_every_state();
		$this->make_branch( 'ONE' );
		$this->make_branch( 'TWO' );
		$this->act_as( $role );

		foreach (
			[
				[],
				[ 'per_page' => 4 ],
				[ 'per_page' => 4, 'page' => 2 ],
				[ 'search' => 'pUBLISHED tit' ],
				[ 'search' => 'nothing has this title' ],
				[ 'search' => '_BODY' ],
				[ 'search' => '_' ],
			] as $params
		) {
			$old = $this->rest( 'GET', '/wp/v2/docs/listing', $params );
			$new = $this->rest( 'GET', '/wedocs/v1/docs', $params );

			if ( ! $this->both_allowed( $old, $new ) ) {
				continue;
			}

			$this->assertSame( $old->get_data(), $this->as_old_rows( $new->get_data() ) );

			foreach ( [ 'X-WP-Total', 'X-WP-TotalPages' ] as $header ) {
				$this->assertEquals( $old->get_headers()[ $header ], $new->get_headers()[ $header ] );
			}
		}
	}

	/**
	 * GET wp/v2/docs/children, asked level by level as the old app does, and
	 * GET wedocs/v1/docs/{id}/tree.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_tree( $role ) {
		$this->make_docs_in_every_state();
		$this->make_branch( 'ONE' );
		$this->act_as( $role );

		foreach ( [ 'ONE', 'ONE_S1', 'HIDING', 'VENDOR' ] as $name ) {
			$new = $this->rest( 'GET', '/wedocs/v1/docs/' . $this->docs[ $name ] . '/tree' );
			$ids = [ $this->docs[ $name ] ];
			$old = [];

			do {
				$response = $this->rest( 'GET', '/wp/v2/docs/children', [ 'parent' => $ids ] );

				if ( ! $this->both_allowed( $response, $new ) ) {
					continue 2;
				}

				$old = array_merge( $old, $response->get_data() );
				$ids = wp_list_pluck( $response->get_data(), 'id' );
			} while ( $ids );

			$this->assertSame( $old, $this->as_old_rows( $new->get_data() ), $name );
		}
	}

	/**
	 * GET wp/v2/docs/{id} and GET wedocs/v1/docs/{id}.
	 *
	 * The old route is WordPress's own and also serves published docs to
	 * readers; the new one is for the admin app and refuses them, so only the
	 * callers who can open the app are compared. The old one leaves "Private:"
	 * and "Protected:" out of the rendered title; the lists never did.
	 *
	 * @testWith ["editor"]
	 *           ["administrator"]
	 *
	 * @param string $role Role.
	 */
	public function test_one_doc( $role ) {
		$this->make_docs_in_every_state();
		$this->act_as( $role );

		foreach ( $this->states as $state ) {
			$old = $this->rest( 'GET', '/wp/v2/docs/' . $this->docs[ $state ], [ 'context' => 'edit' ] );
			$new = $this->rest( 'GET', '/wedocs/v1/docs/' . $this->docs[ $state ] );

			$this->assertSame( $old->get_status(), $new->get_status(), $state );

			if ( 200 !== $new->get_status() ) {
				continue;
			}

			$old = $old->get_data();
			$new = $new->get_data();

			$this->assertSame( $old['title']['raw'], $new['title']['raw'] );
			unset( $new['title'] );
			$old['meta'] = array_intersect_key( $old['meta'], $new['meta'] );

			$this->assertEquals( array_intersect_key( $old, $new ), $new, $state );
		}
	}

	/**
	 * POST wp/v2/docs and POST wedocs/v1/docs.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_create( $role ) {
		$parent = $this->make_doc( 'PARENT' );
		$vendor = $this->make_vendor_doc();
		$this->act_as( $role );

		foreach (
			[
				[ 'status' => 'publish', 'parent' => 0, 'meta' => [ '_is_vendor_doc' => '1' ] ],
				[ 'status' => 'publish', 'parent' => 0, 'meta' => [ '_is_vendor_doc' => '0' ] ],
				[ 'status' => 'publish', 'parent' => $parent ],
				[ 'status' => 'publish', 'parent' => $vendor ],
				[ 'status' => 'private', 'parent' => 0 ],
				[],
			] as $params
		) {
			// Left out, the new route puts a doc at the end and the old one at the start.
			$params += [ 'menu_order' => 0 ];
			$old = $this->rest( 'POST', '/wp/v2/docs', [ 'title' => 'OLD \\ "made"' ] + $params );
			$new = $this->rest( 'POST', '/wedocs/v1/docs', [ 'title' => 'NEW \\ "made"' ] + $params );

			// The code differs: rest_cannot_create is WordPress's own.
			$this->assertSame( $old->get_status(), $new->get_status() );

			if ( 201 === $new->get_status() ) {
				$this->assertSame( $this->stored_docs( [ $old->get_data()['id'] ] ), $this->stored_docs( [ $new->get_data()['id'] ] ) );
			}
		}
	}

	/**
	 * POST wp/v2/docs/{id} and POST wedocs/v1/docs/{id}, with what the old app sends.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_quick_edit( $role ) {
		$this->make_vendor_doc();
		$old_ids = $this->make_branch( 'OLD' );
		$new_ids = $this->make_branch( 'NEW' );
		$this->act_as( $role );

		foreach (
			[
				[ 'title' => 'Edited \\ "title"', 'parent' => 'S2', 'status' => 'draft' ],
				[ 'slug' => 'a-slug', 'status' => 'publish' ],
				[ 'status' => 'pending' ],
				[ 'status' => 'private' ],
				[ 'parent' => $this->docs['V'] ],
				[ 'parent' => 0 ],
				[ 'meta' => [ '_is_vendor_doc' => '1' ] ],
				[ 'menu_order' => 6 ],
			] as $params
		) {
			$place = $params['parent'] ?? null;
			$sent  = [];

			foreach ( [ 'OLD', 'NEW' ] as $side ) {
				$sent[ $side ] = $params;

				if ( 'S2' === $place ) {
					$sent[ $side ]['parent'] = $this->docs[ $side . '_S2' ];
				} elseif ( isset( $params['slug'] ) ) {
					$sent[ $side ]['slug'] = strtolower( $side ) . '-a-slug';
				}
			}

			$old = $this->rest( 'POST', '/wp/v2/docs/' . $this->docs['OLD_A'], $sent['OLD'] );
			$new = $this->rest( 'POST', '/wedocs/v1/docs/' . $this->docs['NEW_A'], $sent['NEW'] );

			$this->assertSame( $old->get_status(), $new->get_status(), wp_json_encode( $params ) );

			// On purpose: the old route leaves what is below the moved doc public in the vendor doc.
			if ( $this->docs['V'] === $place && 200 === $new->get_status() ) {
				foreach ( get_posts( [ 'post_type' => 'docs', 'post_status' => 'any', 'post_parent' => $this->docs['OLD_A'], 'fields' => 'ids' ] ) as $below ) {
					$this->assertNotSame( '1', get_post_meta( $below, '_is_vendor_doc', true ) );
					update_post_meta( $below, '_is_vendor_doc', '1' );
				}
			}

			$this->assertSame( $this->stored_docs( $old_ids ), $this->stored_docs( $new_ids ), wp_json_encode( $params ) );
		}
	}

	/**
	 * DELETE wp/v2/docs/{id} and DELETE wedocs/v1/docs/{id}, to Trash and for good.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_delete( $role ) {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );

		foreach ( [ [], [ 'force' => true ] ] as $params ) {
			$old_ids = $this->make_branch( 'OLD' );
			$new_ids = $this->make_branch( 'NEW' );
			$this->act_as( $role );

			$this->both_allowed(
				$this->rest( 'DELETE', "/wp/v2/docs/$page", $params ),
				$this->rest( 'DELETE', "/wedocs/v1/docs/$page", $params )
			);
			$this->both_allowed(
				$this->rest( 'DELETE', "/wp/v2/docs/$old_ids[0]", $params ),
				$this->rest( 'DELETE', "/wedocs/v1/docs/$new_ids[0]", $params )
			);
			$this->assertSame( $this->stored_docs( $old_ids ), $this->stored_docs( $new_ids ) );

			// And back, the way the Trash screen of WordPress does it.
			if ( ! $params && 'trash' === get_post_status( $old_ids[0] ) ) {
				wp_untrash_post( $old_ids[0] );
				$this->rest( 'POST', "/wedocs/v1/docs/$new_ids[0]/restore" );
				$this->assertSame( 'publish', get_post_status( $new_ids[0] ) );
				$this->assertSame( $this->stored_docs( $old_ids ), $this->stored_docs( $new_ids ) );
			}

			wp_set_current_user( 0 );
		}
	}

	/**
	 * POST wp/v2/docs/sorting_status and POST wedocs/v1/docs/order.
	 *
	 * The old one answers `false`, the new one the ids it wrote.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_reorder( $role ) {
		$old_ids = $this->make_branch( 'OLD' );
		$new_ids = $this->make_branch( 'NEW' );
		$page    = self::factory()->post->create( [ 'post_type' => 'page', 'menu_order' => 3 ] );
		$this->act_as( $role );

		$old_list = [ $old_ids[3], $page, $old_ids[1], $old_ids[2] ];
		$as_docs  = array_map(
			static function ( $id ) {
				return [ 'id' => $id ];
			},
			$old_list
		);

		$this->both_allowed(
			$this->rest( 'POST', '/wp/v2/docs/sorting_status', [ 'sortable_status' => true, 'documentations' => $as_docs ] ),
			$this->rest( 'POST', '/wedocs/v1/docs/order', [ 'ids' => [ $new_ids[3], $page, $new_ids[1], $new_ids[2] ] ] )
		);

		$this->assertSame( $this->stored_docs( $old_ids ), $this->stored_docs( $new_ids ) );
		$this->assertSame( 3, get_post( $page )->menu_order );
	}

	/**
	 * POST wp/v2/docs/update_docs_status and POST wedocs/v1/docs/status.
	 *
	 * The old one answers the last id it wrote or `false`, the new one all of them.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_change_status( $role ) {
		$old_ids = $this->make_branch( 'OLD' );
		$new_ids = $this->make_branch( 'NEW' );
		$this->act_as( $role );

		foreach ( [ 'private', 'publish' ] as $status ) {
			$this->both_allowed(
				$this->rest( 'POST', '/wp/v2/docs/update_docs_status', [ 'status' => $status, 'docIds' => [ $old_ids[0] ], 'parentId' => $old_ids[0] ] ),
				$this->rest( 'POST', '/wedocs/v1/docs/status', [ 'status' => $status, 'ids' => [ $new_ids[0] ] ] )
			);
			$this->assertSame( $this->stored_docs( $old_ids ), $this->stored_docs( $new_ids ) );
		}
	}

	/**
	 * The hooks Pro listens on fire as often as before, for the same docs.
	 */
	public function test_a_write_fires_the_same_post_hooks() {
		$old_ids = $this->make_branch( 'OLD' );
		$new_ids = $this->make_branch( 'NEW' );
		$fired   = [];
		$record  = static function ( $first ) use ( &$fired, $old_ids, $new_ids ) {
			$id = $first instanceof WP_Post ? $first->ID : (int) $first;

			foreach ( [ $old_ids, $new_ids ] as $ids ) {
				if ( in_array( $id, $ids, true ) ) {
					$fired[] = current_filter() . ' ' . array_search( $id, $ids, true );
				}
			}
		};

		foreach ( [ 'save_post_docs', 'post_updated', 'wp_after_insert_post', 'wp_trash_post', 'trashed_post', 'untrashed_post' ] as $hook ) {
			add_action( $hook, $record );
		}

		$this->act_as( 'editor' );

		$pairs = [
			[ [ 'POST', "/wp/v2/docs/$old_ids[1]", [ 'title' => 'x' ] ], [ 'POST', "/wedocs/v1/docs/$new_ids[1]", [ 'title' => 'x' ] ] ],
			[ [ 'POST', '/wp/v2/docs/sorting_status', [ 'sortable_status' => true, 'documentations' => [ [ 'id' => $old_ids[1] ] ] ] ], [ 'POST', '/wedocs/v1/docs/order', [ 'ids' => [ $new_ids[1] ] ] ] ],
			[ [ 'POST', '/wp/v2/docs/update_docs_status', [ 'status' => 'private', 'docIds' => [ $old_ids[3] ], 'parentId' => $old_ids[3] ] ], [ 'POST', '/wedocs/v1/docs/status', [ 'status' => 'private', 'ids' => [ $new_ids[3] ] ] ] ],
			[ [ 'DELETE', "/wp/v2/docs/$old_ids[0]", [] ], [ 'DELETE', "/wedocs/v1/docs/$new_ids[0]", [] ] ],
		];

		foreach ( $pairs as $pair ) {
			$seen = [];

			foreach ( $pair as $request ) {
				$fired = [];
				$this->assertSame( 200, $this->rest( ...$request )->get_status() );
				sort( $fired );
				$seen[] = $fired;
			}

			$this->assertNotSame( [], $seen[0] );
			$this->assertSame( $seen[0], $seen[1], $pair[1][1] );
		}
	}
}
