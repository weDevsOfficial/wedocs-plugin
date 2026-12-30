/**
 * `wedocs/faq`: the FAQ groups with the questions in them, as the board shows
 * them. Importing this module registers the store.
 *
 * A move, a new order and the switch of a group show at once and are saved in
 * the background. Everything else waits for the server and loads the board again.
 */

import { createReduxStore, register } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

import type { DocStatus } from '@/shared/components/StatusDot';
import { request, restPath } from '@/shared/utils/request';
import type { ApiError, RequestOptions } from '@/shared/utils/request';
import { createWrites } from '@/shared/utils/writes';

export interface Question {
  readonly id: number;
  /** Plain text. */
  readonly question: string;
  /** The first words of the answer, as plain text. */
  readonly excerpt: string;
  /** Whether readers see the answer without a click. */
  readonly open: boolean;
  readonly status: DocStatus;
  /** ISO 8601 with a time zone, null when the site has no date for it. */
  readonly modified: string | null;
  readonly editable: boolean;
}

export interface Group {
  readonly id: number;
  /** Plain text. */
  readonly name: string;
  /** Whether readers see the group. */
  readonly active: boolean;
  /** Id of its picture in the media library, 0 for none. */
  readonly icon: number;
  readonly icon_url: string;
  /** In their order. A question of two groups is in both. */
  readonly questions: readonly Question[];
}

/** What the form of a question changes. */
export interface QuestionValues {
  readonly question?: string;
  /** HTML. */
  readonly answer?: string;
  readonly open?: boolean;
  readonly groups?: readonly number[];
}

export type GroupValues = Partial< Pick< Group, 'name' | 'icon' | 'active' > >;

interface State {
  /** Left out until the first load has answered. */
  readonly groups?: readonly Group[];
  /** Why there is nothing to show. */
  readonly error?: string;
}

type Action =
  | { readonly type: 'SET_GROUPS'; readonly groups: readonly Group[] }
  | {
      readonly type: 'FAILED';
      readonly error: string;
      /** The groups on screen are not what the server has any more. */
      readonly stale: boolean;
    }
  | {
      readonly type: 'SET_ACTIVE';
      readonly id: number;
      readonly active: boolean;
    }
  | { readonly type: 'ORDER_GROUPS'; readonly order: readonly number[] }
  | {
      readonly type: 'MOVE_QUESTION';
      readonly id: number;
      readonly from: number;
      readonly to: number;
      readonly order: readonly number[];
    };

const PER_PAGE = 50;

async function fetchGroups(): Promise< Group[] > {
  const groups: Group[] = [];

  for ( let page = 1; ; page++ ) {
    const rows = await request< Group[] >(
      restPath( '/faq-groups', { page, per_page: PER_PAGE } )
    );
    groups.push( ...rows );

    if ( rows.length < PER_PAGE ) {
      return groups;
    }
  }
}

const writes = createWrites( fetchGroups );

function reducer( state: State = {}, action: Action ): State {
  const groups = state.groups ?? [];

  switch ( action.type ) {
    case 'SET_GROUPS':
      return { groups: action.groups };
    case 'FAILED':
      return action.stale || ! state.groups ? { error: action.error } : state;
    case 'SET_ACTIVE':
      return {
        groups: groups.map( ( group ) =>
          group.id === action.id ? { ...group, active: action.active } : group
        ),
      };
    case 'ORDER_GROUPS':
      return {
        groups: action.order.flatMap(
          ( id ) => groups.find( ( group ) => group.id === id ) ?? []
        ),
      };
    case 'MOVE_QUESTION': {
      const questions = new Map(
        groups.flatMap( ( group ) =>
          group.questions.map(
            ( question ) => [ question.id, question ] as const
          )
        )
      );

      return {
        groups: groups.map( ( group ) => {
          if ( group.id === action.to ) {
            return {
              ...group,
              questions: action.order.flatMap(
                ( id ) => questions.get( id ) ?? []
              ),
            };
          }

          return group.id === action.from
            ? {
                ...group,
                questions: group.questions.filter(
                  ( { id } ) => id !== action.id
                ),
              }
            : group;
        } ),
      };
    }
    default:
      return state;
  }
}

/**
 * Saves an order. The server answers with the ids that have their place now.
 * @param path
 * @param ids
 */
async function saveOrder(
  path: string,
  ids: readonly number[]
): Promise< void > {
  const { updated } = await request< { updated: number[] } >(
    restPath( path ),
    {
      method: 'POST',
      data: { ids },
    }
  );

  if ( updated.length < ids.length ) {
    throw {
      message: __(
        'Some of them kept their place: they are gone, or you may not edit them.',
        'wedocs'
      ),
    };
  }
}

