/**
 * `wedocs/notices`: what weDocs has to tell an administrator above every
 * screen: an update of the database that waits, and a promotion of weDevs.
 * Importing this module registers the store.
 */

import { createReduxStore, register } from '@wordpress/data';

import { readBoot } from '@/shared/hooks/useBoot';
import type { Upgrade } from '@/shared/hooks/useBoot';
import { request, restPath } from '@/shared/utils/request';

export interface Promotion {
  readonly key: string;
  readonly title: string;
  readonly content: string;
  readonly action_title: string;
  readonly action_url: string;
}

interface State {
  readonly upgrade?: Upgrade | null;
  readonly promotion?: Promotion | null;
}

type Action =
  | { readonly type: 'SET_UPGRADE'; readonly upgrade: Upgrade }
  | {
      readonly type: 'SET_PROMOTION';
      readonly promotion: Promotion | null;
    };

interface Thunk {
  readonly select: { getPromotion: () => Promotion | null | undefined };
  readonly dispatch: ( action: Action ) => void;
}

const upgrade =
  ( path = '', method: 'GET' | 'POST' = 'GET' ) =>
  async ( { dispatch }: Thunk ): Promise< void > => {
    dispatch( {
      type: 'SET_UPGRADE',
      upgrade: await request< Upgrade >( restPath( `/upgrade${ path }` ), {
        method,
      } ),
    } );
  };

export const noticesStore = createReduxStore( 'wedocs/notices', {
  reducer(
    state: State = { upgrade: readBoot().upgrade },
    action: Action
  ): State {
    switch ( action.type ) {
      case 'SET_UPGRADE':
        return { ...state, upgrade: action.upgrade };
      case 'SET_PROMOTION':
        return { ...state, promotion: action.promotion };
      default:
        return state;
    }
  },
  // Every one but hidePromotion() rejects with an `ApiError`.
  actions: {
    checkUpgrade: () => upgrade(),
    /** The server works on it in the background. */
    startUpgrade: () => upgrade( '', 'POST' ),
    /** Notes that somebody has seen that it is over. */
    closeUpgrade: () => upgrade( '/done', 'POST' ),
    loadPromotion() {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        dispatch( {
          type: 'SET_PROMOTION',
          promotion: await request< Promotion | null >(
            restPath( '/promotion' )
          ),
        } );
      };
    },
    /** Gone at once. One that could not be noted down is back on the next visit. */
    hidePromotion() {
      return async ( { select, dispatch }: Thunk ): Promise< void > => {
        const key = select.getPromotion()?.key;
        dispatch( { type: 'SET_PROMOTION', promotion: null } );
        await request( restPath( '/promotion/hide' ), {
          method: 'POST',
          data: { key },
        } ).catch( () => undefined );
      };
    },
  },
  selectors: {
    getUpgrade: ( state: State ) => state.upgrade,
    getPromotion: ( state: State ) => state.promotion,
  },
} );

register( noticesStore );
