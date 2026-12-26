/**
 * `wedocs/migration`: what another documentation plugin has on this site and
 * how far it is over. Importing this module registers the store.
 *
 * The server moves a few docs with each request. The next one is asked for from
 * here and not by the screen, so the run goes on while another screen is open.
 */

import { createReduxStore, register } from '@wordpress/data';

import { request, restPath } from '@/shared/utils/request';
import type { ApiError } from '@/shared/utils/request';

export interface Migration {
  /**
   * `unavailable`: the other plugin is not active. `empty`: it has nothing to
   * bring over. `running`: also after a reload, until everything is over.
   */
  readonly status: 'unavailable' | 'empty' | 'ready' | 'running' | 'done';
  /** Name of the other plugin. */
  readonly source: string;
  /** What is left. */
  readonly categories: readonly {
    readonly title: string;
    readonly articles: number;
  }[];
  /** Sections and articles that are over, and all of them. */
  readonly done: number;
  readonly total: number;
  /** Title of the doc they go to, empty while there is none. */
  readonly parent: string;
}

interface State {
  readonly migration?: Migration;
  /** What stopped the last request. */
  readonly error?: string;
}

type Action =
  | { readonly type: 'SET_MIGRATION'; readonly migration: Migration }
  | { readonly type: 'FAILED'; readonly error: string }
  | { readonly type: 'RETRY' };

interface Thunk {
  readonly dispatch: ( action: Action ) => void;
}

// One loop per page, however many times it is asked for.
let working = false;

async function work( { dispatch }: Thunk, title?: string ): Promise< void > {
  if ( working ) {
    return;
  }

  working = true;
  dispatch( { type: 'RETRY' } );

  try {
    let migration = await request< Migration >(
      restPath( '/migration' ),
      title === undefined ? {} : { method: 'POST', data: { title } }
    );
    dispatch( { type: 'SET_MIGRATION', migration } );

    while ( migration.status === 'running' ) {
      migration = await request< Migration >( restPath( '/migration/step' ), {
        method: 'POST',
      } ).catch( ( error: ApiError ) => {
        // Another tab has moved the last ones.
        if ( error.code === 'wedocs_migration_not_running' ) {
          return request< Migration >( restPath( '/migration' ) );
        }

        throw error;
      } );
      dispatch( { type: 'SET_MIGRATION', migration } );
    }
  } catch ( error ) {
    dispatch( { type: 'FAILED', error: ( error as ApiError ).message } );
  } finally {
    working = false;
  }
}

export const migrationStore = createReduxStore( 'wedocs/migration', {
  reducer( state: State = {}, action: Action ): State {
    switch ( action.type ) {
      case 'SET_MIGRATION':
        return { migration: action.migration };
      case 'FAILED':
        return { ...state, error: action.error };
      case 'RETRY':
        return { migration: state.migration };
      default:
        return state;
    }
  },
  actions: {
    /** Loads how far it is, and goes on with a migration that was started before. */
    load: () => ( thunk: Thunk ) => work( thunk ),
    /**
     * Starts the migration and keeps it going. The server refuses a second one.
     * @param title Title of the doc that takes everything.
     */
    start: ( title: string ) => ( thunk: Thunk ) => work( thunk, title ),
  },
  selectors: {
    getMigration: ( state: State ) => state.migration,
    getError: ( state: State ) => state.error,
  },
} );

register( migrationStore );
