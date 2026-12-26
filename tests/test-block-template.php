<?php
/**
 * The block template of a single doc, and one that a site has saved over it.
 *
 * @package WeDocs
 */

/**
 * An update of weDocs looks at the saved one once.
 */
class WeDocs_Block_Template_Test extends WP_UnitTestCase {

	/**
	 * Save a template for the current theme and start weDocs again.
	 *
	 * @param string $content Blocks.
	 *
	 * @return bool Whether it is still there.
	 */
	private function is_kept( $content ) {
		$id = self::factory()->post->create(
			[
				'post_type'    => 'wp_template',
				'post_name'    => 'single-docs',
				'post_content' => $content,
			]
		);
		wp_set_object_terms( $id, get_stylesheet(), 'wp_theme' );

		unregister_block_template( 'wedocs//single-docs' );
		wedocs()->templates->init();

		return null !== get_post( $id );
	}

	public function test_a_saved_template_without_the_blocks_of_wedocs_goes_once_per_version() {
		$whole = '<!-- wp:wedocs/sidebar /--><!-- wp:wedocs/quick-search /-->';

		delete_option( 'wedocs_template_version_single-docs' );
		$this->assertTrue( $this->is_kept( $whole ) );
		$this->assertSame( WEDOCS_VERSION, get_option( 'wedocs_template_version_single-docs' ) );
		$this->assertTrue( $this->is_kept( '<!-- wp:wedocs/sidebar /-->' ), 'Looked at already.' );
	}

	public function test_a_saved_template_of_an_older_version_is_replaced() {
		update_option( 'wedocs_template_version_single-docs', '2.0.0' );

		$this->assertFalse( $this->is_kept( '<!-- wp:wedocs/sidebar /-->' ) );
		$this->assertStringContainsString( 'wedocs/quick-search', WP_Block_Templates_Registry::get_instance()->get_registered( 'wedocs//single-docs' )->content );
	}
}
