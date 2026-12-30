<?php
/**
 * No block names a doc the reader may not open.
 *
 * @package WeDocs
 */

/**
 * Every weDocs block, drawn for a visitor.
 */
class WeDocs_Security_Blocks_Hidden_Docs_Test extends WeDocs_Security_TestCase {

	/**
	 * Docs in every state, each with votes, so that lists of the most helpful ones hold them.
	 */
	public function set_up() {
		parent::set_up();

		$this->make_doc( 'OPEN', 'publish' );
		$this->make_doc( 'OPENSECTION', 'publish', $this->docs['OPEN'] );
		$this->make_doc( 'OPENARTICLE', 'publish', $this->docs['OPENSECTION'] );
		$this->make_doc( 'DRAFT', 'draft' );
		$this->make_doc( 'PRIVATE', 'private' );
		$this->make_doc( 'BELOWPRIVATE', 'publish', $this->docs['PRIVATE'] );
		$this->make_doc( 'DEEPBELOW', 'publish', $this->docs['BELOWPRIVATE'] );
		$this->make_doc( 'DRAFTSECTION', 'draft', $this->docs['OPEN'] );
		$this->make_doc( 'BELOWDRAFT', 'publish', $this->docs['DRAFTSECTION'] );
		$this->make_vendor_doc( 'VENDOR' );

		foreach ( $this->docs as $id ) {
			update_post_meta( $id, 'positive', 5 );
		}

		wp_set_current_user( 0 );
	}

	/**
	 * The blocks, and the sources of the list of the Quick Search block.
	 *
	 * @return array[]
	 */
	public function blocks() {
		$cases = [
			'quick search, sections' => [ 'wedocs/quick-search', [ 'modalDocsSource' => 'sections', 'sectionIds' => 'all' ] ],
			'quick search, articles' => [ 'wedocs/quick-search', [ 'modalDocsSource' => 'articles', 'articleIds' => 'all' ] ],
			'quick search, helpful'  => [ 'wedocs/quick-search', [ 'modalDocsSource' => 'helpful' ] ],
		];

		foreach ( [ 'cards', 'help-desk', 'tiles', 'directory' ] as $template ) {
			$cases[ "docs grid, $template" ] = [
				'wedocs/wedocs-docs-grid',
				[ 'template' => $template, 'trending' => 'on', 'recent' => 'on', 'products' => 'on', 'categories' => 'on' ],
			];
		}

		foreach ( [ 'wedocs-docs-grid', 'sidebar', 'breadcrumbs', 'doc-navigation', 'faq', 'contributors', 'table-of-contents', 'last-updated', 'helpful-feedback', 'social-share', 'print-button' ] as $name ) {
			$cases[ $name ] = [ "wedocs/$name", [] ];
		}

		return $cases;
	}

	/**
	 * @dataProvider blocks
	 *
	 * @param string $name       Block.
	 * @param array  $attributes Attributes.
	 */
	public function test_a_visitor_reads_no_name_of_a_closed_doc( $name, $attributes ) {
		foreach ( [ 'sectionIds', 'articleIds' ] as $key ) {
			if ( isset( $attributes[ $key ] ) ) {
				$attributes[ $key ] = implode( ',', $this->docs );
			}
		}

		$block = '<!-- wp:' . $name . ' ' . wp_json_encode( (object) $attributes ) . ' /-->';

		foreach ( [ get_permalink( $this->docs['OPENARTICLE'] ), home_url( '/' ) ] as $address ) {
			$this->go_to( $address );

			$html = do_blocks( $block );

			foreach ( [ 'DRAFT', 'PRIVATE', 'BELOWPRIVATE', 'DEEPBELOW', 'DRAFTSECTION', 'BELOWDRAFT', 'VENDOR' ] as $closed ) {
				$this->assertStringNotContainsString( "$closed title", $html, "$name on $address" );
			}
		}
	}

	public function test_the_quick_search_block_still_lists_open_docs() {
		$this->assertStringContainsString( 'OPENARTICLE title', do_blocks( '<!-- wp:wedocs/quick-search {"modalDocsSource":"helpful"} /-->' ) );
	}
}
