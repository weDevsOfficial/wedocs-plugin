<?php
/**
 * Who may do what on wedocs/v1/ai.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-ai-testcase.php';

/**
 * Every route, called by every role, and the summary routes on a doc in every state.
 */
class WeDocs_Ai_Rest_Roles_Test extends WeDocs_Ai_TestCase {

	/**
	 * Providers that answer.
	 */
	public function set_up() {
		parent::set_up();

		$this->configure_ai();
		$this->provider_answers( $this->text_from( 'openai', 'GENERATED' ) );
	}

	/**
	 * The status every summary route answers.
	 *
	 * Columns: published, draft, pending, private, password-protected, trashed,
	 * child of a private doc, vendor doc, id of another post type.
	 *
	 * @return array[]
	 */
	public function data_matrix() {
		$routes = [
			'read'     => [ 'GET', '', [] ],
			'generate' => [ 'POST', '/generate', [] ],
			'save'     => [ 'POST', '', [ 'summary' => 'CHANGED' ] ],
			'delete'   => [ 'DELETE', '', [] ],
		];

		// A reader gets one answer for all docs they may not read: there is none.
		$reader = '200 404 404 404 404 404 404 404 404';
		$editor = '200 200 200 200 200 200 200 200 404';
		$matrix = [
			// phpcs:disable WordPress.Arrays.MultipleStatementAlignment
			'read' => [
				'guest'         => $reader,
				'subscriber'    => $reader,
				'author'        => $reader,
				'editor'        => $editor,
				'administrator' => $editor,
			],
			'generate' => [
				'guest'         => $reader,
				'subscriber'    => $reader,
				'author'        => $reader,
				'editor'        => $editor,
				'administrator' => $editor,
			],
			'save' => [
				'guest'         => '401 401 401 401 401 401 401 401 404',
				'subscriber'    => '403 403 403 403 403 403 403 403 404',
				'author'        => '403 403 403 403 403 403 403 403 404',
				'editor'        => $editor,
				'administrator' => $editor,
			],
			'delete' => [
				'guest'         => '401 401 401 401 401 401 401 401 404',
				'subscriber'    => '403 403 403 403 403 403 403 403 404',
				'author'        => '403 403 403 403 403 403 403 403 404',
				'editor'        => $editor,
				'administrator' => $editor,
			],
			// phpcs:enable
		];

		$cases = [];

		foreach ( $routes as $name => $request ) {
			foreach ( $matrix[ $name ] as $role => $expected ) {
				$cases[ "$name as $role" ] = [ $request, $role, $expected ];
			}
		}

		return $cases;
	}

	/**
	 * The role matrix. No summary is stored for `generate`, one for the others.
	 *
	 * @dataProvider data_matrix
	 */
	public function test_every_summary_route_for_every_role_on_a_doc_in_every_state( $request, $role, $expected ) {
		list( $method, $path, $params ) = $request;

		$this->make_docs_in_every_state();

		if ( '/generate' !== $path ) {
			foreach ( $this->states as $state ) {
				update_post_meta( $this->docs[ $state ], '_wedocs_ai_summary', "SUMMARY_OF_$state" );
			}
		}

		$this->act_as( $role );

		$actual = [];

		foreach ( $this->states as $state ) {
			$this->http_calls = [];

			$before   = $this->stored()[1];
			$result   = $this->ask( $method, '/wedocs/v1/ai/summaries/' . $this->docs[ $state ] . $path, $params );
			$actual[] = $result['status'];

			foreach ( [ '_BODY', 'pw123', 'secretlogin', 'owner@secret.test' ] as $secret ) {
				$this->assertStringNotContainsString( $secret, $result['text'], "$state for $role" );
			}

			if ( 200 === $result['status'] ) {
				$this->assertSame( [ 'summary', 'exists' ], array_keys( $result['data'] ) );
			} else {
				$this->assertSame( 404 === $result['status'] ? 'rest_doc_invalid_id' : 'wedocs_permission_failure', $result['code'], "$state for $role" );
				$this->assertStringNotContainsString( 'SUMMARY_OF_', $result['text'], "$state for $role" );
				$this->assertSame( [], $this->http_calls, "$state for $role" );
				$this->assertSame( $before, $this->stored()[1], "$state for $role" );
			}
		}

		$this->assertSame( $expected, implode( ' ', $actual ) );
	}

	/**
	 * Status for the routes that name no doc, and for each what an upload
	 * without a file answers once the caller is let in.
	 *
	 * @return array[]
	 */
	public function data_roles() {
		return [
			'guest'         => [ 'guest', 401, 401, 401 ],
			'subscriber'    => [ 'subscriber', 403, 403, 403 ],
			'author'        => [ 'author', 403, 403, 403 ],
			'editor'        => [ 'editor', 200, 200, 400 ],
			'administrator' => [ 'administrator', 200, 200, 400 ],
		];
	}

