<?php
/**
 * The block "weDocs Doc Page", and the templates of the docs in the Site Editor.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Frontend\DocPageBlock;
use WeDevs\WeDocs\Frontend\Renderer;
use WeDevs\WeDocs\Services\DocTemplates;
use WeDevs\WeDocs\Services\Settings;
use WeDevs\WeDocs\Templates\SiteTemplates;

/**
 * What a block template with one of them shows.
 */
class WeDocs_Doc_Page_Block_Test extends WeDocs_Security_TestCase {

	/**
	 * A doc, and one below it that is open.
	 *
	 * @var int
	 */
	private $doc;

	public function set_up() {
		parent::set_up();

		$above     = $this->make_doc( 'Manual', 'publish', 0, [ 'post_title' => 'Manual' ] );
		$this->doc = $this->make_doc( 'Install', 'publish', $above, [ 'post_title' => 'Install', 'post_content' => '<!-- wp:paragraph --><p>Press the button.</p><!-- /wp:paragraph -->' ] );
	}

	public function tear_down() {
		unset( $_GET['wedocs_canvas'], $_GET['wedocs_preview'], $_GET['_wpnonce'] );
		parent::tear_down();
	}

	/**
	 * A block of a page of its own, as each request has one.
	 *
	 * @return DocPageBlock
	 */
	private function block() {
		$container = wedocs_get_container();

		return new DocPageBlock( new DocTemplates( $container->get( Settings::class ) ), $container->get( Renderer::class ) );
	}

	public function test_it_draws_the_page_of_the_doc_that_is_open() {
		$this->go_to( get_permalink( $this->doc ) );

		$this->assertSame( 'block', apply_filters( 'wedocs_single_doc_renderer', 'block' ) );

		$html = $this->block()->render( [ 'template' => 'reader' ] );

		$this->assertStringContainsString( 'class="wedocs-single-wrap wedocs-frontend wedocs-docpage"', $html );
		$this->assertStringContainsString( 'Press the button.', $html );
		$this->assertSame( 1, substr_count( $html, '<h1' ) );
		$this->assertSame( 1, substr_count( $html, '<main' ) );
		$this->assertTrue( wp_style_is( 'wedocs-single-doc' ), 'Before the head is out.' );
		$this->assertSame( 'legacy', wedocs_get_single_doc_renderer(), 'So that it has one description for search engines.' );
	}

	public function test_it_draws_nothing_but_in_a_template_of_a_doc() {
		$this->go_to( home_url( '/' ) );
		$this->assertSame( '', $this->block()->render( [] ) );

		$this->go_to( get_permalink( $this->doc ) );
		wp_update_post( [ 'ID' => $this->doc, 'post_content' => 'Before <!-- wp:wedocs/doc-page /--> after' ] );
		$this->go_to( get_permalink( $this->doc ) );
		$this->assertSame( 1, substr_count( $this->block()->render( [] ), 'wedocs-docpage"' ), 'Its own text cannot draw it again.' );
	}

	public function test_a_block_names_a_template_and_one_that_is_gone_is_that_of_the_settings() {
		update_option( 'wedocs_settings', [ 'templates' => [ 'article' => 'compact' ] ] );
		$templates = new DocTemplates( wedocs_get_container()->get( Settings::class ) );

		foreach ( [ '' => 'compact', 'reader' => 'reader', 'panel-of-pro' => 'compact', '"><script>' => 'compact' ] as $chosen => $shown ) {
			$templates->choose_article( $chosen );
			$this->assertSame( $shown, $templates->article()->id(), $chosen );
		}
	}

	public function test_the_page_alone_shows_only_in_a_preview_of_who_may_change_the_settings() {
		$_GET['wedocs_canvas']  = '1';
		$_GET['wedocs_preview'] = '{"templates.article":"reader"}';

		foreach ( [ 'administrator' => true, 'editor' => false, 'subscriber' => false ] as $role => $shown ) {
			wp_set_current_user( self::factory()->user->create( [ 'role' => $role ] ) );
			$_GET['_wpnonce'] = wp_create_nonce( DocTemplates::PREVIEW );
			$this->go_to( add_query_arg( array_map( 'rawurlencode', $_GET ), get_permalink( $this->doc ) ) );

			$this->assertSame( $shown, 'page.php' !== $this->block()->show_canvas( 'page.php' ), $role );
		}

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$_GET['_wpnonce'] = 'wrong';
		$this->go_to( add_query_arg( array_map( 'rawurlencode', $_GET ), get_permalink( $this->doc ) ) );
		$this->assertSame( 'page.php', $this->block()->show_canvas( 'page.php' ) );
	}

