<?php
/**
 * Every action of the old FAQ screen against its twin on wedocs/v1.
 *
 * The old screen used the routes WordPress adds for the post type and the
 * taxonomy, one request per question. Each test sends what the old screen sent
 * (src/faq/components) and what the new one sends, and compares what is stored.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-faq-testcase.php';

/**
 * The same action gives every role the same status and stores the same.
 */
class WeDocs_Faq_Rest_Parity_Test extends WeDocs_Faq_TestCase {

	const OLD_GROUPS = '/wp/v2/wedocs-faq-groups';

	const NEW_GROUPS = '/wedocs/v1/faq-groups';

	const OLD_FAQS = '/wp/v2/wedocs-faqs';

	const NEW_FAQS = '/wedocs/v1/faqs';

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
	 * Assert that both answered with the same status.
	 *
	 * @param WP_REST_Response $old Response of the old route.
	 * @param WP_REST_Response $new Response of the new route.
	 *
	 * @return bool Whether both succeeded.
	 */
	private function both_allowed( $old, $new ) {
		$this->assertSame( $old->get_status(), $new->get_status(), $this->rest_result( $new )['text'] );

		return $new->get_status() < 300;
	}

	/**
	 * Open the screen, open a group: the lists.
	 *
	 * The old lists are public, as every post type of WordPress in REST. The
	 * request of the old screen for the questions asks for context=edit, which is not.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_list( $role ) {
		$late  = $this->make_group( 'Late', 5, [ 'status' => false ] );
		$first = $this->make_group( 'A & B', 1 );
		$this->make_faq( 'Second?', $first, 2 );
		$this->make_faq( 'First & foremost?', $first, 1 );
		$this->make_faq( 'Other?', $late, 0 );
		$this->act_as( $role );

		$new    = $this->rest( 'GET', self::NEW_GROUPS );
		$groups = $this->rest( 'GET', self::OLD_GROUPS, [ 'per_page' => 100 ] )->get_data();

		foreach ( $groups as $index => $group ) {
			$old = $this->rest(
				'GET',
				self::OLD_FAQS,
				[
					'wedocs-faq-groups' => $group['id'],
					'per_page'          => 100,
					'orderby'           => 'menu_order',
					'order'             => 'asc',
					'context'           => 'edit',
				]
			);

			if ( ! $this->both_allowed( $old, $new ) ) {
				continue;
			}

			$row = $new->get_data()[ $index ];

			$this->assertSame( [ $group['id'], html_entity_decode( $group['name'] ), $group['meta']['status'], $group['meta']['icon'] ], [ $row['id'], $row['name'], $row['active'], $row['icon'] ] );
			$this->assertSame( wp_list_pluck( $old->get_data(), 'id' ), wp_list_pluck( $row['questions'], 'id' ) );
			$this->assertSame( array_map( 'html_entity_decode', array_column( array_column( $old->get_data(), 'title' ), 'raw' ) ), array_column( $row['questions'], 'question' ) );
		}
	}

	/**
	 * New FAQ Group: a name and a picture. The old screen wrote the position with a second request.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_create_group( $role ) {
		$icon = $this->make_attachment();
		$this->act_as( $role );

		$old = $this->rest( 'POST', self::OLD_GROUPS, [ 'name' => 'Q & A old', 'meta' => [ 'icon' => $icon ] ] );
		$this->rest( 'POST', self::OLD_GROUPS . '/' . ( $old->get_data()['id'] ?? 0 ), [ 'meta' => [ 'order' => 0 ] ] );
		$new = $this->rest( 'POST', self::NEW_GROUPS, [ 'name' => 'Q & A new', 'icon' => $icon ] );

		if ( $this->both_allowed( $old, $new ) ) {
			$this->assertSame(
				array_merge( $this->stored_group( $old->get_data()['id'] ), [ 'name' => 'Q &amp; A new', 'order' => 1 ] ),
				$this->stored_group( $new->get_data()['id'] )
			);
		}
	}

	/**
	 * A name that is taken: the same status and code, and nothing stored.
	 */
	public function test_create_group_with_a_name_that_is_taken() {
		$this->make_group( 'Taken' );
		$this->act_as( 'editor' );

		$old = $this->rest_result( $this->rest( 'POST', self::OLD_GROUPS, [ 'name' => 'Taken' ] ) );
		$new = $this->rest_result( $this->rest( 'POST', self::NEW_GROUPS, [ 'name' => 'Taken' ] ) );

		$this->assertSame( [ 400, 'term_exists' ], [ $new['status'], $new['code'] ] );
		$this->assertSame( [ $old['status'], $old['code'] ], [ $new['status'], $new['code'] ] );
		$this->assertCount( 1, get_terms( [ 'taxonomy' => 'wedocs_faq_group', 'hide_empty' => false ] ) );
	}

