/**
 * `wedocs/settings`: the settings the user may change, described by the
 * server, and what they have changed on screen but not saved yet. Importing
 * this module registers the store.
 */

import { createReduxStore, register } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';

import { request, restPath } from '@/shared/utils/request';

export type Value = string | number | boolean | null;
export type Values = Readonly< Record< string, Value > >;

export interface Field {
  /** Path in the option, for example `general.print`. */
  readonly key: string;
  readonly type: 'switch' | 'select' | 'text' | 'number' | 'page' | 'secret';
  readonly label: string;
  readonly description: string;
  readonly schema: {
    readonly minimum?: number;
    readonly maximum?: number;
    readonly maxLength?: number;
  };
  readonly choices: readonly {
    readonly value: string;
    readonly label: string;
  }[];
  readonly readonly: boolean;
}

/** What `GET /settings` and a save answer. */
interface Settings {
  readonly groups: readonly {
    readonly id: string;
    readonly fields: readonly Field[];
  }[];
  readonly values: Values;
  /** Whether each secret is set. The secret itself never leaves the server. */
  readonly secrets: Readonly< Record< string, boolean > >;
}

export interface Page {
  readonly id: number;
  readonly title: string;
}

interface State {
  readonly settings?: Settings;
  readonly draft: Values;
  readonly pages?: readonly Page[];
}

type Action =
  | {
      readonly type: 'SET_SETTINGS';
      readonly settings: Settings;
      /** What was saved. A field changed again meanwhile keeps its change. */
      readonly saved?: Values;
    }
  | { readonly type: 'SET_PAGES'; readonly pages: readonly Page[] }
  | {
      readonly type: 'CHANGE';
      readonly key: string;
      /** Undefined takes the change back. */
      readonly value: Value | undefined;
    };

const without = ( values: Values, drop: ( key: string ) => boolean ): Values =>
  Object.fromEntries(
    Object.entries( values ).filter( ( [ key ] ) => ! drop( key ) )
  );

function reducer( state: State = { draft: {} }, action: Action ): State {
  switch ( action.type ) {
    case 'SET_SETTINGS': {
      const { settings, saved = {} } = action;

      return {
        ...state,
        settings,
        draft: without(
          state.draft,
          ( key ) => key in saved && saved[ key ] === state.draft[ key ]
        ),
      };
    }
    case 'SET_PAGES':
      return { ...state, pages: action.pages };
    case 'CHANGE': {
      const { key, value } = action;
      const draft = without( state.draft, ( other ) => other === key );

      // Back at what is stored is no change.
      return {
        ...state,
        draft:
          value === undefined || value === state.settings?.values[ key ]
            ? draft
            : { ...draft, [ key ]: value },
      };
    }
    default:
      return state;
  }
}

interface Thunk {
  readonly dispatch: ( action: Action ) => void;
}

export const settingsStore = createReduxStore( 'wedocs/settings', {
  reducer,
  actions: {
    change( key: string, value: Value | undefined ): Action {
      return { type: 'CHANGE', key, value };
    },
    /** Rejects with an `ApiError`. */
    load() {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        dispatch( {
          type: 'SET_SETTINGS',
          settings: await request< Settings >( restPath( '/settings' ) ),
        } );
      };
    },
    /**
     * Saves these values and nothing else. Rejects with an `ApiError`; its
     * `data.params` names the field the server refused.
     * @param values
     */
    save( values: Values ) {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        const settings = await request< Settings >( restPath( '/settings' ), {
          method: 'POST',
          data: { values },
        } );
        dispatch( { type: 'SET_SETTINGS', settings, saved: values } );
      };
    },
    /** The pages a page field offers. */
    loadPages() {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        // shortcut: the first 100 pages by title, make it a search when a site needs more.
        const pages = await request<
          { id: number; title: { rendered: string } }[]
        >(
          '/wp/v2/pages?per_page=100&orderby=title&order=asc&_fields=id,title'
        );

        dispatch( {
          type: 'SET_PAGES',
          pages: pages.map( ( { id, title } ) => ( {
            id,
            title: decodeEntities( title.rendered ),
          } ) ),
        } );
      };
    },
  },
  selectors: {
    getSettings: ( state: State ) => state.settings,
    getDraft: ( state: State ) => state.draft,
    getPages: ( state: State ) => state.pages,
  },
} );

register( settingsStore );
