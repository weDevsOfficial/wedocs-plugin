<?php
/**
 * How many database queries the AI routes of wedocs/v1 run.
 *
 *   WEDOCS_QUERY_REPORT=1 vendor/bin/phpunit --filter WeDocs_Ai_Rest_Queries_Test
 *
 * prints the numbers of the old and the new routes.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-ai-testcase.php';

/**
 * Eval 13, on a site with 200 docs, 20 of them hidden.
 */
class WeDocs_Ai_Rest_Queries_Test extends WeDocs_Ai_TestCase {

	/**
	 * Queries of a request that starts with an empty cache.
	 */
	private function queries( $method, $route, $params = [] ) {
		global $wpdb;

		delete_post_meta( $this->docs['PUB'], '_wedocs_ai_summary' );
		$this->forget_limits();
		rest_get_server();

		wp_cache_flush();
		wp_set_current_user( get_current_user_id() );
		$before = $wpdb->num_queries;

		$this->assertSame( 200, $this->rest( $method, $route, $params )->get_status(), $route );

		return $wpdb->num_queries - $before;
	}

	/**
	 * Start every request with no model list and no limit in use.
	 */
	private function forget_limits() {
		global $wpdb;

		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '%transient%wedocs_%'" );
	}

	/**
	 * The new routes ask for the limit of a user, and whether a doc above is
	 * hidden, which the old ones do not: a fixed number of queries more.
	 */
	public function test_the_number_of_queries() {
		$this->configure_ai();
		$this->provider_answers( $this->text_from( 'openai', 'x' ) + [ 'data' => [ [ 'id' => 'gpt-4o' ] ] ] );

		$this->make_doc( 'PUB' );
		$private = $this->make_doc( 'P_priv', 'private' );
		self::factory()->post->create_many( 178, [ 'post_type' => 'docs' ] );
		self::factory()->post->create_many( 20, [ 'post_type' => 'docs', 'post_parent' => $private ] );

		$id    = $this->docs['PUB'];
		$old   = "/wp/v2/docs/$id/ai-summary";
		$new   = "/wedocs/v1/ai/summaries/$id";
		$table = [];

		foreach (
			[
				// Name, role, method, old, new, parameters, queries more at most.
				[ 'write', 'editor', 'POST', '/wp/v2/docs/ai/generate', '/wedocs/v1/ai/generate', [ 'prompt' => 'x' ], 8 ],
				[ 'models', 'editor', 'GET', '/wp/v2/docs/ai/models/openai', '/wedocs/v1/ai/models/openai', [], 8 ],
				[ 'read summary', 'guest', 'GET', $old, $new, [], 0 ],
				[ 'save summary', 'editor', 'POST', $old, $new, [ 'summary' => 'x' ], 0 ],
				[ 'delete summary', 'editor', 'DELETE', $old, $new, [], 0 ],
				[ 'generate, reader', 'guest', 'POST', "$old/generate", "$new/generate", [], 12 ],
				[ 'generate, editor', 'editor', 'POST', "$old/generate", "$new/generate", [], 12 ],
			] as list( $name, $role, $method, $old_route, $new_route, $params, $more )
		) {
			$this->act_as( $role );
			$table[ $name ] = [ $this->queries( $method, $old_route, $params ), $this->queries( $method, $new_route, $params ), $more ];
		}

		if ( getenv( 'WEDOCS_QUERY_REPORT' ) ) {
			foreach ( $table as $name => $counts ) {
				fwrite( STDERR, sprintf( "%-18s old %3d   new %3d\n", $name, $counts[0], $counts[1] ) );
			}
		}

		foreach ( $table as $name => list( $before, $after, $more ) ) {
			$this->assertLessThanOrEqual( $before + $more, $after, $name );
		}
	}
}
