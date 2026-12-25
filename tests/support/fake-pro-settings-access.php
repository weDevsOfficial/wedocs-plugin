<?php
/**
 * The check of weDocs Pro for the roles picked in Settings > Permission
 * Management, as includes/functions.php of Pro 1.4.4 has it.
 *
 * @package WeDocs
 */

function wedocs_current_user_can_access_settings() {
	$roles = wp_get_current_user()->roles;

	if ( in_array( 'administrator', $roles, true ) ) {
		return true;
	}

	$permission = wedocs_get_option( 'permission', 'wedocs_settings', [] );

	return ! empty( array_intersect( $permission['role_wise_permission'] ?? [], $roles ) );
}