	public function test_the_list_has_a_handle_only_where_the_settings_say_so() {
		$this->go_to( get_permalink( $this->doc ) );

		$sidebar = static fn() => do_blocks( '<!-- wp:wedocs/sidebar /-->' );

		foreach ( [ [], [ 'resize' => 'off' ], [ 'resize' => 'x' ] ] as $saved ) {
			update_option( 'wedocs_settings', [ 'templates' => $saved ] );
			$this->assertStringNotContainsString( 'wedocs-list-handle', $this->block()->render( [] ) );
			$this->assertStringNotContainsString( 'wedocs-list-handle', $sidebar() );
		}

		update_option( 'wedocs_settings', [ 'templates' => [ 'resize' => 'on' ] ] );
		$this->assertSame( 1, substr_count( $this->block()->render( [] ), 'class="wedocs-list-handle' ) );
		$this->assertSame( 1, substr_count( $sidebar(), 'class="wedocs-list-handle' ) );

		$this->go_to( home_url( '/' ) );
		$this->assertStringNotContainsString( 'wedocs-list-handle', $sidebar(), 'There is no article beside it.' );
	}

	public function test_a_preview_has_a_doc_with_something_to_see() {
		$store = wedocs_get_container()->get( \WeDevs\WeDocs\Stores\DocListStore::class );
		$words = str_repeat( 'words ', 90 );

		// More sections than one query reads, all older than the first article.
		for ( $i = 0; $i < 21; $i++ ) {
			$this->make_doc( "Section $i", 'publish', wp_get_post_parent_id( $this->doc ) );
		}

		$this->assertSame( 0, $store->sample_article(), 'A section is no article.' );

		$short = $this->make_doc( 'Short', 'publish', $this->doc );
		$long  = $this->make_doc( 'Long', 'publish', $this->doc, [ 'post_content' => $words ] );
		$this->make_doc( 'Locked', 'publish', $this->doc, [ 'post_content' => $words . $words, 'post_password' => 'x' ] );
		$this->make_doc( 'Draft', 'draft', $this->doc, [ 'post_content' => $words . $words ] );

		$this->assertSame( $long, $store->sample_article() );

		wp_trash_post( $long );
		$this->assertSame( $short, $store->sample_article() );
	}

	/**
	 * What the list of templates in the Site Editor has.
	 */
	public function test_every_template_is_an_entry_in_the_site_editor() {
		if ( ! function_exists( 'register_block_template' ) ) {
			$this->assertFalse( WP_Block_Patterns_Registry::get_instance()->is_registered( 'wedocs/docs-home-cards' ) );
			return;
		}

		$templates = WP_Block_Templates_Registry::get_instance();
		$patterns  = WP_Block_Patterns_Registry::get_instance();

		foreach ( [ SiteTemplates::DOC => DocTemplates::articles(), SiteTemplates::HOME => DocTemplates::homes() ] as $start => $all ) {
			foreach ( $all as $id => $look ) {
				$template = $templates->get_registered( "wedocs//$start$id" );

				$this->assertNotNull( $template, "$start$id" );
				$this->assertStringEndsWith( ': ' . $look->label(), $template->title );
				$this->assertSame( [ SiteTemplates::DOC === $start ? 'docs' : 'page' ], $template->post_types );
				$this->assertSame( SiteTemplates::DOC === $start ? 'weDocs: Doc page' : 'weDocs: Docs home', $template->plugin, 'Its filter in the list.' );
				$this->assertStringContainsString( '"template":"' . $id . '"', $template->content );
				$this->assertTrue( $patterns->is_registered( str_replace( [ 'wedocs-doc-page-', 'wedocs-docs-home-' ], [ 'wedocs/doc-page-', 'wedocs/docs-home-' ], $start . $id ) ) );

				foreach ( parse_blocks( $template->content ) as $block ) {
					$this->assertNotNull( $block['blockName'], 'Nothing is left between the blocks.' );
				}
			}
		}

		$this->assertSame( [ 'single-docs' ], $patterns->get_registered( 'wedocs/doc-page-reader' )['templateTypes'] );
		$this->assertSame( 'weDocs: Other pages', $templates->get_registered( 'wedocs//wedocs-page-faq' )->plugin );
		$this->assertFalse( $templates->is_registered( 'wedocs//wedocs-page-changelog' ), 'It comes with weDocs Pro.' );
	}

