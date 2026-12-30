<?php
/**
 * The docs in the vendor dashboard of Dokan.
 *
 * @package WeDocs
 */

use WeDevs\WeDocs\Dokan\VendorDashboard;

/**
 * A vendor opens one doc there by its number.
 */
class WeDocs_Vendor_Dashboard_Test extends WeDocs_Security_TestCase {

	/**
	 * What the dashboard shows for a doc.
	 *
	 * @param string $name Fixture name.
	 *
	 * @return string
	 */
	private function opened( $name ) {
		$_GET['doc_id'] = (string) $this->docs[ $name ];
		$this->start_new_request();

		return get_echo( [ wedocs_get_container()->get( VendorDashboard::class ), 'load_vendor_docs_template' ], [ [ 'docs' => '' ] ] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_a_vendor_opens_vendor_docs_and_no_others() {
		require_once __DIR__ . '/support/fake-dokan.php';

		$this->make_doc( 'ARTICLE', 'publish', $this->make_doc( 'SECTION', 'publish', $this->make_vendor_doc() ) );
		$this->make_doc( 'OPEN' );
		$this->make_doc( 'BELOW_DRAFT', 'publish', $this->make_vendor_doc( 'DRAFT' ) );
		wp_update_post( [ 'ID' => $this->docs['DRAFT'], 'post_status' => 'draft' ] );
		delete_post_meta( $this->docs['ARTICLE'], '_is_vendor_doc' );

		$this->act_as( 'subscriber' );
		wp_get_current_user()->add_cap( 'dokandar' );

		foreach ( [ 'V', 'SECTION', 'ARTICLE' ] as $name ) {
			$this->assertStringContainsString( $name . '_BODY', $this->opened( $name ), $name );
		}

		foreach ( [ 'OPEN', 'DRAFT', 'BELOW_DRAFT' ] as $name ) {
			$this->assertStringNotContainsString( $name . '_BODY', $this->opened( $name ), $name );
		}

		$this->act_as( 'author' );
		$this->assertStringNotContainsString( 'V_BODY', $this->opened( 'V' ) );
	}
}
