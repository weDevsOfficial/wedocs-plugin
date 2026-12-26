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

		if ( function_exists( 'unregister_block_template' ) ) {
			unregister_block_template( 'wedocs//single-docs' );
		}
		wedocs()->templates->init();

		return 'publish' === get_post_status( $id );
	}

	/**
	 * WordPress 6.6 cannot take the template of a plugin, so the saved one is all there is.
	 */
	public function test_a_saved_template_is_looked_at_once_per_version() {
		if ( ! function_exists( 'register_block_template' ) ) {
			$this->assertTrue( $this->is_kept( '<!-- wp:wedocs/sidebar /-->' ) );
			return;
		}

		delete_option( 'wedocs_template_version_single-docs' );
		$this->assertTrue( $this->is_kept( '<!-- wp:wedocs/sidebar /-->' ) );
		$this->assertSame( WEDOCS_VERSION, get_option( 'wedocs_template_version_single-docs' ) );
		$this->assertTrue( $this->is_kept( '<!-- wp:paragraph /-->' ), 'Looked at already.' );
	}

	public function test_an_update_keeps_every_layout_with_a_block_of_ours() {
		foreach ( [ '<!-- wp:wedocs/sidebar /-->', '<!-- wp:wedocs/doc-page {"template":"reader"} /-->', '<!-- wp:group --><!-- wp:wedocs/breadcrumbs /--><!-- /wp:group -->' ] as $layout ) {
			update_option( 'wedocs_template_version_single-docs', '2.6.6' );

			$this->assertTrue( $this->is_kept( $layout ), $layout );
		}
	}

	public function test_a_saved_template_without_a_block_of_ours_goes_to_the_trash() {
		update_option( 'wedocs_template_version_single-docs', '2.0.0' );

		if ( ! function_exists( 'register_block_template' ) ) {
			$this->assertTrue( $this->is_kept( '<!-- wp:paragraph /-->' ) );
			return;
		}

		$this->assertFalse( $this->is_kept( '<!-- wp:paragraph /-->' ) );
		$this->assertCount( 1, get_posts( [ 'post_type' => 'wp_template', 'post_status' => 'trash' ] ), 'Not deleted for good.' );
		$this->assertStringContainsString( 'wedocs/quick-search', WP_Block_Templates_Registry::get_instance()->get_registered( 'wedocs//single-docs' )->content );
	}
}
