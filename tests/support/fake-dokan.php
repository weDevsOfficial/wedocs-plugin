<?php
/**
 * The functions of Dokan that the vendor dashboard of weDocs calls.
 *
 * Declared for the rest of the process: load this in a test that runs in one of its own.
 *
 * @package WeDocs
 */

function dokan_get_option( $option ) {
	return 'show_docs_in_vendor_dashboard' === $option ? 'on' : '';
}

function dokan_get_navigation_url( $name ) {
	return home_url( "/dashboard/$name/" );
}
