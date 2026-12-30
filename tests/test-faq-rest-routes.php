<?php
/**
 * What wedocs/v1/faqs and wedocs/v1/faq-groups accept, store and answer.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-faq-testcase.php';

/**
 * Input, order, groups that share a question, and the number of queries.
 */
class WeDocs_Faq_Rest_Routes_Test extends WeDocs_Faq_TestCase {

	/**
	 * As an editor: the lowest role that uses these routes.
	 */
	public function set_up() {
		parent::set_up();

		$this->act_as( 'editor' );
	}

	/**
	 * Bad input: route, parameters and the code of the 400.
	 *
	 * %g is a group, %q a question.
	 *
	 * @return array[]
	 */
	public function data_bad_input() {
		$fine  = [ 'question' => 'Q', 'answer' => 'A', 'groups' => [ '%g' ] ];
		$long  = str_repeat( 'a', 65536 );
		$cases = [
			'question missing'        => [ 'POST', 'faqs', array_diff_key( $fine, [ 'question' => 1 ] ), 'rest_missing_callback_param' ],
			'answer missing'          => [ 'POST', 'faqs', array_diff_key( $fine, [ 'answer' => 1 ] ), 'rest_missing_callback_param' ],
			'groups missing'          => [ 'POST', 'faqs', array_diff_key( $fine, [ 'groups' => 1 ] ), 'rest_missing_callback_param' ],
			'question empty'          => [ 'POST', 'faqs', [ 'question' => '  ' ] + $fine, 'wedocs_faq_invalid_question' ],
			'question an array'       => [ 'POST', 'faqs', [ 'question' => [ 'a' ] ] + $fine, 'rest_invalid_param' ],
			'question too long'       => [ 'POST', 'faqs', [ 'question' => $long ] + $fine, 'wedocs_text_too_long' ],
			'answer empty'            => [ 'POST', 'faqs', [ 'answer' => '' ] + $fine, 'wedocs_faq_invalid_answer' ],
			'answer only a script'    => [ 'POST', 'faqs', [ 'answer' => ' <script></script> ' ] + $fine, 'wedocs_faq_invalid_answer' ],
			'answer an array'         => [ 'POST', 'faqs', [ 'answer' => [ 'a' ] ] + $fine, 'rest_invalid_param' ],
			'no group'                => [ 'POST', 'faqs', [ 'groups' => [] ] + $fine, 'rest_invalid_param' ],
			'group 0'                 => [ 'POST', 'faqs', [ 'groups' => [ 0 ] ] + $fine, 'rest_invalid_param' ],
			'group -1'                => [ 'POST', 'faqs', [ 'groups' => [ -1 ] ] + $fine, 'rest_invalid_param' ],
			'group that is none'      => [ 'POST', 'faqs', [ 'groups' => [ 999999 ] ] + $fine, 'wedocs_faq_invalid_groups' ],
			'open not true or false'  => [ 'POST', 'faqs', [ 'open' => 'maybe' ] + $fine, 'rest_invalid_param' ],
			'change to no question'   => [ 'POST', 'faqs/%q', [ 'question' => '' ], 'wedocs_faq_invalid_question' ],
			'change, too long'        => [ 'POST', 'faqs/%q', [ 'question' => $long ], 'wedocs_text_too_long' ],
			'change to no answer'     => [ 'POST', 'faqs/%q', [ 'answer' => " \n" ], 'wedocs_faq_invalid_answer' ],
			'change to no group'      => [ 'POST', 'faqs/%q', [ 'groups' => [] ], 'rest_invalid_param' ],
			'question id 0'           => [ 'POST', 'faqs/0', [ 'question' => 'x' ], 'rest_invalid_param' ],
			'question id -1'          => [ 'GET', 'faqs/-1', [], 'rest_invalid_param' ],
			'order without ids'       => [ 'POST', 'faqs/order', [], 'rest_missing_callback_param' ],
			'order of nothing'        => [ 'POST', 'faqs/order', [ 'ids' => [] ], 'rest_invalid_param' ],
			'order with -1'           => [ 'POST', 'faqs/order', [ 'ids' => [ '%q', -1 ] ], 'rest_invalid_param' ],
			'order, one twice'        => [ 'POST', 'faqs/order', [ 'ids' => [ '%q', '%q' ] ], 'rest_invalid_param' ],
			'name missing'            => [ 'POST', 'faq-groups', [], 'rest_missing_callback_param' ],
			'name empty'              => [ 'POST', 'faq-groups', [ 'name' => ' ' ], 'wedocs_faq_invalid_name' ],
			'name only a tag'         => [ 'POST', 'faq-groups', [ 'name' => '<b></b>' ], 'wedocs_faq_invalid_name' ],
			'name an array'           => [ 'POST', 'faq-groups', [ 'name' => [ 'a' ] ], 'rest_invalid_param' ],
			'name too long'           => [ 'POST', 'faq-groups', [ 'name' => str_repeat( 'a', 201 ) ], 'rest_invalid_param' ],
			'name too long, stored'   => [ 'POST', 'faq-groups', [ 'name' => str_repeat( '&', 60 ) ], 'wedocs_faq_invalid_name' ],
			'rename to nothing'       => [ 'POST', 'faq-groups/%g', [ 'name' => '' ], 'wedocs_faq_invalid_name' ],
			'picture that is none'    => [ 'POST', 'faq-groups/%g', [ 'icon' => 999999 ], 'wedocs_faq_invalid_icon' ],
			'picture -1'              => [ 'POST', 'faq-groups/%g', [ 'icon' => -1 ], 'rest_invalid_param' ],
			'picture is a question'   => [ 'POST', 'faq-groups', [ 'name' => 'x', 'icon' => '%q' ], 'wedocs_faq_invalid_icon' ],
			'active not true, false'  => [ 'POST', 'faq-groups/%g', [ 'active' => 'maybe' ], 'rest_invalid_param' ],
			'group id 0'              => [ 'DELETE', 'faq-groups/0', [], 'rest_invalid_param' ],
			'group id -1'             => [ 'POST', 'faq-groups/-1/duplicate', [], 'rest_invalid_param' ],
			'order of groups with 0'  => [ 'POST', 'faq-groups/order', [ 'ids' => [ 0 ] ], 'rest_invalid_param' ],
			'order of groups, a text' => [ 'POST', 'faq-groups/order', [ 'ids' => 'x' ], 'rest_invalid_param' ],
			'page 0'                  => [ 'GET', 'faq-groups', [ 'page' => 0 ], 'rest_invalid_param' ],
			'101 on a page'           => [ 'GET', 'faq-groups', [ 'per_page' => 101 ], 'rest_invalid_param' ],
		];

		return $cases;
	}

