<?php

namespace WeDevs\WeDocs;

use WeDevs\WeDocs\Framework\Contracts\Hookable;

/**
 * Who may delete docs.
 */
class Capability implements Hookable {
    /**
     * Add the service's actions and filters.
     *
     * @since WEDOCS_SINCE
     *
     * @return void
     */
    public function register_hooks(): void {
        add_filter( 'user_has_cap', array( $this, 'grant_delete_capability_to_specific_roles' ), 10, 4 );
    }

    /**
	 * Grant doc delete capabilities to Admin, Editor and
	 * weDocs-pro global permission given roles.
	 *
	 * @param array $all_caps An array of all the user's capabilities.
	 * @param array $caps    Actual capabilities for meta capability.
	 * @param array $args    Optional parameters passed to has_cap(), typically object ID.
	 * @param WP_User $user
     *
	 * @return array
	 */
    public function grant_delete_capability_to_specific_roles( $all_caps, $caps, $args, $user ) {
        // The delete_*_docs capabilities belong to the docs post type only, so
        // they are granted wherever they are checked: the Trash list's row
        // links, bulk Restore and Delete Permanently, and Empty Trash, not
        // only a single ?post= request.
        $delete_caps     = array(
            'delete_published_docs' => true,
			'delete_docs' => true,
            'delete_others_docs' => true,
            'delete_private_docs' => true,
        );

		if ( empty( array_intersect( array_keys( $delete_caps ), $caps ) ) ) {
            return $all_caps;
        }

        /**
         * Filters the roles that may delete docs.
         *
         * @since WEDOCS_SINCE
         *
         * @param string[] $roles Role names.
         */
        $permitted_roles = (array) apply_filters( 'wedocs_doc_delete_roles', array( 'administrator', 'editor' ) );
        $has_role        = array_intersect( $user->roles, $permitted_roles );
        
        if ( ! empty( $user->roles ) && ! empty( $has_role ) ) {
            $all_caps = array_merge( $all_caps, $delete_caps );
        }

        return $all_caps;
    }
}