	public function test_a_template_chosen_for_one_doc_wins_over_the_setting() {
		$site = new SiteTemplates();

		$this->go_to( get_permalink( $this->doc ) );
		$this->assertSame( 'legacy', $site->use_chosen( 'legacy' ) );

		update_post_meta( $this->doc, '_wp_page_template', 'some-template-of-the-theme' );
		$this->assertSame( 'legacy', $site->use_chosen( 'legacy' ) );

		update_post_meta( $this->doc, '_wp_page_template', SiteTemplates::DOC . 'reader' );
		$this->assertSame( 'block', $site->use_chosen( 'legacy' ) );

		$this->go_to( home_url( '/' ) );
		$this->assertSame( 'legacy', $site->use_chosen( 'legacy' ) );
	}

	public function test_the_faq_block_draws_the_shortcode_and_tells_its_owner_when_it_is_empty() {
		$group = self::factory()->term->create( [ 'taxonomy' => 'wedocs_faq_group', 'name' => 'Billing', 'slug' => 'billing' ] );
		$draw  = static fn( $attributes = '{}' ) => do_blocks( "<!-- wp:wedocs/faq $attributes /-->" );

		$this->assertSame( '', $draw() );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$this->assertStringContainsString( 'wedocs-block-empty', $draw() );

		foreach ( [ 'Can I pay later?', 'Do you refund?' ] as $question ) {
			$faq = self::factory()->post->create( [ 'post_type' => 'wedocs_faq', 'post_title' => $question, 'post_content' => 'Yes.' ] );
			wp_set_object_terms( $faq, $group, 'wedocs_faq_group' );
		}

		wp_set_current_user( 0 );
		$this->assertStringContainsString( 'Can I pay later?', $draw() );
		$this->assertStringContainsString( 'Do you refund?', $draw( '{"group":"billing"}' ) );
		$this->assertSame( '', $draw( '{"group":"nothing"}' ) );
		$this->assertSame( 1, preg_match_all( '/data-testid="wedocs-faq-question"|<summary/', preg_replace( '#<script.*?</script>#s', '', $draw( '{"limit":1}' ) ) ) );
	}

	/**
	 * The sidebar of the block layout: the icon somebody picked, else a drawing. No emoji.
	 */
	public function test_the_sidebar_shows_the_icon_of_a_doc() {
		$this->go_to( get_permalink( $this->doc ) );
		$plain = do_blocks( '<!-- wp:wedocs/sidebar /-->' );

		update_post_meta( $this->doc, '_wedocs_icon', 'rocket' );
		$picked = do_blocks( '<!-- wp:wedocs/sidebar /-->' );

		update_post_meta( $this->doc, '_wedocs_icon', '"><script>alert(1)</script>' );

		$this->assertStringNotContainsString( '📄', $plain );
		$this->assertSame( 1, substr_count( $plain, 'aria-current="page"' ), 'The doc that is open.' );
		$this->assertStringContainsString( '<svg', $plain );
		$this->assertNotSame( $plain, $picked );
		$this->assertSame( $plain, do_blocks( '<!-- wp:wedocs/sidebar /-->' ), 'A name that is no icon.' );
	}

	public function test_a_page_shows_a_summary_that_is_written_and_no_empty_one() {
		$page = self::factory()->post->create( [ 'post_type' => 'page' ] );
		$hide = static fn( $has ) => wedocs()->frontend->hide_ai_summary_on_protected_doc( '<div data-has-content="' . $has . '">Summary</div>' );

		$this->go_to( get_permalink( $page ) );
		$this->assertSame( '', $hide( 'false' ) );
		$this->assertStringContainsString( 'Summary', $hide( 'true' ) );

		$this->go_to( get_permalink( $this->doc ) );
		$this->assertSame( '', $hide( 'false' ), 'Nothing can write one without a provider.' );
		$this->assertStringContainsString( 'Summary', $hide( 'true' ) );

		update_option( 'wedocs_settings', [ 'ai' => [ 'default_provider' => 'google', 'providers' => [ 'openai' => [ 'api_key' => 'KEY' ] ] ] ] );
		$this->assertSame( '', $hide( 'false' ), 'The key is of another provider.' );

		update_option( 'wedocs_settings', [ 'ai' => [ 'providers' => [ 'openai' => [ 'api_key' => 'KEY' ] ] ] ] );
		$this->assertStringContainsString( 'Summary', $hide( 'false' ), 'A doc offers to write one.' );
	}
}
