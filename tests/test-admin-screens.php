<?php
/**
 * The screens of WordPress that weDocs has a part in.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Services\Upgrader;

/**
 * As an administrator sees them.
 */
class WeDocs_Admin_Screens_Test extends WP_UnitTestCase {

	/**
	 * Start the classes of an admin request.
	 */
	public function set_up() {
		parent::set_up();

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		set_current_screen( 'edit-docs' );
		wedocs()->init_classes();
	}

	public function test_the_list_of_docs_shows_the_votes() {
		$doc = self::factory()->post->create( [ 'post_type' => 'docs' ] );
		$row = '<span class="wedocs-positive">%d</span>/<span class="wedocs-negative">%d</span>';

		$this->assertArrayHasKey( 'votes', apply_filters( 'manage_docs_posts_columns', [ 'cb' => '', 'title' => '', 'date' => '' ] ) );
		$this->assertSame( sprintf( $row, 0, 0 ), get_echo( 'do_action', [ 'manage_docs_posts_custom_column', 'votes', $doc ] ) );

		update_post_meta( $doc, 'positive', '3' );
		update_post_meta( $doc, 'negative', '1' );
		$this->assertSame( sprintf( $row, 3, 1 ), get_echo( 'do_action', [ 'manage_docs_posts_custom_column', 'votes', $doc ] ) );
	}

	public function test_the_footer_asks_for_a_rating_until_there_is_one() {
		$footer = static function () {
			ob_start();
			$text = apply_filters( 'admin_footer_text', '' );

			return ob_get_clean() . $text;
		};

		$this->assertStringContainsString( 'wedocs-rating-link', $footer() );

		update_option( 'wedocs_admin_footer_text_rated', 'yes' );
		$this->assertStringNotContainsString( 'wedocs-rating-link', $footer() );
	}

	/**
	 * Activation leaves the option, and only the first visit goes to the screen of weDocs.
	 */
	public function test_the_first_visit_after_activation_is_one() {
		$upgrader = wedocs_get_container()->get( Upgrader::class );

		$this->assertFalse( $upgrader->is_first_visit() );

		update_option( 'wedocs_activation_redirect', true );
		$this->assertTrue( $upgrader->is_first_visit() );
		$this->assertFalse( $upgrader->is_first_visit() );
	}
}
