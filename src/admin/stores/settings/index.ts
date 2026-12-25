/**
 * `wedocs/settings`: the settings the user may change, described by the
 * server, and what they have changed on screen but not saved yet. Importing
 * this module registers the store.
 */

import { createReduxStore, register } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';

import { request, restPath } from '@/shared/utils/request';

/** A page or a doc picked in a `posts` field. */
export interface Post {
  readonly id: number;
  /** Text as HTML, as WordPress gives it. */
  readonly title: string;
}

export type Value =
  | string
  | number
  | boolean
  | null
  | readonly string[]
  | readonly Post[]
  | Readonly< Record< string, string > >;
export type Values = Readonly< Record< string, Value > >;

export interface Field {
  /** Path in the option, for example `general.print`. */
  readonly key: string;
  readonly type:
    | 'switch'
    | 'select'
    | 'text'
    | 'number'
    | 'page'
    | 'secret'
    | 'color'
    | 'colors'
    | 'image'
    | 'choices'
    | 'order'
    | 'posts'
    | 'template';
  readonly label: string;
  readonly description: string;
  readonly schema: {
    readonly minimum?: number;
    readonly maximum?: number;
    readonly maxLength?: number;
  };
  /** The value while none is saved. */
  readonly default: Value;
  readonly choices: readonly {
    readonly value: string;
    readonly label: string;
  }[];
  /** Not for this user, who does not get the value either. */
  readonly readonly: boolean;
  /** Title of the part of the panel the field is in. */
  readonly section?: string;
  /** What is used while the field is empty. */
  readonly placeholder?: string;
  /** For `choices`: the values that cannot be taken out. */
  readonly fixed?: readonly string[];
  /**
   * For `posts`: the REST base they come from. For `select`: the AI provider
   * whose own list of models takes the place of the choices.
   */
  readonly source?: string;
  /** Shown only while each of these fields has one of these values. */
  readonly show_if?: Readonly< Record< string, readonly string[] > >;
  /** By choice, the values other fields get when it is made. */
  readonly sets?: Readonly< Record< string, Values > >;
  /** For `template`: labels by value of those only weDocs Pro has. */
  readonly locked?: Readonly< Record< string, string > >;
  /** For `template`: the page a preview shows, or why there is none. */
  readonly preview?: { readonly url: string; readonly note: string };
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
  /** The models of an AI provider, by its id. */
  readonly models: Readonly< Record< string, Field[ 'choices' ] > >;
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
      readonly type: 'SET_MODELS';
      readonly provider: string;
      readonly models: Field[ 'choices' ];
    }
  | {
      readonly type: 'CHANGE';
      readonly key: string;
      /** Undefined takes the change back. */
      readonly value: Value | undefined;
    };

// Whether two values are the same, lists and colours by name included.
const same = ( a: Value | undefined, b: Value | undefined ): boolean =>
  JSON.stringify( a ) === JSON.stringify( b );

const without = ( values: Values, drop: ( key: string ) => boolean ): Values =>
  Object.fromEntries(
    Object.entries( values ).filter( ( [ key ] ) => ! drop( key ) )
  );

function reducer(
  state: State = { draft: {}, models: {} },
  action: Action
): State {
  switch ( action.type ) {
    case 'SET_SETTINGS': {
      const { settings, saved = {} } = action;

      return {
        ...state,
        settings,
        draft: without(
          state.draft,
          ( key ) => key in saved && same( saved[ key ], state.draft[ key ] )
        ),
      };
    }
    case 'SET_PAGES':
      return { ...state, pages: action.pages };
    case 'SET_MODELS':
      return {
        ...state,
        models: { ...state.models, [ action.provider ]: action.models },
      };
    case 'CHANGE': {
      const { key, value } = action;
      const draft = without( state.draft, ( other ) => other === key );

      // Back at what is stored is no change.
      return {
        ...state,
        draft:
          value === undefined || same( value, state.settings?.values[ key ] )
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
    /**
     * The models an AI provider offers for the key of the site.
     * @param provider
     */
    loadModels( provider: string ) {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        const { models } = await request< {
          models: { id: string; name: string }[];
        } >( restPath( `/ai/models/${ provider }` ) );

        dispatch( {
          type: 'SET_MODELS',
          provider,
          models: models.map( ( { id, name } ) => ( {
            value: id,
            label: name,
          } ) ),
        } );
      };
    },
    /**
     * The published pages or docs whose title or text has these words. Kept
     * nowhere: each field asks for its own.
     * @param source
     * @param search
     */
    findPosts( source: string, search: string ) {
      return async (): Promise< readonly Post[] > => {
        const query = new URLSearchParams( {
          search,
          per_page: '20',
          status: 'publish',
          _fields: 'id,title',
        } );
        const posts = await request<
          { id: number; title: { rendered: string } }[]
        >( `/wp/v2/${ source }?${ query }` );

        return posts.map( ( { id, title } ) => ( {
          id,
          title: title.rendered,
        } ) );
      };
    },
  },
  selectors: {
    getSettings: ( state: State ) => state.settings,
    getDraft: ( state: State ) => state.draft,
    getPages: ( state: State ) => state.pages,
    getModels: ( state: State, provider: string ) => state.models[ provider ],
  },
} );

register( settingsStore );
