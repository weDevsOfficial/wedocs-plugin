/** The FAQ screen without its looks: groups as columns, questions as cards, and what a move means for them. */

import { layoutOf, moveTo } from '@/shared/board/layout';
import type { BoardCard, BoardColumn, BoardId } from '@/shared/board/layout';
import type { ApiError } from '@/shared/utils/request';
import type { Group, Question } from '@/stores/faq';

export type {
  Group,
  GroupValues,
  Question,
  QuestionValues,
} from '@/stores/faq';

export interface QuestionCard extends BoardCard {
  readonly question: Question;
}

export interface GroupColumn extends BoardColumn< QuestionCard > {
  readonly group: Group;
}

/**
 * The columns of the board. The id of a group and the id of a question can be
 * the same number, and a question of two groups is two cards: the ids of the
 * board tell them apart.
 * @param groups
 */
export function toColumns( groups: readonly Group[] ): readonly GroupColumn[] {
  const seen = new Set< number >();

  return groups.map( ( group ) => ( {
    id: `group-${ group.id }`,
    title: group.name,
    group,
    cards: group.questions.map( ( question ) => {
      const again = seen.has( question.id );
      seen.add( question.id );

      return {
        id: again
          ? `question-${ question.id }-${ group.id }`
          : `question-${ question.id }`,
        title: question.question,
        question,
      };
    } ),
  } ) );
}

export interface QuestionMove {
  readonly from: GroupColumn;
  readonly to: GroupColumn;
  /** Ids of all questions of `to` in their new order. */
  readonly order: readonly number[];
  readonly changed: boolean;
}

/**
 * What putting a card at `index` of a column does to the groups.
 * @param columns
 * @param card
 * @param columnId
 * @param index
 */
export function moveOf(
  columns: readonly GroupColumn[],
  card: QuestionCard,
  columnId: BoardId,
  index: number
): QuestionMove | null {
  const from = columns.find( ( { cards } ) => cards.includes( card ) );
  const to = columns.find( ( { id } ) => id === columnId );

  if ( ! from || ! to ) {
    return null;
  }

  const cards = new Map(
    columns.flatMap( ( column ) =>
      column.cards.map( ( item ) => [ item.id, item ] as const )
    )
  );
  const order = (
    moveTo( layoutOf( columns ), card.id, columnId, index )[ columnId ] ?? []
  )
    // The question may be in that group already, as another card.
    .filter(
      ( id ) =>
        id === card.id || cards.get( id )?.question.id !== card.question.id
    )
    .flatMap( ( id ) => cards.get( id )?.question.id ?? [] );

  return {
    from,
    to,
    order,
    changed:
      from !== to ||
      String( order ) !== String( to.group.questions.map( ( { id } ) => id ) ),
  };
}

/**
 * The groups to show. A search keeps a group whole when its own name matches,
 * and otherwise only its questions that match.
 * @param groups
 * @param search
 */
export function visibleGroups(
  groups: readonly Group[],
  search: string
): readonly Group[] {
  const words = search.trim().toLocaleLowerCase();
  const matches = ( ...texts: readonly string[] ) =>
    texts.some( ( text ) => text.toLocaleLowerCase().includes( words ) );

  return groups
    .map( ( group ) =>
      matches( group.name )
        ? group
        : {
            ...group,
            questions: group.questions.filter( ( { question, excerpt } ) =>
              matches( question, excerpt )
            ),
          }
    )
    .filter( ( group ) => matches( group.name ) || group.questions.length > 0 );
}

/**
 * What the server says about each value it refused, by the name of its field.
 * @param error
 */
export function fieldErrors( error: ApiError ): Record< string, string > {
  return ( error.data as { params?: Record< string, string > } )?.params ?? {};
}