	/**
	 * @dataProvider data_bad_input
	 *
	 * @param string $method Method.
	 * @param string $route  Route.
	 * @param array  $params Parameters.
	 * @param string $code   Expected code.
	 */
	public function test_bad_input_answers_400_and_stores_nothing( $method, $route, $params, $code ) {
		$group = $this->make_group( 'Group' );
		$faq   = $this->make_faq( 'Question?', $group );
		$put   = static function ( $text ) use ( $group, $faq ) {
			return str_replace( [ '"%g"', '"%q"', '%g', '%q' ], [ $group, $faq, $group, $faq ], $text );
		};

		$before = $this->stored();
		$result = $this->rest_result( $this->rest( $method, '/wedocs/v1/' . $put( $route ), json_decode( $put( wp_json_encode( $params ) ), true ) ) );

		$this->assertSame( [ 400, $code ], [ $result['status'], $result['code'] ], $result['text'] );
		$this->assertSame( $before, $this->stored() );

		// The app shows the reason beside the field.
		if ( 0 === strpos( $code, 'wedocs_faq_invalid_' ) ) {
			$this->assertSame( [ str_replace( 'wedocs_faq_invalid_', '', $code ) ], array_keys( $result['data']['data']['params'] ) );
		}
	}

	/**
	 * Readers get the answer unescaped, so nothing a post may not hold is stored, whoever writes it.
	 */
	public function test_an_answer_is_cleaned_for_an_administrator_too() {
		$group = $this->make_group( 'Group' );
		$this->act_as( 'administrator' );

		$answer = '<p onclick="x()">ok</p><script>alert(1)</script><iframe src="https://e.test"></iframe><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">l</a>';
		$id     = $this->rest( 'POST', '/wedocs/v1/faqs', [ 'question' => 'Q <b>x</b>', 'answer' => $answer, 'groups' => [ $group ] ] )->get_data()['id'];

		foreach ( [ get_post( $id )->post_content, $this->rest_result( $this->rest( 'GET', '/wedocs/v1/faq-groups' ) )['text'] ] as $text ) {
			$this->assertDoesNotMatchRegularExpression( '/<script|onclick|onerror|iframe|javascript:/', $text );
		}

		$this->rest( 'POST', "/wedocs/v1/faqs/$id", [ 'answer' => $answer . '!' ] );
		$this->assertDoesNotMatchRegularExpression( '/<script|onclick|onerror|iframe|javascript:/', get_post( $id )->post_content );
	}

