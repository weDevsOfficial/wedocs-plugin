/** A board without its looks: which card is in which column, and where it goes. */

/** Unique over the columns and the cards of a board together. */
export type BoardId = string | number;

export interface BoardCard {
  readonly id: BoardId;
  readonly title: string;
}

export interface BoardColumn< Card extends BoardCard = BoardCard > {
  readonly id: BoardId;
  readonly title: string;
  /** In reading order. */
  readonly cards: readonly Card[];
}

/** Column id => the ids of its cards, in order. */
export type Layout = Readonly< Record< BoardId, readonly BoardId[] > >;

/** Puts a card at `index` among the cards of a column. */
export type Move< Card extends BoardCard = BoardCard > = (
  card: Card,
  columnId: BoardId,
  index: number
) => void;

export function layoutOf( columns: readonly BoardColumn[] ): Layout {
  return Object.fromEntries(
    columns.map( ( { id, cards } ) => [ id, cards.map( ( card ) => card.id ) ] )
  );
}

/**
 * The column that holds this card, or the column itself when `id` is one.
 * @param columns
 * @param layout
 * @param id
 */
export function columnOf< Column extends BoardColumn >(
  columns: readonly Column[],
  layout: Layout,
  id: BoardId
): Column | undefined {
  return columns.find(
    ( column ) => column.id === id || layout[ column.id ]?.includes( id )
  );
}

/**
 * The layout with the card taken out of its place and put at `index` of a column.
 * @param layout
 * @param cardId
 * @param columnId
 * @param index
 */
export function moveTo(
  layout: Layout,
  cardId: BoardId,
  columnId: BoardId,
  index: number
): Layout {
  const next = Object.fromEntries(
    Object.entries( layout ).map( ( [ id, ids ] ) => [
      id,
      ids.filter( ( other ) => other !== cardId ),
    ] )
  );
  next[ columnId ]?.splice( index, 0, cardId );

  return next;
}