interface Thunk {
  readonly select: { getGroups: () => readonly Group[] | undefined };
  readonly dispatch: ( action: Action ) => void;
}

/**
 * A write that the board shows only after the server has done it.
 * @param path
 * @param options
 */
const thenReload =
  ( path: string, options: RequestOptions ) =>
  async ( { dispatch }: Thunk ): Promise< void > => {
    const show = ( groups: readonly Group[] ) =>
      dispatch( { type: 'SET_GROUPS', groups } );

    await writes.save( () => request( restPath( path ), options ), show );
    // Saved. When the board cannot be loaded now, an old one would hide that.
    await writes
      .load()
      .then( show, ( { message }: ApiError ) =>
        dispatch( { type: 'FAILED', error: message, stale: true } )
      );
  };

export const faqStore = createReduxStore( 'wedocs/faq', {
  reducer,
  actions: {
    /** Loads every group. When that fails, what is on screen stays. */
    load() {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        await writes.load().then(
          ( groups ) => dispatch( { type: 'SET_GROUPS', groups } ),
          ( { message }: ApiError ) =>
            dispatch( { type: 'FAILED', error: message, stale: false } )
        );
      };
    },
    /**
     * Shows a move at once and saves it, as every write here rejecting with an
     * `ApiError` when it could not be saved.
     * @param id    Question.
     * @param from  Group it is taken out of.
     * @param to    Group it is put into, which can be the same.
     * @param order Ids of all questions of that group in their new order.
     */
    moveQuestion(
      id: number,
      from: number,
      to: number,
      order: readonly number[]
    ) {
      return async ( { select, dispatch }: Thunk ): Promise< void > => {
        // It stays in the other groups it is in.
        const groups = ( select.getGroups() ?? [] )
          .filter( ( group ) => group.questions.some( ( q ) => q.id === id ) )
          .map( ( group ) => group.id )
          .filter( ( group ) => group !== from && group !== to );

        dispatch( { type: 'MOVE_QUESTION', id, from, to, order } );

        await writes.save(
          async () => {
            if ( from !== to ) {
              await request( restPath( `/faqs/${ id }` ), {
                method: 'POST',
                data: { groups: [ to, ...groups ] },
              } );
            }

            await saveOrder( '/faqs/order', order );
          },
          ( loaded ) => dispatch( { type: 'SET_GROUPS', groups: loaded } )
        );
      };
    },
    /** @param order Ids of all groups in their new order. */
    orderGroups( order: readonly number[] ) {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        dispatch( { type: 'ORDER_GROUPS', order } );

        await writes.save(
          () => saveOrder( '/faq-groups/order', order ),
          ( groups ) => dispatch( { type: 'SET_GROUPS', groups } )
        );
      };
    },
    /**
     * Shows a group to readers, or hides it.
     * @param id
     * @param active
     */
    setActive( id: number, active: boolean ) {
      return async ( { dispatch }: Thunk ): Promise< void > => {
        dispatch( { type: 'SET_ACTIVE', id, active } );

        await writes.save(
          () =>
            request( restPath( `/faq-groups/${ id }` ), {
              method: 'POST',
              data: { active },
            } ),
          ( groups ) => dispatch( { type: 'SET_GROUPS', groups } )
        );
      };
    },
    /**
     * Creates a group, or changes one when it has an id.
     * @param id
     * @param data
     */
    saveGroup: ( id: number | undefined, data: GroupValues ) =>
      thenReload( id ? `/faq-groups/${ id }` : '/faq-groups', {
        method: 'POST',
        data,
      } ),
    duplicateGroup: ( id: number ) =>
      thenReload( `/faq-groups/${ id }/duplicate`, { method: 'POST' } ),
    deleteGroup: ( id: number ) =>
      thenReload( `/faq-groups/${ id }`, { method: 'DELETE' } ),
    /**
     * Creates a question, or changes one when it has an id.
     * @param id
     * @param data
     */
    saveQuestion: ( id: number | undefined, data: QuestionValues ) =>
      thenReload( id ? `/faqs/${ id }` : '/faqs', { method: 'POST', data } ),
    deleteQuestion: ( id: number ) =>
      thenReload( `/faqs/${ id }`, { method: 'DELETE' } ),
    /**
     * Gets a question with its whole answer, which the board does not have.
     * @param id
     */
    loadQuestion( id: number ) {
      return () =>
        request< Required< QuestionValues > >( restPath( `/faqs/${ id }` ) );
    },
  },
  selectors: {
    getGroups: ( state: State ) => state.groups,
    getError: ( state: State ) => state.error,
  },
} );

register( faqStore );