	public function test_changing_one_value_leaves_the_others() {
		$group = $this->make_group( 'Group', 4, [ 'status' => false ] );
		$raw   = "<!-- wp:paragraph -->\n<p>Block \\ content</p>\n<!-- /wp:paragraph -->";
		$id    = $this->make_faq( 'Question?', $group, 6, [ 'post_content' => wp_slash( $raw ), 'post_status' => 'private' ] );

		$this->rest( 'POST', "/wedocs/v1/faqs/$id", [ 'open' => true ] );
		$this->assertSame(
			[
				'title'   => 'Question?',
				'content' => $raw,
				'status'  => 'private',
				'order'   => 6,
				'author'  => 0,
				'groups'  => [ 'Group' ],
				'open'    => true,
			],
			array_merge( $this->stored_faq( $id ), [ 'author' => 0 ] )
		);

		$this->rest( 'POST', "/wedocs/v1/faq-groups/$group", [ 'name' => 'Renamed' ] );
		$this->assertSame( [ 'name' => 'Renamed', 'icon' => 0, 'order' => 4, 'status' => false ], $this->stored_group( $group ) );
	}

	public function test_a_question_is_moved_to_another_group_and_put_in_its_place() {
		$from = $this->make_group( 'From' );
		$to   = $this->make_group( 'To', 1 );
		$ids  = [ $this->make_faq( 'A', $from, 0 ), $this->make_faq( 'B', $from, 1 ), $this->make_faq( 'C', $to, 0 ) ];

		$this->assertSame( 200, $this->rest( 'POST', "/wedocs/v1/faqs/$ids[0]", [ 'groups' => [ $to ] ] )->get_status() );
		$this->assertSame( [ 'updated' => [ $ids[2], $ids[0] ] ], $this->rest( 'POST', '/wedocs/v1/faqs/order', [ 'ids' => [ $ids[2], $ids[0] ] ] )->get_data() );
		$this->assertSame( [ 'From' => [ 'B' ], 'To' => [ 'C', 'A' ] ], $this->board() );
	}

	public function test_ordering_writes_only_what_changes_its_place() {
		$group = $this->make_group( 'Group' );
		$ids   = [ $this->make_faq( 'A', $group, 0 ), $this->make_faq( 'B', $group, 1 ), $this->make_faq( 'C', $group, 2 ) ];
		$saved = $this->record( 'save_post_wedocs_faq' );

		$response = $this->rest( 'POST', '/wedocs/v1/faqs/order', [ 'ids' => [ $ids[0], $ids[2], $ids[1] ] ] );

		$this->assertSame( [ $ids[0], $ids[2], $ids[1] ], $response->get_data()['updated'] );
		$this->assertCount( 2, $saved );
	}

	public function test_a_new_question_and_a_new_group_come_last() {
		$group = $this->make_group( 'Group', 6 );
		$this->make_faq( 'A', $group, 9 );

		$this->rest( 'POST', '/wedocs/v1/faqs', [ 'question' => 'B', 'answer' => 'b', 'groups' => [ $group ] ] );
		$this->rest( 'POST', '/wedocs/v1/faq-groups', [ 'name' => 'Another' ] );
		$this->make_group( 'First', 0 );

		$this->assertSame( [ 'First' => [], 'Group' => [ 'A', 'B' ], 'Another' => [] ], $this->board() );
	}

