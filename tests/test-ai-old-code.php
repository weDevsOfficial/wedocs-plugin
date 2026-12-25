<?php
/**
 * Security regression tests: the AI summary, on the code before wedocs/v1.
 *
 * Numbers in the test docblocks are the invariants of
 * docs/openspec/architecture-revamp/inventory/free-security.md that had no test.
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-ai-testcase.php';

/**
 * Who can spend the site's AI key, and what a locked doc page shows.
 */
class WeDocs_Ai_Old_Code_Test extends WeDocs_Ai_TestCase {

	/**
	 * A doc in every state and a provider that answers.
	 */
	public function set_up() {
		parent::set_up();

		$this->make_docs_in_every_state();
		$this->configure_ai();
		$this->provider_answers( $this->text_from( 'openai', '<b>s</b><script>x</script>' ) );
	}

	/**
	 * Ask the old route for a summary.
	 *
	 * @param string $doc Fixture name.
	 *
	 * @return array
	 */
	private function generate( $doc ) {
		return $this->ask( 'POST', '/wp/v2/docs/' . $this->docs[ $doc ] . '/ai-summary/generate' );
	}

	/**
	 * Invariant 17.
	 */
	public function test_readers_start_no_paid_request_for_a_doc_they_cannot_read() {
		foreach ( [ 'guest', 'subscriber', 'author' ] as $role ) {
			$this->act_as( $role );

			foreach ( [ 'DRAFT', 'PENDING', 'PRIVATE', 'PASSWORD', 'TRASHED' ] as $doc ) {
				$result = $this->generate( $doc );

				$this->assertSame( [ 403, 'wedocs_forbidden' ], [ $result['status'], $result['code'] ], "$role $doc" );
			}
		}

		$this->assertSame( [], $this->http_calls );
	}

	/**
	 * Invariant 17.
	 */
	public function test_an_address_gets_five_summaries_an_hour() {
		for ( $i = 1; $i <= 5; $i++ ) {
			$this->assertSame( 200, $this->generate( 'PUBLISHED' )['status'], "request $i" );
		}

		$refused = $this->generate( 'PUBLISHED' );

		$this->assertSame( [ 429, 'wedocs_rate_limited' ], [ $refused['status'], $refused['code'] ] );
		$this->assertCount( 5, $this->http_calls );
	}

	/**
	 * Invariant 17.
	 */
	public function test_an_editor_is_not_held_to_the_limit_of_readers() {
		$this->act_as( 'editor' );

		for ( $i = 1; $i <= 6; $i++ ) {
			$this->assertSame( 200, $this->generate( 'DRAFT' )['status'], "request $i" );
		}
	}

	/**
	 * Invariant 17.
	 */
	public function test_a_generated_summary_is_stored_without_script() {
		$this->generate( 'PUBLISHED' );

		$stored = get_post_meta( $this->docs['PUBLISHED'], '_wedocs_ai_summary', true );

		$this->assertStringContainsString( '<b>s</b>', $stored );
		$this->assertStringNotContainsString( '<script', $stored );
	}

	/**
	 * Invariant 19. The block is there only with Pro, whose version constant
	 * stays for the rest of the PHP process: this test runs in one of its own.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_a_locked_doc_page_shows_neither_the_summary_nor_the_button() {
		define( 'WEDOCS_PRO_VERSION', '0.0.0-tests' );

		$block = '<!-- wp:wedocs/ai-summary --><div class="wp-block-wedocs-ai-summary">SUM_PW</div><!-- /wp:wedocs/ai-summary -->';

		wp_update_post(
			[
				'ID'           => $this->docs['PASSWORD'],
				'post_content' => $block,
			]
		);

		$page = function () use ( $block ) {
			$html = $this->visit( get_permalink( $this->docs['PASSWORD'] ) )['html'];

			// Every visit of this test adds its own line.
			$lines = array_filter( wp_scripts()->get_data( 'wedocs-ai-summary-view-script', 'before' ) );

			preg_match( '/window\.wedocsAiSummary = (\{.*?\});/', end( $lines ), $data );

			return [
				'html'     => $html,
				// A template can hold the block outside the content.
				'template' => do_blocks( $block ),
				'data'     => json_decode( $data[1], true ),
			];
		};

		$locked = $page();

		$this->assertStringNotContainsString( 'SUM_PW', $locked['html'] );
		$this->assertStringNotContainsString( 'SUM_PW', $locked['template'] );
		$this->assertTrue( $locked['data']['protected'] );
		$this->assertFalse( $locked['data']['canGenerate'] );

		$this->enter_post_password( 'pw123' );

		$open = $page();

		$this->assertStringContainsString( 'SUM_PW', $open['html'] );
		$this->assertStringContainsString( 'SUM_PW', $open['template'] );
		$this->assertFalse( $open['data']['protected'] );
		$this->assertTrue( $open['data']['canGenerate'] );
	}
}