	/**
	 * Edit a group, switch it off and on.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_change_group( $role ) {
		$icon = $this->make_attachment();
		$old  = $this->make_group( 'Old', 3 );
		$new  = $this->make_group( 'New', 3 );
		$this->act_as( $role );

		foreach (
			[
				[ [ 'name' => 'Better "name"', 'meta' => [ 'icon' => $icon ] ], [ 'name' => 'Better "name"', 'icon' => $icon ] ],
				[ [ 'meta' => [ 'status' => false ] ], [ 'active' => false ] ],
				[ [ 'meta' => [ 'icon' => 0 ] ], [ 'icon' => 0 ] ],
				[ [ 'meta' => [ 'status' => true ] ], [ 'active' => true ] ],
			] as list( $old_data, $new_data )
		) {
			$this->both_allowed(
				$this->rest( 'POST', self::OLD_GROUPS . "/$old", $old_data ),
				$this->rest( 'POST', self::NEW_GROUPS . "/$new", $new_data )
			);

			$this->assertSame( [ 'name' => '' ] + $this->stored_group( $old ), [ 'name' => '' ] + $this->stored_group( $new ) );
		}

		$this->assertSame( 'New' === $this->stored_group( $new )['name'], 'Old' === $this->stored_group( $old )['name'] );
	}

	/**
	 * Drag a group: the old screen sent one request per group.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_order_groups( $role ) {
		$old = [ $this->make_group( 'Old A', 7 ), $this->make_group( 'Old B', 8 ), $this->make_group( 'Old C', 9 ) ];
		$new = [ $this->make_group( 'New A', 7 ), $this->make_group( 'New B', 8 ), $this->make_group( 'New C', 9 ) ];
		$this->act_as( $role );

		foreach ( [ $old[2], $old[0], $old[1] ] as $index => $id ) {
			$response = $this->rest( 'POST', self::OLD_GROUPS . "/$id", [ 'meta' => [ 'order' => $index ] ] );
		}

		$this->both_allowed( $response, $this->rest( 'POST', self::NEW_GROUPS . '/order', [ 'ids' => [ $new[2], $new[0], $new[1] ] ] ) );

		$orders = function ( $ids ) {
			return array_column( array_map( [ $this, 'stored_group' ], $ids ), 'order' );
		};
		$this->assertSame( $orders( $old ), $orders( $new ) );
	}

	/**
	 * Add a question.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_create_question( $role ) {
		$group  = $this->make_group( 'Group' );
		$answer = '<h2 style="text-align: center">Yes</h2><p><mark>It</mark> \"does\" <a href="https://example.test/?a=1&amp;b=2" rel="noopener noreferrer nofollow" target="_blank">here</a>.</p><ul><li><p>One</p></li></ul>';
		$this->act_as( $role );

		$old = $this->rest(
			'POST',
			self::OLD_FAQS,
			[
				'title'             => 'Does "it" work \ really?',
				'content'           => $answer,
				'status'            => 'publish',
				'menu_order'        => 0,
				'wedocs-faq-groups' => [ $group ],
				'meta'              => [ '_faq_open_by_default' => true ],
			]
		);
		$new = $this->rest( 'POST', self::NEW_FAQS, [ 'question' => 'Does "it" work \ really?', 'answer' => $answer, 'groups' => [ $group ], 'open' => true ] );

		if ( $this->both_allowed( $old, $new ) ) {
			$this->assertSame( array_merge( $this->stored_faq( $old->get_data()['id'] ), [ 'order' => 1 ] ), $this->stored_faq( $new->get_data()['id'] ) );
			$this->assertSame( $answer, $new->get_data()['answer'] );
		}
	}

	/**
	 * Edit a question, and the switch that opens it by default.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_change_question( $role ) {
		$group = $this->make_group( 'Group' );
		$old   = $this->make_faq( 'Question?', $group, 4 );
		$new   = $this->make_faq( 'Question?', $group, 4 );
		$this->act_as( $role );

		foreach (
			[
				[ [ 'title' => 'Changed?', 'content' => '<p>New</p>', 'meta' => [ '_faq_open_by_default' => false ] ], [ 'question' => 'Changed?', 'answer' => '<p>New</p>', 'open' => false ] ],
				[ [ 'meta' => [ '_faq_open_by_default' => true ] ], [ 'open' => true ] ],
				[ [ 'meta' => [ '_faq_open_by_default' => false ] ], [ 'open' => false ] ],
			] as list( $old_data, $new_data )
		) {
			$this->both_allowed(
				$this->rest( 'POST', self::OLD_FAQS . "/$old", $old_data ),
				$this->rest( 'POST', self::NEW_FAQS . "/$new", $new_data )
			);
			$this->assertSame( [ 'content' => '' ] + $this->stored_faq( $old ), [ 'content' => '' ] + $this->stored_faq( $new ) );
		}

		$this->assertSame( get_post( $old )->post_content, get_post( $new )->post_content );
	}

	/**
	 * Drag a question: the old screen sent one request per question.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_order_questions( $role ) {
		$group = $this->make_group( 'Group' );
		$old   = [ $this->make_faq( 'A', $group, 5 ), $this->make_faq( 'B', $group, 6 ), $this->make_faq( 'C', $group, 7 ) ];
		$new   = [ $this->make_faq( 'A', $group, 5 ), $this->make_faq( 'B', $group, 6 ), $this->make_faq( 'C', $group, 7 ) ];
		$this->act_as( $role );

		foreach ( [ $old[1], $old[2], $old[0] ] as $index => $id ) {
			$response = $this->rest( 'POST', self::OLD_FAQS . "/$id", [ 'menu_order' => $index ] );
		}

		$this->both_allowed( $response, $this->rest( 'POST', self::NEW_FAQS . '/order', [ 'ids' => [ $new[1], $new[2], $new[0] ] ] ) );
		$this->assertSame( array_map( [ $this, 'stored_faq' ], $old ), array_map( [ $this, 'stored_faq' ], $new ) );
	}

	/**
	 * Delete a question: for good, not to Trash.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_delete_question( $role ) {
		$group = $this->make_group( 'Group' );
		$old   = $this->make_faq( 'A', $group );
		$new   = $this->make_faq( 'A', $group );
		$this->act_as( $role );

		$this->both_allowed(
			$this->rest( 'DELETE', self::OLD_FAQS . "/$old", [ 'force' => 'true' ] ),
			$this->rest( 'DELETE', self::NEW_FAQS . "/$new" )
		);
		$this->assertSame( $this->stored_faq( $old ), $this->stored_faq( $new ) );
	}

	/**
	 * Delete a group: the old screen deleted its questions one by one, then the group.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_delete_group( $role ) {
		$old  = $this->make_group( 'Old' );
		$new  = $this->make_group( 'New' );
		$faqs = [ $this->make_faq( 'A', $old ), $this->make_faq( 'B', $new ) ];
		$this->act_as( $role );

		$this->rest( 'DELETE', self::OLD_FAQS . "/$faqs[0]", [ 'force' => 'true' ] );
		$this->both_allowed(
			$this->rest( 'DELETE', self::OLD_GROUPS . "/$old", [ 'force' => 'true' ] ),
			$this->rest( 'DELETE', self::NEW_GROUPS . "/$new" )
		);

		$this->assertSame( null === get_post( $faqs[0] ), null === get_post( $faqs[1] ) );
		$this->assertSame( null === $this->stored_group( $old ), null === $this->stored_group( $new ) );
	}

	/**
	 * Duplicate a group: the old screen created the group and each question from what it read.
	 *
	 * @dataProvider data_roles
	 *
	 * @param string $role Role.
	 */
	public function test_duplicate_group( $role ) {
		$source = $this->make_group( 'Tips & tricks', 2, [ 'status' => false, 'icon' => $this->make_attachment() ] );
		$faqs   = [ $this->make_faq( 'One "x"', $source, 3 ), $this->make_faq( 'Two \ y', $source, 8 ) ];
		update_post_meta( $faqs[1], '_faq_open_by_default', true );
		$this->act_as( $role );

		$old = $this->rest( 'POST', self::OLD_GROUPS, [ 'name' => 'Old copy', 'meta' => [ 'icon' => (int) get_term_meta( $source, 'icon', true ), 'status' => false ] ] );
		$new = $this->rest( 'POST', self::NEW_GROUPS . "/$source/duplicate" );

		if ( ! $this->both_allowed( $old, $new ) ) {
			return;
		}

		$copies = [];

		foreach ( $faqs as $id ) {
			$post     = get_post( $id );
			$copies[] = $this->rest(
				'POST',
				self::OLD_FAQS,
				[
					'title'             => $post->post_title,
					'content'           => $post->post_content,
					'status'            => $post->post_status,
					'menu_order'        => $post->menu_order,
					'meta'              => [ '_faq_open_by_default' => (bool) get_post_meta( $id, '_faq_open_by_default', true ) ],
					'wedocs-faq-groups' => [ $old->get_data()['id'] ],
				]
			)->get_data()['id'];
		}

		$group = $new->get_data();
		$this->assertSame( 'Tips & tricks (Copy)', $group['name'] );
		$this->assertSame( [ 'name' => '', 'order' => 0 ] + $this->stored_group( $old->get_data()['id'] ), [ 'name' => '', 'order' => 0 ] + $this->stored_group( $group['id'] ) );

		foreach ( $copies as $index => $id ) {
			$this->assertSame( [ 'groups' => [] ] + $this->stored_faq( $id ), [ 'groups' => [] ] + $this->stored_faq( $group['questions'][ $index ]['id'] ) );
		}
	}