	/**
	 * A question of two groups: on the site it shows in both, so it is in both columns.
	 */
	public function test_deleting_a_group_keeps_what_is_in_another_group_too() {
		$one    = $this->make_group( 'One' );
		$two    = $this->make_group( 'Two', 1 );
		$shared = $this->make_faq( 'Shared', [ $one, $two ] );
		$own    = $this->make_faq( 'Own', $one, 1, [ 'post_status' => 'draft' ] );

		$this->assertSame( [ 'One' => [ 'Shared', 'Own' ], 'Two' => [ 'Shared' ] ], $this->board() );
		$this->assertSame( [ 'deleted' => true, 'id' => $one ], $this->rest( 'DELETE', "/wedocs/v1/faq-groups/$one" )->get_data() );
		$this->assertSame( [ 'Two' => [ 'Shared' ] ], $this->board() );
		$this->assertNotNull( get_post( $shared ) );
		$this->assertNull( get_post( $own ) );
	}

	public function test_a_group_below_another_is_a_group_of_its_own() {
		$parent = $this->make_group( 'Parent' );
		$child  = $this->make_group( 'Child', 1 );
		wp_update_term( $child, 'wedocs_faq_group', [ 'parent' => $parent ] );
		$this->make_faq( 'In the child', $child );

		$this->assertSame( [ 'Parent' => [], 'Child' => [ 'In the child' ] ], $this->board() );
		$this->rest( 'DELETE', "/wedocs/v1/faq-groups/$parent" );
		$this->assertSame( [ 'Child' => [ 'In the child' ] ], $this->board() );
	}

	public function test_copies_get_names_of_their_own_and_a_failed_copy_leaves_nothing() {
		$group = $this->make_group( 'Group' );
		$this->make_faq( 'A', $group );
		$this->make_faq( 'B', $group, 1, [ 'post_status' => 'future', 'post_date' => '2099-01-01 00:00:00' ] );

		foreach ( [ 'Group (Copy)', 'Group (Copy) 2', 'Group (Copy) 3' ] as $name ) {
			$copy = $this->rest( 'POST', "/wedocs/v1/faq-groups/$group/duplicate" )->get_data();
			$this->assertSame( $name, $copy['name'] );
			$this->assertSame( [ 'publish', 'draft' ], wp_list_pluck( $copy['questions'], 'status' ), 'A scheduled question must not be published by copying it.' );
		}

		$before = $this->stored();
		$count  = 0;
		add_filter(
			'wp_insert_post_empty_content',
			static function () use ( &$count ) {
				return ++$count > 1;
			}
		);

		$result = $this->rest_result( $this->rest( 'POST', "/wedocs/v1/faq-groups/$group/duplicate" ) );
		$this->assertSame( [ 500, 'wedocs_faq_not_saved' ], [ $result['status'], $result['code'] ] );
		$this->assertSame( $before, $this->stored() );
	}

	public function test_a_group_keeps_a_picture_that_was_deleted_since() {
		$icon  = $this->make_attachment();
		$group = $this->make_group( 'Group', 0, [ 'icon' => $icon ] );
		$row   = $this->rest( 'GET', '/wedocs/v1/faq-groups' )->get_data()[0];
		$this->assertStringContainsString( 'icon.png', $row['icon_url'] );

		wp_delete_attachment( $icon, true );
		$row = $this->rest( 'POST', "/wedocs/v1/faq-groups/$group", [ 'name' => 'New name', 'icon' => $icon ] )->get_data();
		$this->assertSame( [ 'New name', '' ], [ $row['name'], $row['icon_url'] ] );
	}

	public function test_the_card_holds_plain_text() {
		$group = $this->make_group( 'Tips & "tricks"' );
		$this->make_faq( 'Is A &amp; B < C?', $group, 0, [ 'post_content' => '<p>First.</p><p>A &amp; B</p><ul><li>One</li><li>Two</li></ul>' ] );

		$row = $this->rest( 'GET', '/wedocs/v1/faq-groups' )->get_data()[0];
		$this->assertSame( [ 'Tips & "tricks"', 'Is A & B < C?', 'First. A & B One Two' ], [ $row['name'], $row['questions'][0]['question'], $row['questions'][0]['excerpt'] ] );
	}

