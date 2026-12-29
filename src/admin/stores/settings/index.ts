/**
 * `wedocs/settings`: the settings the user may change, described by the
 * server, and what they have changed on screen but not saved yet. Importing
 * this module registers the store.
 */

import { createReduxStore, register } from '@wordpress/data';

import { request, restPath } from '@/shared/utils/request';
import type { ApiError } from '@/shared/utils/request';
import { createWrites } from '@/shared/utils/writes';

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

/** Lists of values by the key of another field. */
type Conditions = Readonly< Record< string, readonly string[] > >;

export interface Field {
  /** Path in the option, for example `general.print`. */
  readonly key: string;
  readonly type:
    | 'switch'
    | 'select'
    | 'text'
    | 'number'
    | 'page'
    | 'providers'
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
   * whose own list of models takes the place of the choices. For `secret`: the
   * AI provider that can test the one that is saved.
   */
  readonly source?: string;
  /** For `secret`: where to get one. */
  readonly link?: string;
  /** Shown only while each of these fields has one of these values. */
  readonly show_if?: Conditions;
  /** For `order`: by choice, when it shows. It keeps its place meanwhile. */
  readonly choices_if?: Readonly< Record< string, Conditions > >;
  /** By choice, the values other fields get when it is made. */
  readonly sets?: Readonly< Record< string, Values > >;
  /** For `template`: labels by value of those only weDocs Pro has. */
  readonly locked?: Readonly< Record< string, string > >;
  /** For `template`: the choices without a dark look. */
  readonly light_only?: readonly string[];
  /** By choice, what suits this site better: a value to `set`, or a page to `open`. */
  readonly advice?: Readonly<
    Record<
      string,
      {
        readonly title?: string;
        readonly text?: string;
        readonly label: string;
        readonly set?: string;
        readonly open?: string;
      }
    >
  >;
  /** For `switch`: what is missing before it can be on, and the panel to go to. */
  readonly needs?: {
    readonly text: string;
    readonly label?: string;
    readonly to?: string;
  };
  /** For `template`: the page a preview shows, or why there is none. */
  readonly preview?: { readonly url: string; readonly note: string };
  /** For `page`: the shortcode the page should have. */
  readonly shortcode?: string;
}

/** A page or a post that shows a shortcode, or the block that is the same. */
export interface ShortcodePage {
  readonly id: number;
  readonly title: string;
  readonly status: string;
  /** Empty while nobody can see it. */
  readonly view: string;
  readonly edit: string;
}

export interface ShortcodePages {
  /** By shortcode. One the site does not have is not in it. */
  readonly pages: Readonly< Record< string, readonly ShortcodePage[] > >;
  /** Ids of pages Elementor draws: what is added to their text shows nowhere. */
  readonly elsewhere: readonly number[];
}

/** What `GET /settings` and a save answer. */
export interface Settings {
  readonly groups: readonly {
    readonly id: string;
    readonly fields: readonly Field[];
  }[];
  readonly values: Values;
  /** Whether each secret is set. The secret itself never leaves the server. */
  readonly secrets: Readonly< Record< string, boolean > >;
}

interface State {
  readonly settings?: Settings;
  /** Why there is nothing to show. */
  readonly error?: string;
  readonly draft: Values;
  /** The models of an AI provider, by its id. */
  readonly models: Readonly< Record< string, Field[ 'choices' ] > >;
  /** Which pages show which shortcode, once somebody has asked. */
  readonly shortcodePages?: ShortcodePages;
}

type Action =
  | { readonly type: 'LOADING' }
  | { readonly type: 'FAILED'; readonly error: string }
  | {
      readonly type: 'SET_SETTINGS';
      readonly settings: Settings;
      /** What was saved. A field changed again meanwhile keeps its change. */
      readonly saved?: Values;
    }
  | {
      readonly type: 'SET_MODELS';
      readonly provider: string;
      readonly models: Field[ 'choices' ];
    }
  | { readonly type: 'SET_PAGES'; readonly shortcodePages: ShortcodePages }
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
    case 'LOADING':
      return { ...state, error: undefined };
    case 'FAILED':
      return { ...state, error: action.error };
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
    case 'SET_MODELS':
      return {
        ...state,
        models: { ...state.models, [ action.provider ]: action.models },
      };
    case 'SET_PAGES':
      return { ...state, shortcodePages: action.shortcodePages };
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

const writes = createWrites( () =>
  request< Settings >( restPath( '/settings' ) )
);

// Published pages or docs, from the REST API of WordPress.
const requestPosts = async (
  source: string,
  query: Readonly< Record< string, string > >
): Promise< readonly Post[] > => {
  const posts = await request< { id: number; title: { rendered: string } }[] >(
    `/wp/v2/${ source }?${ new URLSearchParams( {
      ...query,
      status: 'publish',
      _fields: 'id,title',
    } ) }`
  );

  return posts.map( ( { id, title } ) => ( { id, title: title.rendered } ) );
};

