/**
 * `wedocs/trash`: the docs, sections and articles that were moved to Trash,
 * each with the number of entries that went along. Importing this module
 * registers the store.
 */

import { createReduxStore, register } from '@wordpress/data';
import { __, _n, sprintf } from '@wordpress/i18n';

import { request, restPath } from '@/shared/utils/request';
import type { ApiError } from '@/shared/utils/request';
import { createWrites } from '@/shared/utils/writes';

export interface TrashEntry {
  readonly id: number;
  /** Plain text, as every title here. */
  readonly title: string;
  readonly type: 'doc' | 'section' | 'article';
  /** The doc or section above. Its title is null for who may not edit it. */
  readonly parent: {
    readonly id: number;
    readonly title: string | null;
    readonly trashed: boolean;
  } | null;
  /** ISO 8601, as the next one. Null when WordPress has not kept it. */
  readonly trashed_at: string | null;
  /** When WordPress deletes it for good. */
  readonly deleted_at: string | null;
  /** How many sections and articles went along with it. */
  readonly entries: number;
}

interface State {
  /** Left out until the first load has answered. */
  readonly entries?: readonly TrashEntry[];
  /** Why there is nothing to show. */
  readonly error?: string;
}

type Action =
  | { readonly type: 'SET_ENTRIES'; readonly entries: readonly TrashEntry[] }
  | {
      readonly type: 'FAILED';
      readonly error: string;
      /** The entries on screen are not what the server has any more. */
      readonly stale: boolean;
    };

const PER_PAGE = 50;
const UNTITLED = __( '(no title)', 'wedocs' );

const named = ( { parent, ...entry }: TrashEntry ): TrashEntry => ( {
  ...entry,
  title: entry.title || UNTITLED,
  parent:
    parent && parent.title === '' ? { ...parent, title: UNTITLED } : parent,
} );

async function fetchEntries(): Promise< TrashEntry[] > {
  const entries: TrashEntry[] = [];

  for ( let page = 1; ; page++ ) {
    const rows = await request< TrashEntry[] >(
      restPath( '/docs/trash', { page, per_page: PER_PAGE } )
    );
    entries.push( ...rows.map( named ) );

    if ( rows.length < PER_PAGE ) {
      return entries;
    }
  }
}

const writes = createWrites( fetchEntries );

function reducer( state: State = {}, action: Action ): State {
  switch ( action.type ) {
    case 'SET_ENTRIES':
      return { entries: action.entries };
    case 'FAILED':
      return action.stale || ! state.entries ? { error: action.error } : state;
    default:
      return state;
  }
}

interface Thunk {
  readonly dispatch: ( action: Action ) => void;
}

/**
 * A change that shows once it is saved. Rejects with an `ApiError` when it was refused.
 * @param write
 */
const change =
  ( write: () => Promise< unknown > ) =>
  async ( { dispatch }: Thunk ): Promise< void > => {
    const show = ( entries: readonly TrashEntry[] ) =>
      dispatch( { type: 'SET_ENTRIES', entries } );

    await writes.save( write, show );
    // Saved. When the Trash cannot be loaded now, an old one would hide that.
    await writes
      .load()
      .then( show, ( { message }: ApiError ) =>
        dispatch( { type: 'FAILED', error: message, stale: true } )
      );
  };

/**
 * The same for some of them, one after another. One that is refused does not
 * hold up the others: at the end it is said how many were.
 * @param ids
 * @param send
 */
async function each(
  ids: readonly number[],
  send: ( id: number ) => Promise< unknown >
): Promise< void > {
  const refused: ApiError[] = [];

  for ( const id of ids ) {
    await send( id ).catch( ( error: ApiError ) => refused.push( error ) );
  }

  if ( refused.length ) {
    throw {
      ...refused[ 0 ]!,
      message: sprintf(
        /* translators: 1: number of docs, sections or articles, 2: why the first of them was refused. */
        _n(
          '%1$s entry stays in Trash: %2$s',
          '%1$s entries stay in Trash. The first one: %2$s',
          refused.length,
          'wedocs'
        ),
        String( refused.length ),
        refused[ 0 ]!.message
      ),
    };
  }
}

const restoreOne = ( id: number ) =>
  request( restPath( `/docs/${ id }/restore` ), { method: 'POST' } );

const removeOne = ( id: number ) =>
  request( restPath( `/docs/trash/${ id }` ), { method: 'DELETE' } );

/** The server deletes a part with each request, and says what is left. */
async function deleteAll(): Promise< void > {
  for (;;) {
    const { deleted, left } = await request< {
      deleted: number;
      left: number;
    } >( restPath( '/docs/trash' ), { method: 'DELETE' } );

    if ( ! left ) {
      return;
    }

    if ( ! deleted ) {
      throw {
        message: __( 'Some entries could not be deleted.', 'wedocs' ),
      };
    }
  }
}

export const trashStore = createReduxStore( 'wedocs/trash', {
  reducer,
  actions: {
    /** Loads the Trash. When that fails, what is on screen stays. */
    load() {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        await writes.load().then(
          ( entries ) => dispatch( { type: 'SET_ENTRIES', entries } ),
          ( { message }: ApiError ) =>
            dispatch( { type: 'FAILED', error: message, stale: false } )
        );
      };
    },
    restore: ( id: number ) => change( () => restoreOne( id ) ),
    restoreAll: ( ids: readonly number[] ) =>
      change( () => each( ids, restoreOne ) ),
    /**
     * Deletes one for good, with what went along.
     * @param id
     */
    remove: ( id: number ) => change( () => removeOne( id ) ),
    removeAll: ( ids: readonly number[] ) =>
      change( () =>
        each( ids, ( id ) =>
          // Gone already, with the one it was in or by somebody else.
          removeOne( id ).catch( ( error: ApiError ) => {
            if ( error.status !== 404 ) {
              throw error;
            }
          } )
        )
      ),
    empty: () => change( deleteAll ),
  },
  selectors: {
    getEntries: ( state: State ) => state.entries,
    getError: ( state: State ) => state.error,
  },
} );

register( trashStore );
