/**
 * `wedocs/me`: the current user and the weDocs capabilities they hold.
 *
 * Seeded from the boot data, so a capability check answers on the first
 * render without a request. Importing this module registers the store.
 */

import { createReduxStore, register } from '@wordpress/data';

import { readBoot } from '@/shared/hooks/useBoot';
import type { Boot } from '@/shared/hooks/useBoot';

export type Me = Boot[ 'user' ];

interface SetMe {
  readonly type: 'SET_ME';
  readonly me: Me;
}

export const meStore = createReduxStore( 'wedocs/me', {
  reducer( state: Me = readBoot().user, action: SetMe ): Me {
    return action.type === 'SET_ME' ? action.me : state;
  },
  actions: {
    setMe( me: Me ): SetMe {
      return { type: 'SET_ME', me };
    },
  },
  selectors: {
    getMe( state: Me ): Me {
      return state;
    },
    // True when the user holds every capability asked for. None asked: true.
    hasCap( state: Me, caps: string | readonly string[] ): boolean {
      return [ caps ].flat().every( ( cap ) => state.caps.includes( cap ) );
    },
  },
} );

register( meStore );
