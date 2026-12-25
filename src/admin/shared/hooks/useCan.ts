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
  MANAGE_SETTINGS: 'wedocs_manage_settings',
  MANAGE_MIGRATION: 'wedocs_manage_migration',
} as const;

export function useCan( caps: string | readonly string[] ): boolean {
  // One string, so a new array with the same capabilities is not a new question.
  const key = [ caps ].flat().join( '|' );

  return useSelect(
    ( select ) => select( meStore ).hasCap( key ? key.split( '|' ) : [] ),
    [ key ]
  );
}
