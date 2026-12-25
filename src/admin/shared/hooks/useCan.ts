/**
 * Whether the current user holds every capability asked for.
 *
 * This only decides what the screen shows. The server checks the capability
 * again on every request.
 */

import { useSelect } from '@wordpress/data';

import { meStore } from '@/stores/me';

/** The capability names the boot data carries in `user.caps`. */
export const CAPS = {
  MANAGE_DOCS: 'wedocs_manage_docs',
  /** Start a new doc. A section or an article goes into a doc one may edit. */
  CREATE_DOCS: 'wedocs_create_docs',
  EDIT_DOCS: 'wedocs_edit_docs',
  /** Publish a doc, or make it private. */
  PUBLISH_DOCS: 'wedocs_publish_docs',
  VIEW_DASHBOARD: 'wedocs_view_dashboard',
  MANAGE_SETTINGS: 'wedocs_manage_settings',
  MANAGE_MIGRATION: 'wedocs_manage_migration',
  /** Who works on the docs, and how other programs get in. */
  ADMINISTER: 'wedocs_administer',
} as const;

export function useCan( caps: string | readonly string[] ): boolean {
  // One string, so a new array with the same capabilities is not a new question.
  const key = [ caps ].flat().join( '|' );

  return useSelect(
    ( select ) => select( meStore ).hasCap( key ? key.split( '|' ) : [] ),
    [ key ]
  );
}