	/**
	 * The hooks WordPress fires for a post and a term fire as often as for the old routes, with the same arguments.
	 */
	public function test_the_hooks_of_wordpress_fire_as_before() {
		$this->act_as( 'editor' );

		$group = $this->make_group( 'Group' );
		$twins = [ $this->make_faq( 'A', $group ), $this->make_faq( 'A', $group ) ];
		$terms = [ $this->make_group( 'One' ), $this->make_group( 'Two' ) ];
		$hooks = [];

		foreach ( [ 'save_post_wedocs_faq', 'post_updated', 'wp_after_insert_post', 'before_delete_post', 'deleted_post', 'set_object_terms', 'created_term', 'edited_term', 'delete_term' ] as $hook ) {
			$hooks[ $hook ] = $this->record( $hook );
		}

		$fired = static function () use ( $hooks ) {
			return array_map( 'count', array_map( 'iterator_to_array', $hooks ) );
		};
		$pairs = [
			'create a question'  => [ [ 'POST', self::OLD_FAQS, [ 'title' => 'x', 'content' => 'y', 'status' => 'publish', 'wedocs-faq-groups' => [ $group ] ] ], [ 'POST', self::NEW_FAQS, [ 'question' => 'x', 'answer' => 'y', 'groups' => [ $group ] ] ] ],
			'change a question'  => [ [ 'POST', self::OLD_FAQS . "/$twins[0]", [ 'title' => 'z' ] ], [ 'POST', self::NEW_FAQS . "/$twins[1]", [ 'question' => 'z' ] ] ],
			'delete a question'  => [ [ 'DELETE', self::OLD_FAQS . "/$twins[0]", [ 'force' => 'true' ] ], [ 'DELETE', self::NEW_FAQS . "/$twins[1]" ] ],
			'create a group'     => [ [ 'POST', self::OLD_GROUPS, [ 'name' => 'G old' ] ], [ 'POST', self::NEW_GROUPS, [ 'name' => 'G new' ] ] ],
			'rename a group'     => [ [ 'POST', self::OLD_GROUPS . "/$terms[0]", [ 'name' => 'R old' ] ], [ 'POST', self::NEW_GROUPS . "/$terms[1]", [ 'name' => 'R new' ] ] ],
			'delete a group'     => [ [ 'DELETE', self::OLD_GROUPS . "/$terms[0]", [ 'force' => 'true' ] ], [ 'DELETE', self::NEW_GROUPS . "/$terms[1]" ] ],
		];

		foreach ( $pairs as $name => list( $old, $new ) ) {
			$before = $fired();
			$this->assertLessThan( 300, $this->rest( ...$old )->get_status(), $name );
			$middle = $fired();
			$this->assertLessThan( 300, $this->rest( ...$new )->get_status(), $name );
			$after = $fired();

			foreach ( $hooks as $hook => $calls ) {
				$this->assertSame( $middle[ $hook ] - $before[ $hook ], $after[ $hook ] - $middle[ $hook ], "$hook: $name" );
			}
		}

		$this->assertGreaterThan( 0, min( $fired() ), 'A hook that never fired proves nothing.' );
	}
}
