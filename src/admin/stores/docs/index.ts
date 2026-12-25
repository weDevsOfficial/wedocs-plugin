/**
 * `wedocs/docs`: every doc of the site with its sections and articles, as the
 * board shows them. Importing this module registers the store.
 */

import { createReduxStore, register } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

import type {
  Doc,
  DocStatus,
  EntryValues,
  Section,
} from '@/features/docs/types';
import { request, restPath } from '@/shared/utils/request';
import { createWrites } from '@/shared/utils/writes';

interface State {
  /** Left out until the first load has answered. */
  readonly docs?: readonly Doc[];
}

type Action =
  | { readonly type: 'SET_DOCS'; readonly docs: readonly Doc[] }
  | {
      readonly type: 'MOVE_SECTION';
      readonly sectionId: number;
      readonly docId: number;
      readonly order: readonly number[];
    };

/** What `GET /docs/board` answers. */
interface Row {
  readonly id: number;
  readonly title: string;
  readonly status: DocStatus;
  readonly modified: string | null;
  readonly edit_url: string | null;
  readonly parent: number;
  readonly slug: string;
  readonly link: string;
  readonly comments: number;
}

interface SectionRow extends Row {
  readonly editor: {
    readonly name: string;
    readonly avatar_url: string;
  } | null;
  readonly articles: readonly Row[];
}

interface DocRow extends Row {
  readonly vendor: boolean;
  readonly sections: readonly SectionRow[];
}

const UNTITLED = __( '(no title)', 'wedocs' );

const base = ( { modified, edit_url: editUrl, ...row }: Row ) => ( {
  id: row.id,
  title: row.title || UNTITLED,
  status: row.status,
  modified: modified ?? '',
  editUrl,
  parent: row.parent,
  slug: row.slug,
  link: row.link,
  comments: row.comments,
} );

const toDoc = ( row: DocRow ): Doc => ( {
  ...base( row ),
  isVendor: row.vendor,
  sections: row.sections.map(
    ( section ): Section => ( {
      ...base( section ),
      editor: section.editor
        ? {
            name: section.editor.name,
            avatarUrl: section.editor.avatar_url || undefined,
          }
        : undefined,
      articles: section.articles.map( base ),
    } )
  ),
} );

const PER_PAGE = 50;

async function fetchDocs(): Promise< Doc[] > {
  const docs: Doc[] = [];

  for ( let page = 1; ; page++ ) {
    const rows = await request< DocRow[] >(
      restPath( '/docs/board', { page, per_page: PER_PAGE } )
    );
    docs.push( ...rows.map( toDoc ) );

    if ( rows.length < PER_PAGE ) {
      return docs;
    }
  }
}

const writes = createWrites( fetchDocs );

async function saveMove(
  sectionId: number,
  docId: number,
  order: readonly number[],
  changesDoc: boolean
): Promise< void > {
  if ( changesDoc ) {
    await request( restPath( `/docs/${ sectionId }` ), {
      method: 'POST',
      data: { parent: docId },
    } );
  }

  const { updated } = await request< { updated: number[] } >(
    restPath( '/docs/order' ),
    { method: 'POST', data: { ids: order } }
  );

  if ( updated.length < order.length ) {
    throw {
      message: __(
        'Some sections kept their place because you may not edit them.',
        'wedocs'
      ),
    };
  }
}

function reducer( state: State = {}, action: Action ): State {
  if ( action.type === 'SET_DOCS' ) {
    return { docs: action.docs };
  }

  if ( action.type === 'MOVE_SECTION' && state.docs ) {
    const sections = new Map(
      state.docs.flatMap( ( doc ) =>
        doc.sections.map( ( section ) => [ section.id, section ] as const )
      )
    );

    return {
      docs: state.docs.map( ( doc ) => {
        if ( doc.id === action.docId ) {
          return {
            ...doc,
            sections: action.order.flatMap(
              ( id ) => sections.get( id ) ?? []
            ),
          };
        }

        return doc.sections.some( ( { id } ) => id === action.sectionId )
          ? {
              ...doc,
              sections: doc.sections.filter(
                ( { id } ) => id !== action.sectionId
              ),
            }
          : doc;
      } ),
    };
  }

  return state;
}

