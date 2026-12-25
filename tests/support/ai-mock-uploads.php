<?php
/**
 * Let a test upload a file that did not come in with an HTTP request.
 *
 * WordPress asks is_uploaded_file(), which says no to every file of a test. Its
 * own tests go around that with another upload action, and so do these: each
 * function below stands in for the one of WordPress, in the namespace of the
 * code that calls it.
 *
 * @package WeDocs
 */

namespace WeDevs\WeDocs\Services\Ai {
	/**
	 * For the new image service.
	 */
	function wp_handle_upload( &$file, $overrides = false ) {
		return \wp_handle_upload( $file, [ 'action' => 'wp_handle_mock_upload' ] + $overrides );
	}
}

namespace WeDevs\WeDocs\API {
	/**
	 * For the old upload route.
	 */
	function media_handle_upload( $file_id, $post_id, $post_data = [], $overrides = [] ) {
		return \media_handle_upload( $file_id, $post_id, $post_data, [ 'action' => 'wp_handle_mock_upload' ] + $overrides );
	}
}

namespace {
	// Its hook is named after the action.
	add_filter(
		'wp_handle_mock_upload_prefilter',
		static function ( $file ) {
			return apply_filters( 'wp_handle_upload_prefilter', $file );
		}
	);
}
