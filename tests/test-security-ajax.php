<?php
/**
 * Security regression tests: the admin-ajax actions.
 *
 * Numbers in the test docblocks are the invariants of
 * docs/openspec/architecture-revamp/inventory/free-security.md.
 *
 * @package WeDocs
 */

/**
 * Admin-ajax actions, most of them open to visitors with a public nonce.
 */
class WeDocs_Security_Ajax_Test extends WeDocs_Ajax_TestCase {

	/**
	 * Roles that hold no docs capability.
	 *
	 * @var string[]
	 */
	private $low_roles = [ 'subscriber', 'contributor', 'author' ];

	/**
	 * The tree of the inventory notes plus a doc in every other state.
	 *
	 * @return void
	 */
	private function make_docs_in_every_state() {
		$this->make_visibility_tree();
		$this->make_doc( 'DRAFT', 'draft', 0, [ 'post_title' => 'Secret draft' ] );
		$this->make_doc( 'PENDING', 'pending', 0, [ 'post_title' => 'Secret pending' ] );
		$this->make_doc( 'TRASHED', 'publish', 0, [ 'post_title' => 'Secret trashed' ] );
		$this->make_password_doc();
		$this->make_vendor_doc();

		wp_trash_post( $this->docs['TRASHED'] );
	}

	/**
	 * The redirect to the weDocs screen is for the administrator who activated
	 * weDocs. A reader whose request to admin-ajax.php comes first gets an answer.
	 */
	public function test_redirect_after_activation_leaves_ajax_requests_alone() {
		update_option( 'wedocs_activation_redirect', true );

		$result = $this->ajax( 'wedocs_get_docs', [ '_ajax_nonce' => $this->nonce() ] );

		$this->assertTrue( $result['json']['success'] );
		$this->assertNotEmpty( get_option( 'wedocs_activation_redirect' ), 'It still waits for the administrator.' );
	}

	/**
	 * Become a Dokan vendor: a user holding the dokandar capability.
	 *
	 * @return void
	 */
	private function act_as_vendor() {
		$vendor = self::factory()->user->create_and_get( [ 'role' => 'subscriber' ] );
		$vendor->add_cap( 'dokandar' );

		wp_set_current_user( $vendor->ID );
	}