interface Thunk {
  readonly select: { getDocs: () => readonly Doc[] | undefined };
  readonly dispatch: ( action: Action ) => void;
}

/**
 * A change that shows once it is saved. Rejects when it could not be saved; when
 * only the docs could not be loaded after it, the ones on screen stay.
 * @param write
 */
const change =
  < Answer >( write: ( docs?: readonly Doc[] ) => Promise< Answer > ) =>
  async ( { select, dispatch }: Thunk ): Promise< Answer > => {
    const show = ( docs: readonly Doc[] ) =>
      dispatch( { type: 'SET_DOCS', docs } );
    const answer = await writes.save( () => write( select.getDocs() ), show );

    await writes.load().then( show, () => {} );

    return answer;
  };

/**
 * The ids right below a doc, a section or an article, in their order.
 * @param docs
 * @param parent
 */
const below = ( docs: readonly Doc[], parent: number ): number[] =>
  docs
    .flatMap( ( { sections } ) => [
      ...sections,
      ...sections.flatMap( ( { articles } ) => articles ),
    ] )
    .filter( ( entry ) => entry.parent === parent )
    .map( ( { id } ) => id );

const post = < Answer >( path: string, data: object ) =>
  request< Answer >( restPath( path ), { method: 'POST', data } );

export const docsStore = createReduxStore( 'wedocs/docs', {
  reducer,
  actions: {
    /** Loads every doc. Rejects with an `ApiError`; the docs on screen stay. */
    load() {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        dispatch( { type: 'SET_DOCS', docs: await writes.load() } );
      };
    },
    /**
     * Shows a move at once and saves it. Rejects when it could not be saved,
     * after the docs were loaded again as the server has them.
     * @param sectionId
     * @param docId
     * @param order
     */
    moveSection( sectionId: number, docId: number, order: readonly number[] ) {
      return async ( { select, dispatch }: Thunk ): Promise< void > => {
        const changesDoc = ! select
          .getDocs()
          ?.find( ( { id } ) => id === docId )
          ?.sections.some( ( { id } ) => id === sectionId );

        dispatch( { type: 'MOVE_SECTION', sectionId, docId, order } );

        await writes.save(
          () => saveMove( sectionId, docId, order, changesDoc ),
          ( docs ) => dispatch( { type: 'SET_DOCS', docs } )
        );
      };
    },
    /**
     * Saves a new doc, section or article, or some values of one.
     * @param id
     * @param entry
     */
    saveEntry( id: number | undefined, entry: EntryValues ) {
      const { isVendor, ...values } = entry;

      return change( async ( docs ) => {
        const saved = await post< { id: number } >(
          id ? `/docs/${ id }` : '/docs',
          {
            ...values,
            ...( isVendor === undefined
              ? {}
              : { meta: { _is_vendor_doc: isVendor ? '1' : '0' } } ),
          }
        );

        if ( id && values.parent ) {
          // Moved: to the end of its new place.
          const others = below( docs ?? [], values.parent );
          await post( '/docs/order', {
            ids: [ ...others.filter( ( other ) => other !== id ), id ],
          } );
        }

        return saved.id;
      } );
    },
    trashEntry( id: number ) {
      return change( async () => {
        await request( restPath( `/docs/${ id }` ), { method: 'DELETE' } );
      } );
    },
    setPrivate( id: number, isPrivate: boolean ) {
      return change( async () => {
        await post( '/docs/status', {
          ids: [ id ],
          status: isPrivate ? 'private' : 'publish',
        } );
      } );
    },
    orderEntries( ids: readonly number[] ) {
      return change( async () => {
        await post( '/docs/order', { ids } );
      } );
    },
  },
  selectors: {
    getDocs( state: State ): readonly Doc[] | undefined {
      return state.docs;
    },
  },
} );

register( docsStore );