const requestShortcodePages = () =>
  request< ShortcodePages >( restPath( '/shortcode-pages' ) );

export const settingsStore = createReduxStore( 'wedocs/settings', {
  reducer,
  actions: {
    change( key: string, value: Value | undefined ): Action {
      return { type: 'CHANGE', key, value };
    },
    /** Loads the settings. When that fails, what is on screen stays. */
    load() {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        dispatch( { type: 'LOADING' } );
        await writes.load().then(
          ( settings ) => dispatch( { type: 'SET_SETTINGS', settings } ),
          ( { message }: ApiError ) =>
            dispatch( { type: 'FAILED', error: message } )
        );
      };
    },
    /**
     * Saves these values and nothing else. Rejects with an `ApiError`; its
     * `data.params` names the field the server refused.
     * @param values
     */
    save( values: Values ) {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        const settings = await writes.save(
          () =>
            request< Settings >( restPath( '/settings' ), {
              method: 'POST',
              data: { values },
            } ),
          ( stored ) => dispatch( { type: 'SET_SETTINGS', settings: stored } )
        );
        dispatch( { type: 'SET_SETTINGS', settings, saved: values } );
      };
    },
    /**
     * The models an AI provider offers for the key of the site. Gives back how
     * many, 0 when they are only the ones that come with weDocs.
     * @param provider
     * @param isNew    Whether to ask the provider although its list is kept.
     */
    loadModels( provider: string, isNew = false ) {
      return async ( { dispatch }: Thunk ): Promise< number > => {
        const { models, dynamic } = await request< {
          models: { id: string; name: string }[];
          dynamic: boolean;
        } >(
          restPath(
            `/ai/models/${ provider }`,
            isNew ? { refresh: true } : undefined
          )
        );

        dispatch( {
          type: 'SET_MODELS',
          provider,
          models: models.map( ( { id, name } ) => ( {
            value: id,
            label: name,
          } ) ),
        } );

        return dynamic ? models.length : 0;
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
        return requestPosts( source, {
          search,
          per_page: '20',
          // A word in the title counts more than one in the text.
          ...( search
            ? { orderby: 'relevance' }
            : { orderby: 'title', order: 'asc' } ),
        } );
      };
    },
    /**
     * One of them by its id. Undefined when it is gone or not published.
     * @param source
     * @param id
     */
    findPost( source: string, id: number ) {
      return async (): Promise< Post | undefined > =>
        ( await requestPosts( source, { include: String( id ) } ) )[ 0 ];
    },
    /** Loads which pages show which shortcode. Rejects with an `ApiError`. */
    loadShortcodePages() {
      return async ( { dispatch }: Thunk ): Promise< void > =>
        dispatch( {
          type: 'SET_PAGES',
          shortcodePages: await requestShortcodePages(),
        } );
    },
    /**
     * The terms of a taxonomy, to choose from by their slug.
     * @param taxonomy REST base.
     */
    findTerms( taxonomy: string ) {
      return async (): Promise< Field[ 'choices' ] > =>
        (
          await request< { slug: string; name: string }[] >(
            `/wp/v2/${ taxonomy }?per_page=100&_fields=slug,name`
          )
        ).map( ( { slug, name } ) => ( { value: slug, label: name } ) );
    },
    /**
     * Puts a shortcode at the end of a page, or on a new one that is published.
     * WordPress decides whether the user may. Gives back the page.
     * @param shortcode
     * @param page      Id, or the title of a new page.
     */
    addToPage( shortcode: string, page: number | string ) {
      return async ( {
        dispatch,
      }: Thunk ): Promise< { id: number; link: string } > => {
        const block = `<!-- wp:shortcode -->\n${ shortcode }\n<!-- /wp:shortcode -->`;
        const path = '/wp/v2/pages';
        let data: Record< string, string >;

        if ( typeof page === 'string' ) {
          data = { title: page, content: block, status: 'publish' };
        } else {
          const { content } = await request< { content: { raw: string } } >(
            `${ path }/${ page }?context=edit&_fields=content`
          );
          // A page of the classic editor stays one.
          const isBlocks =
            ! content.raw.trim() || content.raw.includes( '<!-- wp:' );
          data = {
            content: [ content.raw, isBlocks ? block : shortcode ]
              .filter( Boolean )
              .join( '\n\n' ),
          };
        }

        const saved = await request< { id: number; link: string } >(
          typeof page === 'string' ? path : `${ path }/${ page }`,
          { method: 'POST', data }
        );
        // The page is there, also when the list does not come.
        await requestShortcodePages().then(
          ( shortcodePages ) =>
            dispatch( { type: 'SET_PAGES', shortcodePages } ),
          () => undefined
        );

        return saved;
      };
    },
  },
  selectors: {
    getSettings: ( state: State ) => state.settings,
    getError: ( state: State ) => state.error,
    getDraft: ( state: State ) => state.draft,
    getModels: ( state: State, provider: string ) => state.models[ provider ],
    getShortcodePages: ( state: State ) => state.shortcodePages,
  },
} );

register( settingsStore );