	/**
	 * Ids in the all_docs list of a search-modal response.
	 *
	 * @param array $result Result of ajax().
	 *
	 * @return int[]
	 */
	private function listed_ids( $result ) {
		$this->assertTrue( $result['json']['success'] );

		$ids = array_map( 'intval', wp_list_pluck( $result['json']['data']['all_docs'], 'ID' ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * Invariant 9.
	 */
	public function test_visitor_gets_published_visible_non_vendor_docs_from_the_search_modal_list() {
		$this->make_docs_in_every_state();

		$result = $this->ajax( 'wedocs_get_docs', [ '_ajax_nonce' => $this->nonce() ] );

		$this->assertSame( $this->ids_of( 'PUB', 'PUB_S', 'PW' ), $this->listed_ids( $result ) );
		$this->assertSame( [ 'publish' ], array_values( array_unique( wp_list_pluck( $result['json']['data']['all_docs'], 'post_status' ) ) ) );
	}

	/**
	 * Invariant 9.
	 */
	public function test_low_roles_get_published_visible_non_vendor_docs_from_the_search_modal_list() {
		$this->make_docs_in_every_state();

		foreach ( $this->low_roles as $role ) {
			$this->act_as( $role );

			$result = $this->ajax( 'wedocs_get_docs', [ '_ajax_nonce' => $this->nonce() ] );

			$this->assertSame( $this->ids_of( 'PUB', 'PUB_S', 'PW' ), $this->listed_ids( $result ), $role );
		}
	}

	/**
	 * Invariant 9.
	 */
	public function test_editor_also_gets_draft_and_pending_docs_from_the_search_modal_list() {
		$this->make_docs_in_every_state();
		$this->act_as( 'editor' );

		$ids = $this->listed_ids( $this->ajax( 'wedocs_get_docs', [ '_ajax_nonce' => $this->nonce() ] ) );

		$this->assertContains( $this->docs['DRAFT'], $ids );
		$this->assertContains( $this->docs['PENDING'], $ids );
		$this->assertContains( $this->docs['S_hidden'], $ids );
		$this->assertNotContains( $this->docs['TRASHED'], $ids );
	}

	/**
	 * Invariant 9.
	 */
	public function test_search_modal_list_needs_its_nonce() {
		$this->make_docs_in_every_state();

		foreach ( [ [], [ '_ajax_nonce' => 'wrong' ] ] as $post ) {
			$result = $this->ajax( 'wedocs_get_docs', $post );

			$this->assertSame( 403, $result['status'] );
			$this->assertSame( '-1', $result['body'] );
		}
	}

	/**
	 * Assert that every listed doc carries the six search-modal fields only.
	 *
	 * @param array $result Result of ajax().
	 *
	 * @return void
	 */
	private function assertOnlySearchModalFields( $result ) {
		$this->assertNotEmpty( $result['json']['data']['all_docs'] );

		foreach ( [ 'all_docs', 'parents', 'sections', 'articles' ] as $group ) {
			foreach ( $result['json']['data'][ $group ] ?? [] as $item ) {
				$this->assertSame( [ 'ID', 'post_title', 'post_parent', 'post_status', 'menu_order', 'permalink' ], array_keys( $item ) );
			}
		}

		foreach ( [ 'pw123', '_BODY', 'post_password', 'post_content', 'post_excerpt' ] as $secret ) {
			$this->assertStringNotContainsString( $secret, $result['body'] );
		}
	}

	/**
	 * Invariant 10.
	 */
	public function test_search_modal_list_carries_six_fields_and_no_password_or_body() {
		$this->make_docs_in_every_state();

		foreach ( [ 'guest', 'subscriber', 'editor', 'administrator' ] as $role ) {
			$this->act_as( $role );

			$result = $this->ajax( 'wedocs_get_docs', [ '_ajax_nonce' => $this->nonce() ] );

			$this->assertContains( $this->docs['PW'], $this->listed_ids( $result ), $role );
			$this->assertOnlySearchModalFields( $result );
		}
	}

	/**
	 * Invariant 10.
	 */
	public function test_vendor_search_list_carries_six_fields_and_no_password_or_body() {
		$this->make_vendor_doc( 'VPW', [ 'post_password' => 'pw123' ] );
		$this->act_as_vendor();

		$result = $this->ajax( 'wedocs_get_vendor_docs', [ '_ajax_nonce' => $this->nonce() ] );

		$this->assertSame( [ $this->docs['VPW'] ], $this->listed_ids( $result ) );
		$this->assertOnlySearchModalFields( $result );
	}

	/**
	 * Invariant 11.
	 */
	public function test_visitor_has_no_vendor_docs_action() {
		$this->make_docs_in_every_state();

		$result = $this->ajax( 'wedocs_get_vendor_docs', [ '_ajax_nonce' => $this->nonce() ] );

		$this->assertSame( 400, $result['status'] );
		$this->assertSame( '0', $result['body'] );
	}

	/**
	 * Invariant 11.
	 */
	public function test_users_who_are_neither_vendor_nor_administrator_cannot_list_vendor_docs() {
		$this->make_docs_in_every_state();

		foreach ( array_merge( $this->low_roles, [ 'editor' ] ) as $role ) {
			$this->act_as( $role );

			$result = $this->ajax( 'wedocs_get_vendor_docs', [ '_ajax_nonce' => $this->nonce() ] );

			$this->assertSame( 403, $result['status'], $role );
			$this->assertFalse( $result['json']['success'], $role );
			$this->assertSame( 'Unauthorized access.', $result['json']['data'], $role );
			$this->assertStringNotContainsString( 'Vendor guide', $result['body'], $role );
		}
	}

	/**
	 * Invariant 11.
	 */
	public function test_vendor_docs_action_needs_its_nonce() {
		$this->make_docs_in_every_state();
		$this->act_as_vendor();

		$result = $this->ajax( 'wedocs_get_vendor_docs' );

		$this->assertSame( 403, $result['status'] );
		$this->assertSame( '-1', $result['body'] );
	}

	/**
	 * Invariant 11.
	 */
	public function test_vendor_and_administrator_list_published_vendor_docs_only() {
		$this->make_docs_in_every_state();
		$this->make_vendor_doc( 'V_DRAFT', [ 'post_status' => 'draft' ] );

		$this->act_as_vendor();
		$this->assertSame( [ $this->docs['V'] ], $this->listed_ids( $this->ajax( 'wedocs_get_vendor_docs', [ '_ajax_nonce' => $this->nonce() ] ) ) );

		$this->act_as( 'administrator' );
		$this->assertSame( [ $this->docs['V'] ], $this->listed_ids( $this->ajax( 'wedocs_get_vendor_docs', [ '_ajax_nonce' => $this->nonce() ] ) ) );
	}

	/**
	 * A section that was imported below a vendor doc can lack the flag. It is for vendors all the same.
	 */
	public function test_a_section_without_the_flag_is_listed_with_its_vendor_doc() {
		$this->make_doc( 'PUB' );
		$this->make_doc( 'V_S', 'publish', $this->make_vendor_doc() );
		delete_post_meta( $this->docs['V_S'], '_is_vendor_doc' );
		$this->act_as_vendor();

		$lists = [];

		foreach ( [ 'wedocs_get_docs', 'wedocs_get_vendor_docs' ] as $action ) {
			$lists[ $action ] = $this->listed_ids( $this->ajax( $action, [ '_ajax_nonce' => $this->nonce() ] ) );
			sort( $lists[ $action ] );
		}

		$this->assertSame(
			[
				'wedocs_get_docs'        => [ $this->docs['PUB'] ],
				'wedocs_get_vendor_docs' => [ $this->docs['V'], $this->docs['V_S'] ],
			],
			$lists
		);
	}

	/**
	 * Without a vendor doc the list of the vendor dashboard is empty, and not every doc.
	 */
	public function test_a_site_without_vendor_docs_has_none_to_list() {
		$this->make_doc( 'PUB' );
		$this->act_as_vendor();

		$this->assertSame( [], $this->listed_ids( $this->ajax( 'wedocs_get_vendor_docs', [ '_ajax_nonce' => $this->nonce() ] ) ) );
	}

	/**
	 * Run a Quick Search as the current user.
	 *
	 * @param string $query  Search words.
	 * @param string $format json or html.
	 * @param array  $post   More fields of the request.
	 *
	 * @return array Result of ajax().
	 */
	private function quick_search( $query, $format = 'json', $post = [] ) {
		return $this->ajax(
			'wedocs_quick_search',
			array_merge(
				[
					'_ajax_nonce' => $this->nonce(),
					'query'       => $query,
					'format'      => $format,
					'per_page'    => 50,
				],
				$post
			)
		);
	}

	/**
	 * Invariant 12.
	 */
	public function test_quick_search_finds_published_visible_docs_only() {
		$this->make_docs_in_every_state();
		wp_update_post(
			[
				'ID'         => $this->docs['PUB_S'],
				'post_title' => 'Secret public',
			]
		);

		foreach ( array_merge( [ 'guest' ], $this->low_roles ) as $role ) {
			$this->act_as( $role );

			$result = $this->quick_search( 'Secret' );

			$this->assertTrue( $result['json']['success'], $role );
			$this->assertSame( [ $this->docs['PUB_S'] ], wp_list_pluck( $result['json']['data'], 'id' ), $role );
		}
	}

	/**
	 * Invariant 12.
	 */
	public function test_quick_search_results_carry_a_fixed_field_set_and_no_content() {
		$this->make_docs_in_every_state();

		$result = $this->quick_search( 'Public' );

		$this->assertCount( 2, $result['json']['data'] );

		foreach ( $result['json']['data'] as $item ) {
			$this->assertSame( [ 'id', 'title', 'permalink', 'parent', 'order' ], array_keys( $item ) );
			$this->assertSame( [ 'rendered' ], array_keys( $item['title'] ) );
		}

		$this->assertStringNotContainsString( '_BODY', $result['body'] );
	}

	/**
	 * Invariant 12.
	 */
	public function test_quick_search_html_lists_published_visible_docs_only() {
		$this->require_quick_search_build();
		$this->make_docs_in_every_state();

		$result = $this->quick_search( 'Secret', 'html' );

		$this->assertTrue( $result['json']['success'] );
		$this->assertSame( [], $result['json']['data']['results'] );
		$this->assertStringNotContainsString( 'Secret ', $result['json']['data']['html'] );
		$this->assertStringNotContainsString( '_BODY', $result['body'] );
	}

	/**
	 * Invariant 12.
	 */
	public function test_quick_search_needs_its_nonce() {
		$this->make_docs_in_every_state();

		$result = $this->ajax( 'wedocs_quick_search', [ 'query' => 'Public' ] );

		$this->assertSame( 403, $result['status'] );
		$this->assertSame( '-1', $result['body'] );
	}

	/**
	 * Invariant 12.
	 */
	public function test_quick_search_refuses_a_query_shorter_than_two_characters() {
		$this->make_docs_in_every_state();

		foreach ( [ '', 'P' ] as $query ) {
			$result = $this->quick_search( $query );

			$this->assertFalse( $result['json']['success'] );
			$this->assertStringNotContainsString( 'Public', $result['body'] );
		}
	}

	/**
	 * Invariant 22, the admin-ajax part.
	 */
	public function test_visitor_does_not_find_vendor_docs_through_quick_search() {
		$this->make_vendor_doc( 'V', [ 'post_title' => 'Vendor guide' ] );
		$this->make_doc( 'PUB', 'publish', 0, [ 'post_title' => 'Vendor directory, public' ] );

		$result = $this->quick_search( 'Vendor' );

		$this->assertContains( $this->docs['PUB'], wp_list_pluck( $result['json']['data'], 'id' ) );

		$this->assertNotContains( $this->docs['V'], wp_list_pluck( $result['json']['data'], 'id' ) );
		$this->assertStringNotContainsString( 'Vendor guide', $result['body'] );
	}

	/**
	 * A vendor finds them in the vendor dashboard, and nobody finds them because an add-on lets everybody read them.
	 */
	public function test_who_only_reads_vendor_docs_does_not_find_them_through_quick_search() {
		$vendor_doc = $this->make_vendor_doc( 'V', [ 'post_title' => 'Vendor guide' ] );
		$this->make_doc( 'V_A', 'publish', $vendor_doc, [ 'post_title' => 'Vendor article' ] );
		delete_post_meta( $this->docs['V_A'], '_is_vendor_doc' );
		$this->make_doc( 'PUB', 'publish', 0, [ 'post_title' => 'Vendor directory, public' ] );
		get_userdata( $this->user_id( 'subscriber' ) )->add_cap( 'dokandar' );

		$this->act_as( 'subscriber' );
		$this->assertSame( [ $this->docs['PUB'] ], wp_list_pluck( $this->quick_search( 'Vendor' )['json']['data'], 'id' ) );

		add_filter( 'wedocs_can_read_vendor_docs', '__return_true' );
		$this->act_as( 'guest' );
		$this->assertSame( [ $this->docs['PUB'] ], wp_list_pluck( $this->quick_search( 'Vendor' )['json']['data'], 'id' ) );
	}

	/**
	 * Invariant 22, the admin-ajax part.
	 */
	public function test_editor_finds_vendor_docs_through_quick_search() {
		$this->make_vendor_doc( 'V', [ 'post_title' => 'Vendor guide' ] );
		$this->act_as( 'editor' );

		$this->assertSame( [ $this->docs['V'] ], wp_list_pluck( $this->quick_search( 'Vendor' )['json']['data'], 'id' ) );
	}

	/**
	 * Fail a test that renders the Quick Search results when the plugin was
	 * not built, or was built from other sources.
	 *
	 * The handler reads the copy the build makes of the template, and the
	 * build folder is not in the repository. Skipping would report escaping
	 * that was never checked as fine, and so would checking an old copy.
	 *
	 * @return void
	 */
	private function require_quick_search_build() {
		$source = dirname( __DIR__ ) . '/src/blocks/QuickSearch/templates/search-results.php';
		$built  = dirname( __DIR__ ) . '/assets/dist/blocks/QuickSearch/templates/search-results.php';

		$this->assertFileExists( $built, 'The Quick Search answers with a template from assets/dist, which is missing. Build the plugin first (pnpm install && pnpm run build), then run the tests again.' );
		$this->assertFileEquals( $source, $built, 'assets/dist holds another copy of the Quick Search template than src. Build the plugin again (pnpm run build), then run the tests again.' );
	}

	/**
	 * Invariant 43.
	 */
	public function test_quick_search_html_escapes_markup_in_a_doc_title() {
		$this->require_quick_search_build();

		// An administrator may save unfiltered HTML, so the title is stored as typed.
		$this->act_as( 'administrator' );
		$this->make_doc( 'XSS', 'publish', 0, [ 'post_title' => 'Setup <img src=x onerror=alert(1)>' ] );
		$this->assertStringContainsString( '<img', get_post( $this->docs['XSS'] )->post_title );

		$this->act_as( 'guest' );

		$html = $this->quick_search( 'Setup', 'html' )['json']['data']['html'];

		$this->assertStringContainsString( '&lt;img src=x onerror=alert(1)&gt;', $html );
		$this->assertStringNotContainsString( '<img src=x', $html );
		$this->assertStringContainsString( '<mark class="wedocs-mark">Setup</mark>', $html );
	}

	/**
	 * Invariant 43.
	 */
	public function test_quick_search_html_escapes_a_query_that_is_markup() {
		$this->require_quick_search_build();

		$this->act_as( 'administrator' );
		$this->make_doc( 'XSS', 'publish', 0, [ 'post_title' => 'Setup <img src=x onerror=alert(1)>' ] );
		$this->act_as( 'guest' );

		foreach ( [ 'onerror=alert(1)>', 'img src=x', 'x onerror' ] as $query ) {
			$html = $this->quick_search( $query, 'html' )['json']['data']['html'];

			$this->assertStringContainsString( '<mark class="wedocs-mark">', $html, $query );
			$this->assertStringNotContainsString( '<img src=x', $html, $query );
			$this->assertStringNotContainsString( 'onerror=alert(1)>', $html, $query );
		}
	}

	/**
	 * Invariant 43. With the featured image the title is also the image's
	 * description, inside an attribute.
	 */
	public function test_quick_search_html_escapes_markup_in_a_doc_title_used_as_image_description() {
		$this->require_quick_search_build();

		$this->act_as( 'administrator' );
		$this->make_doc( 'XSS', 'publish', 0, [ 'post_title' => 'Setup <img src=x onerror=alert(1)>' ] );
		set_post_thumbnail(
			$this->docs['XSS'],
			self::factory()->attachment->create(
				[
					'file'           => 'picture.jpg',
					'post_mime_type' => 'image/jpeg',
				]
			)
		);
		$this->act_as( 'guest' );

		$html = $this->quick_search( 'Setup', 'html', [ 'result_image_type' => 'featured' ] )['json']['data']['html'];

		$this->assertStringContainsString( 'alt="Setup &lt;img src=x onerror=alert(1)&gt;"', $html );
		$this->assertStringNotContainsString( '<img src=x', $html );
	}

	/**
	 * Invariant 43, the same template. The request brings the styles of the
	 * result list; none of them gets out of the attribute it is printed in.
	 */
	public function test_quick_search_html_escapes_styles_sent_with_the_request() {
		$this->require_quick_search_build();

		$this->make_doc( 'ROOT', 'publish', 0, [ 'post_title' => 'Setup guide' ] );
		$this->make_doc( 'SECTION', 'publish', $this->docs['ROOT'], [ 'post_title' => 'Setup section' ] );
		$this->make_doc( 'ARTICLE', 'publish', $this->docs['SECTION'], [ 'post_title' => 'Setup article' ] );

		$markup = 'red" onfocus="alert(1)"><script>alert(2)</script>';
		$sides  = array_fill_keys( [ 'top', 'right', 'bottom', 'left' ], $markup );
		$styles = array_fill_keys(
			[ 'listItemBorderWidth', 'listItemBorderColor', 'listItemBorderRadius', 'listItemIconBackgroundColor', 'listItemIconColor', 'listItemTextColor', 'docLabelColor', 'sectionLabelColor', 'articleLabelColor' ],
			$markup
		);

		$styles['listItemPadding'] = $sides;
		$styles['listItemMargin']  = $sides;
		// This one is printed in a style attribute and inside a script string.
		$styles['listItemBackgroundColor'] = "x');alert(3);//" . $markup;

		$html = $this->quick_search( 'Setup', 'html', [ 'modal_styles' => $styles ] )['json']['data']['html'];

		// Per result: 8 sides, 6 list styles, the background twice, one label colour twice.
		$this->assertSame( 3 * 18, substr_count( $html, 'red&quot; onfocus=&quot;alert(1)&quot;&gt;&lt;script&gt;alert(2)&lt;/script&gt;' ) );
		$this->assertStringNotContainsString( 'onfocus="alert(1)"', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( "x');alert(3)", $html );
	}

	/**
	 * Send the classic doc feedback form.
	 *
	 * @param int   $doc_id Doc id.
	 * @param array $post   Fields that replace the defaults.
	 *
	 * @return array Result of ajax().
	 */
	private function contact_feedback( $doc_id, $post = [] ) {
		return $this->ajax(
			'wedocs_contact_feedback',
			array_merge(
				[
					'_ajax_nonce' => $this->nonce(),
					'name'        => 'Reader',
					'email'       => 'reader@example.org',
					'subject'     => 'A question',
					'message'     => 'Hello',
					'doc_id'      => $doc_id,
				],
				$post
			)
		);
	}

	/**
	 * Invariant 29.
	 */
	public function test_doc_feedback_form_sends_five_mails_an_hour_per_address() {
		$this->make_doc( 'PUB' );

		for ( $i = 1; $i <= 5; $i++ ) {
			$this->assertTrue( $this->contact_feedback( $this->docs['PUB'] )['json']['success'], "call $i" );
		}

		$this->assertCount( 5, $this->sent_mails() );

		$sixth = $this->contact_feedback( $this->docs['PUB'] );

		$this->assertFalse( $sixth['json']['success'] );
		$this->assertStringContainsString( 'Too many requests', $sixth['json']['data'] );
		$this->assertCount( 5, $this->sent_mails() );
	}

	/**
	 * Invariant 35. The allowance belongs to the address of the connection:
	 * a header the visitor writes does not buy a new one, another address has
	 * its own, and each form counts for itself.
	 */
	public function test_allowance_is_counted_per_connection_address_and_per_form() {
		$this->make_doc( 'PUB' );

		for ( $i = 1; $i <= 5; $i++ ) {
			$this->assertTrue( $this->contact_feedback( $this->docs['PUB'] )['json']['success'], "call $i" );
		}

		foreach ( [ 'HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'HTTP_X_REAL_IP', 'HTTP_CF_CONNECTING_IP' ] as $header ) {
			$_SERVER[ $header ] = '198.51.100.9';

			$refused = $this->contact_feedback( $this->docs['PUB'] );

			unset( $_SERVER[ $header ] );

			$this->assertFalse( $refused['json']['success'], $header );
		}

		$this->assertCount( 5, $this->sent_mails() );

		// Another form, same address.
		$this->assertTrue( $this->helpful_feedback( $this->docs['PUB'] )['json']['success'] );

		// The same form, another address.
		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';

		$this->assertTrue( $this->contact_feedback( $this->docs['PUB'] )['json']['success'] );
		$this->assertCount( 6, $this->sent_mails() );
	}

	/**
	 * Invariant 35. The hour starts with the first request and does not start
	 * again with every later one.
	 *
	 * Harness: nothing can move the clock, so the test moves the start of the
	 * hour that the limiter stored. It takes the name of that record from the
	 * limiter, and knows that the record holds its start under 'start'.
	 */
	public function test_allowance_comes_back_an_hour_after_the_first_request() {
		$this->make_doc( 'PUB' );

		$stored = [];

		add_action(
			// The name of this action before WordPress 6.8.
			version_compare( get_bloginfo( 'version' ), '6.8', '<' ) ? 'setted_transient' : 'set_transient',
			static function ( $name, $value, $expiration ) use ( &$stored ) {
				$stored[] = [ $name, $value, $expiration ];
			},
			10,
			3
		);

		$this->assertTrue( $this->contact_feedback( $this->docs['PUB'] )['json']['success'] );
		$this->assertCount( 1, $stored );
		$this->assertSame( HOUR_IN_SECONDS, $stored[0][2] );

		list( $name, $record ) = $stored[0];

		$this->assertArrayHasKey( 'start', $record );

		// 59 minutes later.
		$record['start'] -= 59 * MINUTE_IN_SECONDS;
		set_transient( $name, $record, MINUTE_IN_SECONDS );

		$stored = [];

		$this->assertTrue( $this->contact_feedback( $this->docs['PUB'] )['json']['success'] );
		$this->assertCount( 1, $stored );
		$this->assertSame( $name, $stored[0][0] );
		$this->assertSame( $record['start'], $stored[0][1]['start'] );
		$this->assertLessThanOrEqual( MINUTE_IN_SECONDS, $stored[0][2] );
		$this->assertGreaterThan( 0, $stored[0][2] );
	}

	/**
	 * Invariant 29.
	 */
	public function test_doc_feedback_form_needs_its_nonce() {
		$this->make_doc( 'PUB' );

		$result = $this->contact_feedback( $this->docs['PUB'], [ '_ajax_nonce' => '' ] );

		$this->assertSame( 403, $result['status'] );
		$this->assertSame( '-1', $result['body'] );
		$this->assertCount( 0, $this->sent_mails() );
	}

	/**
	 * Send the Need More Help form of a widget.
	 *
	 * @param array $post Fields that replace the defaults.
	 *
	 * @return array Result of ajax().
	 */
	private function need_help( $post = [] ) {
		return $this->ajax(
			'wedocs_need_help_submit',
			array_merge(
				[
					'widget_id' => 'abc123',
					'nonce'     => $this->nonce( 'wedocs_need_help_abc123' ),
					'message'   => 'hi',
				],
				$post
			)
		);
	}

	/**
	 * Invariant 30.
	 */
	public function test_need_help_form_never_mails_an_address_from_the_request() {
		$result = $this->need_help(
			[
				'recipient_email' => 'evil@x.test',
				'recipient'       => 'evil@x.test',
				'to'              => 'evil@x.test',
				'email'           => 'visitor@example.org',
			]
		);

		$mails = $this->sent_mails();

		$this->assertTrue( $result['json']['success'] );
		$this->assertCount( 1, $mails );
		$this->assertSame( [ get_option( 'admin_email' ) ], wp_list_pluck( $mails[0]['to'], 0 ) );
		$this->assertSame( [], $mails[0]['cc'] );
		$this->assertSame( [], $mails[0]['bcc'] );
		$this->assertStringNotContainsString( 'evil@x.test', $mails[0]['header'] );
	}

	/**
	 * Invariant 30.
	 */
	public function test_need_help_form_sends_five_mails_an_hour_per_address() {
		for ( $i = 1; $i <= 5; $i++ ) {
			$this->assertTrue( $this->need_help()['json']['success'], "call $i" );
		}

		$sixth = $this->need_help();

		$this->assertFalse( $sixth['json']['success'] );
		$this->assertStringContainsString( 'Too many requests', $sixth['json']['data']['message'] );
		$this->assertCount( 5, $this->sent_mails() );
	}

	/**
	 * Invariant 30.
	 */
	public function test_need_help_form_needs_the_nonce_of_its_widget() {
		foreach ( [ 'wrong', '', $this->nonce( 'wedocs_need_help_other' ), $this->nonce() ] as $nonce ) {
			$result = $this->need_help( [ 'nonce' => $nonce ] );

			$this->assertFalse( $result['json']['success'] );
			$this->assertSame( 'Security check failed.', $result['json']['data']['message'] );
		}

		$this->assertCount( 0, $this->sent_mails() );
	}

	/**
	 * Send the text of a "not helpful" answer.
	 *
	 * @param int    $post_id  Post id.
	 * @param string $feedback Text.
	 *
	 * @return array Result of ajax().
	 */
	private function helpful_feedback( $post_id, $feedback = 'x' ) {
		return $this->ajax(
			'wedocs_helpful_feedback',
			[
				'nonce'    => $this->nonce( 'wedocs_helpful_vote' ),
				'post_id'  => $post_id,
				'feedback' => $feedback,
			]
		);
	}

	/**
	 * Invariant 31.
	 */
	public function test_helpful_feedback_text_is_stored_on_docs_only() {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );

		$result = $this->helpful_feedback( $page );

		$this->assertFalse( $result['json']['success'] );
		$this->assertSame( 'Invalid post type.', $result['json']['data']['message'] );
		$this->assertSame( [], get_post_meta( $page, '_wedocs_helpful_feedback' ) );
	}

	/**
	 * Invariant 31.
	 */
	public function test_helpful_feedback_text_is_stored_five_times_an_hour_per_address_without_markup() {
		$this->make_doc( 'PUB' );

		for ( $i = 1; $i <= 5; $i++ ) {
			$this->assertTrue( $this->helpful_feedback( $this->docs['PUB'], '<script>a</script>hi <b onmouseover=alert(1)>there</b>' )['json']['success'], "call $i" );
		}

		$sixth = $this->helpful_feedback( $this->docs['PUB'], 'again' );
		$rows  = get_post_meta( $this->docs['PUB'], '_wedocs_helpful_feedback', true );

		$this->assertFalse( $sixth['json']['success'] );
		$this->assertStringContainsString( 'Too many requests', $sixth['json']['data']['message'] );
		$this->assertCount( 5, $rows );

		foreach ( $rows as $row ) {
			$this->assertSame( wp_strip_all_tags( $row['feedback'] ), $row['feedback'] );
			$this->assertStringNotContainsString( '<', $row['feedback'] );
		}
	}

	/**
	 * Invariant 31.
	 */
	public function test_helpful_feedback_text_needs_its_nonce() {
		$this->make_doc( 'PUB' );

		$result = $this->ajax(
			'wedocs_helpful_feedback',
			[
				'post_id'  => $this->docs['PUB'],
				'feedback' => 'x',
			]
		);

		$this->assertSame( 403, $result['status'] );
		$this->assertSame( '-1', $result['body'] );
		$this->assertSame( [], get_post_meta( $this->docs['PUB'], '_wedocs_helpful_feedback' ) );
	}

	/**
	 * Send a vote from the classic feedback buttons.
	 *
	 * @param int    $post_id Post id.
	 * @param string $type    positive or negative.
	 * @param array  $cookies Cookies sent with the request.
	 *
	 * @return array Result of ajax().
	 */
	private function classic_vote( $post_id, $type = 'positive', $cookies = [] ) {
		return $this->ajax(
			'wedocs_ajax_feedback',
			[
				'_ajax_nonce' => $this->nonce(),
				'post_id'     => $post_id,
				'type'        => $type,
			],
			$cookies
		);
	}

	/**
	 * Invariant 32.
	 */
	public function test_classic_vote_is_counted_on_docs_only() {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );

		$result = $this->classic_vote( $page );

		$this->assertFalse( $result['json']['success'] );
		$this->assertSame( 'Invalid post.', $result['json']['data'] );
		$this->assertSame( [], get_post_meta( $page, 'positive' ) );
	}

	/**
	 * Invariant 32.
	 */
	public function test_classic_vote_type_cannot_name_another_meta_key() {
		$this->make_doc( 'PUB' );

		$before = get_post_meta( $this->docs['PUB'] );

		foreach ( [ '_edit_lock', '_wedocs_ai_summary', '_is_vendor_doc', 'wedocs_contributors' ] as $type ) {
			$this->classic_vote( $this->docs['PUB'], $type );

			$this->assertSame( $before, get_post_meta( $this->docs['PUB'] ), $type );
		}
	}

	/**
	 * Invariant 32. The Set-Cookie header itself cannot be read in a CLI run.
	 */
	public function test_classic_vote_counts_once_per_cookie() {
		$this->make_doc( 'PUB' );

		$this->assertTrue( $this->classic_vote( $this->docs['PUB'] )['json']['success'] );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], 'positive', true ) );

		$again = $this->classic_vote( $this->docs['PUB'], 'positive', [ 'wedocs_response' => (string) $this->docs['PUB'] ] );

		$this->assertFalse( $again['json']['success'] );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], 'positive', true ) );
	}

	/**
	 * Invariant 32.
	 */
	public function test_classic_vote_needs_its_nonce() {
		$this->make_doc( 'PUB' );

		$result = $this->ajax(
			'wedocs_ajax_feedback',
			[
				'post_id' => $this->docs['PUB'],
				'type'    => 'positive',
			]
		);

		$this->assertSame( 403, $result['status'] );
		$this->assertSame( [], get_post_meta( $this->docs['PUB'], 'positive' ) );
	}

	/**
	 * The two "Was this helpful" vote actions and the nonce each one checks.
	 *
	 * @return array[]
	 */
	public function data_helpful_vote_actions() {
		return [
			'helpful vote block'    => [ 'wedocs_helpful_vote', 'wedocs_helpful_vote' ],
			'helpful feedback vote' => [ 'wedocs_helpful_feedback_vote', 'wedocs_helpful_feedback_nonce' ],
		];
	}

	/**
	 * Send a "Was this helpful" vote.
	 *
	 * @param string $action       Ajax action.
	 * @param string $nonce_action Nonce action.
	 * @param int    $post_id      Post id.
	 * @param string $vote         yes or no.
	 * @param array  $cookies      Cookies sent with the request.
	 *
	 * @return array Result of ajax().
	 */
	private function helpful_vote( $action, $nonce_action, $post_id, $vote = 'yes', $cookies = [] ) {
		return $this->ajax(
			$action,
			[
				'nonce'   => $this->nonce( $nonce_action ),
				'post_id' => $post_id,
				'vote'    => $vote,
			],
			$cookies
		);
	}

	/**
	 * Invariant 33.
	 *
	 * @dataProvider data_helpful_vote_actions
	 *
	 * @param string $action       Ajax action.
	 * @param string $nonce_action Nonce action.
	 */
	public function test_visitor_votes_once_per_address_even_without_the_cookie( $action, $nonce_action ) {
		$this->make_doc( 'PUB' );

		$first  = $this->helpful_vote( $action, $nonce_action, $this->docs['PUB'] );
		$second = $this->helpful_vote( $action, $nonce_action, $this->docs['PUB'] );

		$this->assertTrue( $first['json']['success'] );
		$this->assertFalse( $second['json']['success'] );
		$this->assertTrue( $second['json']['data']['already_voted'] );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], 'positive', true ) );
	}

	/**
	 * Invariant 33 and 35.
	 *
	 * @dataProvider data_helpful_vote_actions
	 *
	 * @param string $action       Ajax action.
	 * @param string $nonce_action Nonce action.
	 */
	public function test_visitor_cannot_vote_again_by_sending_a_forwarded_address( $action, $nonce_action ) {
		$this->make_doc( 'PUB' );

		$this->helpful_vote( $action, $nonce_action, $this->docs['PUB'] );

		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.9';
		$_SERVER['HTTP_CLIENT_IP']       = '198.51.100.10';

		$second = $this->helpful_vote( $action, $nonce_action, $this->docs['PUB'] );

		unset( $_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_CLIENT_IP'] );

		$this->assertTrue( $second['json']['data']['already_voted'] );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], 'positive', true ) );
	}

	/**
	 * Invariant 33.
	 *
	 * @dataProvider data_helpful_vote_actions
	 *
	 * @param string $action       Ajax action.
	 * @param string $nonce_action Nonce action.
	 */
	public function test_visitor_at_another_address_can_vote( $action, $nonce_action ) {
		$this->make_doc( 'PUB' );

		$this->helpful_vote( $action, $nonce_action, $this->docs['PUB'] );

		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';

		$this->assertTrue( $this->helpful_vote( $action, $nonce_action, $this->docs['PUB'], 'no' )['json']['success'] );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], 'negative', true ) );
	}

	/**
	 * Invariant 33. The visitor's address is not written to the doc's meta.
	 *
	 * @dataProvider data_helpful_vote_actions
	 *
	 * @param string $action       Ajax action.
	 * @param string $nonce_action Nonce action.
	 */
	public function test_visitor_vote_is_not_recorded_in_post_meta( $action, $nonce_action ) {
		$this->make_doc( 'PUB' );

		$this->helpful_vote( $action, $nonce_action, $this->docs['PUB'] );

		$this->assertSame( [ 'positive' ], array_keys( get_post_meta( $this->docs['PUB'] ) ) );
	}

	/**
	 * Invariant 33. Votes recorded by older versions still count.
	 *
	 * @dataProvider data_helpful_vote_actions
	 *
	 * @param string $action       Ajax action.
	 * @param string $nonce_action Nonce action.
	 */
	public function test_vote_recorded_by_an_older_version_still_blocks_the_address( $action, $nonce_action ) {
		$this->make_doc( 'PUB' );
		update_post_meta( $this->docs['PUB'], 'wedocs_helpful_vote_ip_' . md5( $_SERVER['REMOTE_ADDR'] ), 'yes' );

		$result = $this->helpful_vote( $action, $nonce_action, $this->docs['PUB'] );

		$this->assertTrue( $result['json']['data']['already_voted'] );
		$this->assertSame( [], get_post_meta( $this->docs['PUB'], 'positive' ) );
	}

	/**
	 * Invariant 33.
	 *
	 * @dataProvider data_helpful_vote_actions
	 *
	 * @param string $action       Ajax action.
	 * @param string $nonce_action Nonce action.
	 */
	public function test_logged_in_user_votes_once( $action, $nonce_action ) {
		$this->make_doc( 'PUB' );
		$this->act_as( 'subscriber' );

		$this->assertTrue( $this->helpful_vote( $action, $nonce_action, $this->docs['PUB'] )['json']['success'] );

		// Another address does not give the same user a second vote.
		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';

		$second = $this->helpful_vote( $action, $nonce_action, $this->docs['PUB'] );

		$this->assertTrue( $second['json']['data']['already_voted'] );
		$this->assertSame( '1', get_post_meta( $this->docs['PUB'], 'positive', true ) );
	}

	/**
	 * Invariant 33.
	 *
	 * @dataProvider data_helpful_vote_actions
	 *
	 * @param string $action       Ajax action.
	 * @param string $nonce_action Nonce action.
	 */
	public function test_helpful_vote_is_counted_on_docs_only( $action, $nonce_action ) {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );

		$result = $this->helpful_vote( $action, $nonce_action, $page );

		$this->assertFalse( $result['json']['success'] );
		$this->assertSame( 'Invalid post type.', $result['json']['data']['message'] );
		$this->assertSame( [], get_post_meta( $page, 'positive' ) );
	}

	/**
	 * Invariant 33.
	 *
	 * @dataProvider data_helpful_vote_actions
	 *
	 * @param string $action       Ajax action.
	 * @param string $nonce_action Nonce action.
	 */
	public function test_helpful_vote_must_be_yes_or_no( $action, $nonce_action ) {
		$this->make_doc( 'PUB' );

		foreach ( [ 'maybe', '', '_edit_lock' ] as $vote ) {
			$result = $this->helpful_vote( $action, $nonce_action, $this->docs['PUB'], $vote );

			$this->assertFalse( $result['json']['success'], $vote );
			$this->assertSame( [], get_post_meta( $this->docs['PUB'] ), $vote );
		}
	}

	/**
	 * Invariant 33.
	 *
	 * @dataProvider data_helpful_vote_actions
	 *
	 * @param string $action Ajax action.
	 */
	public function test_helpful_vote_needs_its_own_nonce( $action ) {
		$this->make_doc( 'PUB' );

		foreach ( [ '', 'wrong', $this->nonce() ] as $nonce ) {
			$result = $this->ajax(
				$action,
				[
					'nonce'   => $nonce,
					'post_id' => $this->docs['PUB'],
					'vote'    => 'yes',
				]
			);

			$this->assertNotSame( true, $result['json']['success'] ?? null );
			$this->assertSame( [], get_post_meta( $this->docs['PUB'], 'positive' ) );
		}
	}

	/**
	 * Invariant 52.
	 */
	public function test_docs_grid_load_more_needs_its_nonce() {
		$this->make_doc( 'PUB' );

		foreach ( [ [], [ 'nonce' => $this->nonce() ] ] as $post ) {
			$result = $this->ajax( 'wedocs_load_more_docs', array_merge( [ 'page' => 1 ], $post ) );

			$this->assertSame( 403, $result['status'] );
			$this->assertSame( '-1', $result['body'] );
		}
	}

	/**
	 * Run the DocsGrid load-more action as a visitor who tries to shape the
	 * query, and return the docs the action selected.
	 *
	 * The action is followed up to the docs it selects (WordPress hands every
	 * query result to the "the_posts" filter). It needs Elementor, whose stand-in
	 * cannot be unloaded: each test runs in a process of its own.
	 *
	 * @return WP_Query|null The query the action ran.
	 */
	private function load_more_as_a_visitor_shaping_the_query() {
		require_once __DIR__ . '/support/fake-elementor.php';

		$selected = null;

		add_filter(
			'the_posts',
			static function ( $posts, $query ) use ( &$selected ) {
				if ( 'docs' === $query->get( 'post_type' ) && 0 === $query->get( 'post_parent' ) ) {
					$selected = $query;
				}

				return $posts;
			},
			10,
			2
		);

		$this->ajax(
			'wedocs_load_more_docs',
			[
				'nonce'          => $this->nonce( 'wedocs_load_more' ),
				'page'           => 1,
				'posts_per_page' => -1,
				'post_status'    => 'draft',
				'docsPerPage'    => 999,
				'excludeDocs'    => [ $this->docs['PUB'] ],
				'orderBy'        => 'rand',
				'settings'       => [
					'docsPerPage' => 999,
					'excludeDocs' => [ $this->docs['PUB'] ],
				],
			]
		);

		return $selected;
	}

	/**
	 * Invariant 52.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_docs_grid_load_more_ignores_query_settings_from_the_request() {
		$this->make_doc( 'PUB' );
		$this->make_doc( 'DRAFT_ROOT', 'draft' );
		$this->make_doc( 'PRIVATE_ROOT', 'private' );
		$this->make_doc( 'SECTION', 'publish', $this->docs['PUB'] );

		for ( $i = 1; $i <= 12; $i++ ) {
			$this->make_doc( 'ROOT' . $i );
		}

		$query = $this->load_more_as_a_visitor_shaping_the_query();

		$this->assertInstanceOf( 'WP_Query', $query );

		$ids = wp_list_pluck( $query->posts, 'ID' );

		$this->assertCount( 9, $ids );
		$this->assertContains( $this->docs['PUB'], $ids );
		$this->assertNotContains( $this->docs['DRAFT_ROOT'], $ids );
		$this->assertNotContains( $this->docs['PRIVATE_ROOT'], $ids );
		$this->assertNotContains( $this->docs['SECTION'], $ids );
		$this->assertSame( [ 'publish' ], array_values( array_unique( wp_list_pluck( $query->posts, 'post_status' ) ) ) );
		$this->assertSame( 'menu_order', $query->get( 'orderby' ) );
	}

	/**
	 * Invariant 52 and 22.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_docs_grid_load_more_leaves_vendor_docs_out() {
		$this->make_doc( 'PUB' );
		$this->make_vendor_doc();

		$query = $this->load_more_as_a_visitor_shaping_the_query();

		$this->assertInstanceOf( 'WP_Query', $query );
		$this->assertContains( $this->docs['PUB'], wp_list_pluck( $query->posts, 'ID' ) );

		$this->assertNotContains( $this->docs['V'], wp_list_pluck( $query->posts, 'ID' ) );
	}

	/**
	 * The action notes that the promotion of today is closed, and writes no other option.
	 */
	public function test_only_an_administrator_with_a_nonce_dismisses_the_promotional_offer() {
		$action = 'wedocs_dismiss_promotional_offer_notice';
		$option = 'wedocs_test_offer';

		set_transient( WEDOCS_PROMO_KEY, wp_json_encode( [ 'key' => $option ] ) );

		foreach ( [ 'subscriber', 'author', 'editor' ] as $role ) {
			$this->act_as( $role );

			$answer = $this->ajax( $action, [ '_wpnonce' => $this->nonce( 'wedocs-ajax' ), 'dismissed' => 1, 'option_name' => $option ] );

			$this->assertFalse( $answer['json']['success'], $role );
			$this->assertFalse( get_option( $option ), $role );
		}

		$this->act_as( 'administrator' );

		foreach ( [ [], [ '_wpnonce' => 'wrong' ] ] as $nonce ) {
			$answer = $this->ajax( $action, $nonce + [ 'dismissed' => 1, 'option_name' => $option ] );

			$this->assertFalse( $answer['json']['success'] );
			$this->assertFalse( get_option( $option ) );
		}

		$this->ajax( $action, [ '_wpnonce' => $this->nonce( 'wedocs-ajax' ), 'dismissed' => 1, 'option_name' => $option ] );

		$this->assertSame( 'hide', get_option( $option ) );

		$this->ajax( $action, [ '_wpnonce' => $this->nonce( 'wedocs-ajax' ), 'dismissed' => 1, 'option_name' => 'no_such_offer' ] );

		$this->assertFalse( get_option( 'no_such_offer' ) );
	}

	/**
	 * Every action that takes feedback on a doc, with the fields it needs next to the ID.
	 *
	 * @return array[] Action, name of the ID field, nonce field, nonce action, other fields.
	 */
	public function data_feedback_actions() {
		return [
			'classic vote'    => [ 'wedocs_ajax_feedback', 'post_id', '_ajax_nonce', 'wedocs-ajax', [ 'type' => 'positive' ] ],
			'block vote'      => [ 'wedocs_helpful_feedback_vote', 'post_id', 'nonce', 'wedocs_helpful_feedback_nonce', [ 'vote' => 'yes' ] ],
			'Elementor vote'  => [ 'wedocs_helpful_vote', 'post_id', 'nonce', 'wedocs_helpful_vote', [ 'vote' => 'yes' ] ],
			'Elementor text'  => [ 'wedocs_helpful_feedback', 'post_id', 'nonce', 'wedocs_helpful_vote', [ 'feedback' => 'More pictures' ] ],
			'contact form'    => [ 'wedocs_contact_feedback', 'doc_id', '_ajax_nonce', 'wedocs-ajax', [ 'name' => 'R', 'email' => 'r@example.org', 'subject' => 'S', 'message' => 'M' ] ],
		];
	}

	/**
	 * The actions follow the rule of wedocs/v1/feedback: a published or private
	 * doc that the reader can read. Votes take no other post, the form a page too.
	 *
	 * @dataProvider data_feedback_actions
	 */
	public function test_feedback_is_taken_on_a_doc_the_reader_may_read_only( $action, $id_field, $nonce_field, $nonce, $fields ) {
		$this->make_docs_in_every_state();
		// The contact form can stand on a page, once visitors can open that page.
		$this->docs['PAGE'] = self::factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'wedocs_contact_feedback' === $action ? 'draft' : 'publish',
			]
		);

		$readable = [
			'guest'      => [ 'PUB', 'PUB_S', 'PW' ],
			'subscriber' => [ 'PUB', 'PUB_S', 'PW' ],
			'editor'     => [ 'PUB', 'P_priv', 'S_hidden' ],
		];
		$closed   = [
			'guest'      => [ 'DRAFT', 'PENDING', 'TRASHED', 'P_priv', 'S_hidden', 'A_hidden', 'S_hidden_draft', 'PAGE' ],
			'subscriber' => [ 'DRAFT', 'PENDING', 'TRASHED', 'P_priv', 'S_hidden', 'A_hidden', 'S_hidden_draft', 'PAGE' ],
			'editor'     => [ 'DRAFT', 'PENDING', 'TRASHED', 'PAGE' ],
		];
		$ask      = function ( $name ) use ( $action, $id_field, $nonce_field, $nonce, $fields ) {
			return $this->ajax( $action, [ $id_field => $this->docs[ $name ], $nonce_field => $this->nonce( $nonce ) ] + $fields )['json']['success'];
		};

		foreach ( $readable as $role => $names ) {
			// Its own address: each role has the whole allowance.
			$_SERVER['REMOTE_ADDR'] = '203.0.113.' . ( 20 + strlen( $role ) );
			$this->act_as( $role );

			foreach ( $closed[ $role ] as $name ) {
				$before = [ get_post_meta( $this->docs[ $name ] ), count( $this->sent_mails() ) ];

				$this->assertFalse( $ask( $name ), "$role $name" );
				$this->assertSame( $before, [ get_post_meta( $this->docs[ $name ] ), count( $this->sent_mails() ) ], "$role $name" );
			}

			foreach ( $names as $name ) {
				$before = [ get_post_meta( $this->docs[ $name ] ), count( $this->sent_mails() ) ];

				$this->assertTrue( $ask( $name ), "$role $name" );
				$this->assertNotSame( $before, [ get_post_meta( $this->docs[ $name ] ), count( $this->sent_mails() ) ], "$role $name" );
			}
		}
	}

	/**
	 * Votes of all three actions share one allowance per address.
	 */
	public function test_votes_are_limited_per_address() {
		$this->make_doc( 'PUB' );
		$this->make_doc( 'OTHER' );
		$allowance = [ 'count' => 59, 'start' => time() ];
		set_transient( 'wedocs_rl_doc_vote_' . md5( '203.0.113.7' ), $allowance, HOUR_IN_SECONDS );

		$this->assertTrue( $this->classic_vote( $this->docs['PUB'] )['json']['success'] );
		$this->assertStringContainsString( 'Too many requests', $this->classic_vote( $this->docs['OTHER'] )['json']['data'] );

		foreach ( $this->data_helpful_vote_actions() as list( $action, $nonce ) ) {
			$this->assertStringContainsString( 'Too many requests', $this->helpful_vote( $action, $nonce, $this->docs['OTHER'] )['json']['data']['message'] );
		}

		$this->assertSame( [], get_post_meta( $this->docs['OTHER'], 'positive' ) );
	}

	/**
	 * A form that is on no doc is mailed too, without a doc to name.
	 */
	public function test_the_contact_form_works_where_there_is_no_doc() {
		$this->assertTrue( $this->contact_feedback( 0 )['json']['success'] );

		// The "Need More Help" block on a page of the site.
		$this->assertTrue( $this->contact_feedback( self::factory()->post->create( [ 'post_type' => 'page' ] ) )['json']['success'] );
		$this->assertFalse(
			$this->contact_feedback(
				self::factory()->post->create(
					[
						'post_type'   => 'page',
						'post_status' => 'draft',
					]
				)
			)['json']['success']
		);
		$this->assertCount( 2, $this->sent_mails() );
	}

	/**
	 * Whoever edits docs finds unpublished ones, but not a draft they may not open.
	 */
	public function test_the_search_modal_list_leaves_out_a_draft_the_user_may_not_open() {
		$this->make_docs_in_every_state();
		$user = self::factory()->user->create_and_get( [ 'role' => 'subscriber' ] );
		$user->add_cap( 'edit_docs' );
		wp_set_current_user( $user->ID );
		$own = $this->make_doc( 'OWN', 'draft', 0, [ 'post_author' => $user->ID ] );

		$result = $this->ajax( 'wedocs_get_docs', [ '_ajax_nonce' => $this->nonce() ] );

		$this->assertContains( $own, $this->listed_ids( $result ) );
		$this->assertContains( $this->docs['PUB'], $this->listed_ids( $result ) );
		$this->assertStringNotContainsString( 'Secret draft', $result['body'] );
		$this->assertStringNotContainsString( 'Secret pending', $result['body'] );
	}

	/**
	 * A caller cannot ask for all docs at once, and is limited like in every search.
	 */
	public function test_searches_are_limited() {
		$this->make_doc( 'PUB' );
		$asked = [];

		add_action(
			'pre_get_posts',
			static function ( $query ) use ( &$asked ) {
				if ( $query->get( 's' ) ) {
					$asked[] = $query->get( 'posts_per_page' );
				}
			}
		);

		foreach ( [ -1, 0, 5, 9999 ] as $per_page ) {
			$this->assertTrue( $this->quick_search( 'PUB', 'json', [ 'per_page' => $per_page ] )['json']['success'] );
		}

		$this->assertSame( [ 1, 1, 5, 100 ], $asked );

		set_transient( 'wedocs_rl_docs_search_' . md5( '203.0.113.7' ), [ 'count' => 300, 'start' => time() ], MINUTE_IN_SECONDS );

		$this->assertStringContainsString( 'Too many requests', $this->quick_search( 'PUB' )['json']['data'] );
		$this->assertSame( 429, $this->ajax( 'wedocs_get_docs', [ '_ajax_nonce' => $this->nonce() ] )['status'] );
	}

	/**
	 * Without Elementor there are no cards, and no fatal error.
	 */
	public function test_docs_grid_load_more_without_elementor_is_an_error() {
		$this->make_doc( 'PUB' );

		$answer = $this->ajax( 'wedocs_load_more_docs', [ 'nonce' => $this->nonce( 'wedocs_load_more' ), 'page' => 1 ] )['json'];

		$this->assertFalse( $answer['success'] );
		$this->assertStringContainsString( 'Elementor', $answer['data']['message'] );
	}

	/**
	 * The link in the footer goes away for good, for who edits docs.
	 */
	public function test_who_edits_docs_closes_the_request_for_a_rating() {
		foreach ( [ 'author' => false, 'editor' => 'yes' ] as $role => $stored ) {
			$this->act_as( $role );

			$answer = $this->ajax( 'wedocs_rated', [ '_ajax_nonce' => $this->nonce( 'wedocs-admin-nonce' ) ] );

			$this->assertSame( (bool) $stored, $answer['json']['success'], $role );
			$this->assertSame( $stored, get_option( 'wedocs_admin_footer_text_rated' ), $role );
		}
	}
}