	/**
	 * Invariant 38.
	 *
	 * @dataProvider data_roles
	 */
	public function test_who_may_use_the_writer( $role, $generate, $models, $upload ) {
		$this->act_as( $role );

		$written = $this->ask( 'POST', '/wedocs/v1/ai/generate', [ 'prompt' => 'x' ] );
		$listed  = $this->ask( 'GET', '/wedocs/v1/ai/models/openai' );
		$this->assertSame( [ $generate, $models ], [ $written['status'], $listed['status'] ] );
		$this->assertCount( 200 === $generate ? 2 : 0, $this->http_calls );

		// Without Pro nobody uploads.
		$refused = $this->ask( 'POST', '/wedocs/v1/ai/images' );
		$this->assertSame( 400 === $upload ? [ 403, 'wedocs_pro_feature' ] : [ $upload, 'wedocs_permission_failure' ], [ $refused['status'], $refused['code'] ] );

		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$uploaded = $this->ask( 'POST', '/wedocs/v1/ai/images' );
		$this->assertSame( $upload, $uploaded['status'] );
		$this->assertSame( 400 === $upload ? 'wedocs_no_image' : 'wedocs_permission_failure', $uploaded['code'] );
	}

	/**
	 * Invariant 38.
	 */
	public function test_an_upload_needs_the_right_to_upload_files_too() {
		add_filter( 'wedocs_is_pro_exists', '__return_true' );

		$this->act_with_caps( [ 'edit_docs' ] );
		$this->assertRestRefused( $this->rest( 'POST', '/wedocs/v1/ai/images' ), 'wedocs_permission_failure' );

		$this->act_with_caps( [ 'upload_files' ] );
		$this->assertRestRefused( $this->rest( 'POST', '/wedocs/v1/ai/images' ), 'wedocs_permission_failure' );

		$this->act_with_caps( [ 'edit_docs', 'upload_files' ] );
		$this->assertSame( 400, $this->rest( 'POST', '/wedocs/v1/ai/images' )->get_status() );
	}

	/**
	 * A reader who has entered the password reads the doc, so its summary too.
	 */
	public function test_the_post_password_opens_the_summary() {
		$this->make_password_doc();
		update_post_meta( $this->docs['PW'], '_wedocs_ai_summary', 'SUMMARY_X' );

		$route = '/wedocs/v1/ai/summaries/' . $this->docs['PW'];

		$this->assertSame( 404, $this->ask( 'GET', $route )['status'] );

		$this->enter_post_password( 'pw123' );

		$this->assertSame( 'SUMMARY_X', $this->ask( 'GET', $route )['data']['summary'] );
	}

	/**
	 * weDocs Pro keeps docs to some roles with the capability read_post; nobody
	 * gets the summary of a doc below one they cannot read.
	 */
	public function test_an_editor_who_cannot_read_a_doc_above_gets_no_summary() {
		$this->make_docs_in_every_state();
		$this->act_as( 'editor' );

		$hiding = $this->docs['HIDING'];

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) use ( $hiding ) {
				return 'read_post' === $cap && $hiding === (int) $args[0] ? [ 'do_not_allow' ] : $caps;
			},
			10,
			4
		);

		wp_cache_set_last_changed( 'posts' );

		$this->assertSame( 404, $this->ask( 'GET', '/wedocs/v1/ai/summaries/' . $this->docs['CHILD'] )['status'] );
		$this->assertSame( 404, $this->ask( 'POST', '/wedocs/v1/ai/summaries/' . $this->docs['CHILD'] . '/generate' )['status'] );
		$this->assertSame( [], $this->http_calls );
	}

	/**
	 * Every route has a named permission callback and is in a table above.
	 */
	public function test_every_ai_route_has_a_named_permission_callback() {
		$found = [];

		foreach ( rest_get_server()->get_routes( 'wedocs/v1' ) as $route => $handlers ) {
			foreach ( 0 === strpos( $route, '/wedocs/v1/ai' ) ? $handlers : [] as $handler ) {
				$this->assertIsArray( $handler['permission_callback'], $route );
				$found[] = implode( '|', array_keys( $handler['methods'] ) ) . ' ' . substr( $route, 10 ) . ' ' . $handler['permission_callback'][1];
			}
		}

		$item = '/ai/summaries/(?P<id>-?\d+)';

		$this->assertSame(
			[
				'POST /ai/generate generate_permissions_check',
				'GET /ai/models/(?P<provider>[a-z0-9_-]+) get_models_permissions_check',
				'POST /ai/images upload_image_permissions_check',
				"GET $item get_item_permissions_check",
				"POST|PUT|PATCH $item update_item_permissions_check",
				"DELETE $item delete_item_permissions_check",
				"POST $item/generate get_item_permissions_check",
			],
			$found
		);
	}

	/**
	 * Invariant 15: a doc that waits for its day is not published yet.
	 */
	public function test_a_reader_gets_no_summary_of_a_scheduled_doc() {
		$id = $this->make_doc( 'FUTURE', 'future', 0, [ 'post_date' => gmdate( 'Y-m-d H:i:s', time() + WEEK_IN_SECONDS ) ] );
		update_post_meta( $id, '_wedocs_ai_summary', 'SUMMARY_X' );

		foreach ( [ 'guest' => 404, 'subscriber' => 404, 'editor' => 200 ] as $role => $status ) {
			$this->act_as( $role );

			$result = $this->ask( 'GET', "/wedocs/v1/ai/summaries/$id" );

			$this->assertSame( $status, $result['status'], $role );
			$this->assertSame( 200 === $status, false !== strpos( $result['text'], 'SUMMARY_X' ), $role );
		}
	}
}