	/**
	 * What another window deleted meanwhile.
	 */
	public function test_what_is_gone_answers_404() {
		$group = $this->make_group( 'Group' );
		$faq   = $this->make_faq( 'A', $group );
		wp_delete_post( $faq, true );
		wp_delete_term( $group, 'wedocs_faq_group' );

		foreach ( [ [ 'POST', "faqs/$faq", [ 'question' => 'x' ] ], [ 'DELETE', "faqs/$faq", [] ], [ 'POST', "faq-groups/$group", [ 'name' => 'x' ] ], [ 'DELETE', "faq-groups/$group", [] ], [ 'POST', 'faq-groups/order', [ 'ids' => [ $group ] ] ] ] as list( $method, $route, $params ) ) {
			$this->assertSame( 404, $this->rest( $method, "/wedocs/v1/$route", $params )->get_status(), "$method $route" );
		}
	}

	public function test_the_pages_of_the_list() {
		foreach ( [ 'A', 'B', 'C' ] as $order => $name ) {
			$this->make_faq( "$name question", $this->make_group( $name, $order ) );
		}

		$response = $this->rest( 'GET', '/wedocs/v1/faq-groups', [ 'per_page' => 2, 'page' => 2 ] );
		$this->assertSame( [ 'C' ], wp_list_pluck( $response->get_data(), 'name' ) );
		$this->assertSame( [ '3', '2' ], array_values( array_intersect_key( $response->get_headers(), [ 'X-WP-Total' => 1, 'X-WP-TotalPages' => 1 ] ) ) );
		$this->assertSame( [], $this->rest( 'GET', '/wedocs/v1/faq-groups', [ 'page' => 9 ] )->get_data() );
	}

	/**
	 * Eval 13: queries, with an empty cache as on a new request.
	 */
	public function test_the_list_does_not_run_a_query_per_row() {
		$count = function ( $requests ) {
			global $wpdb;
			$queries = 0;

			foreach ( $requests as $request ) {
				wp_cache_flush();
				wp_set_current_user( get_current_user_id() );
				$before = $wpdb->num_queries;
				$this->assertSame( 200, $this->rest( ...$request )->get_status() );
				$queries += $wpdb->num_queries - $before;
			}

			return $queries;
		};
		$fill  = function ( $groups, $faqs ) {
			for ( $g = 0; $g < $groups; $g++ ) {
				$group = $this->make_group( wp_generate_password( 12, false ), $g, [ 'icon' => $this->make_attachment() ] );

				for ( $f = 0; $f < $faqs; $f++ ) {
					$this->make_faq( "Q$f", $group, $f );
				}
			}
		};

		$fill( 2, 2 );
		$small = $count( [ [ 'GET', '/wedocs/v1/faq-groups' ] ] );
		$fill( 8, 20 );
		$large = $count( [ [ 'GET', '/wedocs/v1/faq-groups' ] ] );

		$old = [ [ 'GET', '/wp/v2/wedocs-faq-groups', [ 'per_page' => 100 ] ] ];

		foreach ( get_terms( [ 'taxonomy' => 'wedocs_faq_group', 'fields' => 'ids', 'hide_empty' => false ] ) as $id ) {
			$old[] = [ 'GET', '/wp/v2/wedocs-faqs', [ 'wedocs-faq-groups' => $id, 'per_page' => 100, 'orderby' => 'menu_order', 'order' => 'asc', 'context' => 'edit' ] ];
		}

		$old = $count( $old );

		if ( getenv( 'WEDOCS_QUERY_REPORT' ) ) {
			fwrite( STDERR, "\nFAQ list: $small queries for 2 groups and 4 questions, $large for 10 and 164; the old screen $old\n" ); // phpcs:ignore
		}

		$this->assertSame( $small, $large );
		$this->assertLessThan( $old, $large );
	}
}
