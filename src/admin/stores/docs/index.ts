/**
 * `wedocs/docs`: every doc of the site with its sections and articles, as the
 * board shows them. Importing this module registers the store.
 */

import { createReduxStore, register } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

import type { Doc, DocStatus, Section } from '@/features/docs/types';
import { request, restPath } from '@/shared/utils/request';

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
}

interface SectionRow extends Row {
  readonly editor: {
    readonly name: string;
    readonly avatar_url: string;
  } | null;
  readonly articles: readonly Pick< Row, 'id' | 'title' | 'edit_url' >[];
}

interface DocRow extends Row {
  readonly sections: readonly SectionRow[];
}

const UNTITLED = __( '(no title)', 'wedocs' );

const base = ( { id, title, status, modified }: Row ) => ( {
  id,
  title: title || UNTITLED,
  status,
  modified: modified ?? '',
} );

const toDoc = ( row: DocRow ): Doc => ( {
  ...base( row ),
  sections: row.sections.map(
    ( section ): Section => ( {
      ...base( section ),
      editUrl: section.edit_url,
      editor: section.editor
        ? {
            name: section.editor.name,
            avatarUrl: section.editor.avatar_url || undefined,
          }
        : undefined,
      articles: section.articles.map( ( article ) => ( {
        id: article.id,
        title: article.title || UNTITLED,
        editUrl: article.edit_url,
      } ) ),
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

// Moves are saved one after another: two at once could store the older order last.
let queue: Promise< unknown > = Promise.resolve();
let waiting = 0;
let moves = 0;
// Whether a move was refused since the docs were last loaded.
let refused = false;

/** The docs as the server has them, never from before a move that was made meanwhile. */
async function fetchAfterMoves(): Promise< Doc[] > {
  for (;;) {
    await queue;
    const before = moves;
    const docs = await fetchDocs();

    if ( before === moves ) {
      return docs;
    }
  }
}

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

export const docsStore = createReduxStore( 'wedocs/docs', {
  reducer,
  actions: {
    /** Loads every doc. Rejects with an `ApiError`; the docs on screen stay. */
    load() {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        dispatch( { type: 'SET_DOCS', docs: await fetchAfterMoves() } );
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
        moves++;
        waiting++;

        const saved = queue.then( () =>
          saveMove( sectionId, docId, order, changesDoc )
        );
        queue = saved.catch( () => {
          refused = true;
        } );

        try {
          await saved;
        } finally {
          waiting--;

          // The last one waiting, refused or not, clears up after all of them.
          if ( refused && ! waiting ) {
            refused = false;
            await fetchAfterMoves().then(
              ( docs ) => dispatch( { type: 'SET_DOCS', docs } ),
              () => {
                refused = true;
              }
            );
          }
        }
      };
    },
  },
  selectors: {
    getDocs( state: State ): readonly Doc[] | undefined {
      return state.docs;
    },
  },
} );

register( docsStore );
