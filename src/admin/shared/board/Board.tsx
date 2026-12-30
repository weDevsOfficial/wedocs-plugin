/**
 * The board: columns with cards. A card is dragged with the mouse, a finger
 * (after a short press, so a swipe still scrolls) or the keyboard, within its
 * column or into another. The screen says what a column head, a card and its
 * menu look like.
 *
 * plugin-ui's `Sortable` is a single list and keeps its own copy of dnd-kit to
 * itself, so a column that is a drop target of its own needs dnd-kit directly.
 */

import {
  DndContext,
  DragOverlay,
  closestCorners,
  useDroppable,
} from '@dnd-kit/core';
import type {
  Announcements,
  CollisionDetection,
  DragEndEvent,
  DragOverEvent,
  DragStartEvent,
} from '@dnd-kit/core';
import {
  SortableContext,
  verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { __, sprintf } from '@wordpress/i18n';
import { useCallback, useMemo, useRef, useState } from 'react';
import type { JSX, ReactNode } from 'react';

import {
  dropAnimation,
  useDragSensors,
  useScrollLeft,
  isOutOfReach,
} from './drag';
import { DashedPlace, InHand, SortableCard } from './SortableCard';
import { columnOf, layoutOf, moveTo } from './layout';
import type { BoardCard, BoardColumn, BoardId, Layout, Move } from './layout';

export interface BoardProps<
  Card extends BoardCard,
  Column extends BoardColumn< Card >,
> {
  readonly columns: readonly Column[];
  /** What is beside the title on top of a column. It draws the title itself. */
  readonly head: ( column: Column ) => ReactNode;
  /**
   * A card. `lifted`: in the hand. `live`: the card itself, which can be
   * pressed, and not a picture of it.
   */
  readonly face: (
    card: Card,
    state: { readonly lifted?: boolean; readonly live?: boolean }
  ) => ReactNode;
  readonly menu: ( card: Card, column: Column ) => ReactNode;
  /** Under the cards of a column. */
  readonly foot?: ( column: Column ) => ReactNode;
  /** Shown in a column without cards. */
  readonly emptyLabel: ( column: Column ) => string;
  /** How to move a card with the keyboard, for screen readers. */
  readonly dragHelp: string;
  /** Left out, the cards stay where they are. */
  readonly onMove?: Move< Card >;
  /** Text for screen readers while a card is in the hand. */
  readonly onAnnounce: ( message: string ) => void;
}

/** A drag in progress: the card, and where every card would be if it were dropped now. */
interface Drag {
  readonly id: BoardId;
  /** The card or the column under it. */
  readonly overId: BoardId;
  readonly layout: Layout;
}

// The board announces in its own words, through `onAnnounce`.
const SILENT: Announcements = {
  onDragStart: () => undefined,
  onDragOver: () => undefined,
  onDragEnd: () => undefined,
  onDragCancel: () => undefined,
};

// The place nearest to the card, in the column the pointer is in: far below a
// short column the nearest card of all is one of its taller neighbour's.
// Between two columns, and for the keyboard, every place counts.
const closestInColumn: CollisionDetection = ( args ) => {
  const x = args.pointerCoordinates?.x;
  const column = args.droppableContainers.filter( ( { id } ) => {
    const rect = args.droppableRects.get( id );

    return x !== undefined && rect && rect.left <= x && x <= rect.right;
  } );

  return closestCorners( {
    ...args,
    droppableContainers: column.length ? column : args.droppableContainers,
  } );
};

function ColumnFrame( {
  column,
  empty,
  head,
  children,
}: {
  readonly column: BoardColumn;
  /** Without a card to aim at, the column itself is where one can land. */
  readonly empty: boolean;
  readonly head: ReactNode;
  readonly children: ReactNode;
} ): JSX.Element {
  const { setNodeRef } = useDroppable( { id: column.id, disabled: ! empty } );

  return (
    <section
      data-testid={ `wedocs-column-${ column.id }` }
      data-slide={ `column-${ column.id }` }
      ref={ setNodeRef }
      aria-label={ column.title }
      className="flex w-[calc(100vw-2.5rem)] shrink-0 snap-center flex-col md:w-74.5"
    >
      { /* It stays while the cards go by, and they fade out below it. Wider than the column, for the shadow of the cards. */ }
      <div className="sticky top-0 z-10 -mx-2 bg-background px-2 pt-5 after:pointer-events-none after:absolute after:inset-x-0 after:top-full after:h-4 after:bg-linear-to-b after:from-background after:to-transparent">
        <div className="flex items-center gap-3 rounded-xl bg-card py-3 ps-3 pe-2 shadow-card">
          { head }
        </div>
      </div>
      <div aria-hidden="true" className="h-4 shrink-0" />
      { children }
    </section>
  );
}

export function Board<
  Card extends BoardCard,
  Column extends BoardColumn< Card >,
>( {
  columns,
  head,
  face,
  menu,
  foot,
  emptyLabel,
  dragHelp,
  onMove,
  onAnnounce,
}: BoardProps< Card, Column > ): JSX.Element {
  const [ drag, setDrag ] = useState< Drag | null >( null );
  const sensors = useDragSensors();
  const box = useRef< HTMLDivElement >( null );
  const detect = useScrollLeft(
    box,
    drag !== null,
    useCallback< CollisionDetection >(
      ( args ) =>
        isOutOfReach(
          args.pointerCoordinates,
          box.current ? [ box.current.getBoundingClientRect() ] : []
        )
          ? []
          : closestInColumn( args ),
      []
    )
  );

  const home = useMemo( () => layoutOf( columns ), [ columns ] );
  const layout = drag?.layout ?? home;
  // Every place a card passes draws the board again. What is in the cards does
  // not change then, so the same elements are used, and React leaves them alone.
  const { cards, frames } = useMemo(
    () => ( {
      cards: new Map(
        columns.flatMap( ( column ) =>
          column.cards.map( ( card ) => [
            card.id,
            {
              card,
              live: face( card, { live: true } ),
              menu: menu( card, column ),
            },
          ] )
        )
      ),
      frames: new Map(
        columns.map( ( column ) => [
          column.id,
          { head: head( column ), foot: foot?.( column ) },
        ] )
      ),
    } ),
    [ columns, face, foot, head, menu ]
  );
  const inHand = drag ? cards.get( drag.id )?.card : undefined;
  const homeColumn = drag ? columnOf( columns, home, drag.id ) : undefined;

  // Where the card in the hand would land: a column and a place among its cards.
  function target( overId: BoardId ): { column: Column; index: number } | null {
    const column = columnOf( columns, layout, overId );
    const ids = column && layout[ column.id ];

    if ( ! drag || ! column || ! ids ) {
      return null;
    }

    // A column is only aimed at while it is empty.
    return { column, index: overId === column.id ? 0 : ids.indexOf( overId ) };
  }

  function start( { active }: DragStartEvent ): void {
    const column = columnOf( columns, home, active.id );
    const ids = column ? home[ column.id ] ?? [] : [];

    setDrag( { id: active.id, overId: active.id, layout: home } );
    onAnnounce(
      sprintf(
        /* translators: 1: title of a card, 2: its place in the list, 3: number of cards, 4: title of the column it is in. */
        __( 'Picked up %1$s. Position %2$d of %3$d in %4$s.', 'wedocs' ),
        cards.get( active.id )?.card.title ?? '',
        ids.indexOf( active.id ) + 1,
        ids.length,
        column?.title ?? ''
      )
    );
  }

  function moveOver( { active, over: hit }: DragOverEvent ): void {
    // Off the board: a drop there puts the card back, so its place is at home again.
    if ( drag && ! hit ) {
      setDrag( { id: drag.id, overId: drag.id, layout: home } );
      return;
    }

    const to = hit && target( hit.id );

    // The first report is the card over its own place: "picked up" said that.
    if ( ! drag || ! hit || ! to || hit.id === drag.overId ) {
      return;
    }

    let { index } = to;
    let next = layout;

    // Within a column dnd-kit makes room itself; another column gets the card.
    if ( columnOf( columns, layout, drag.id ) !== to.column ) {
      const top = active.rect.current.translated?.top ?? 0;

      if (
        hit.id !== to.column.id &&
        top > hit.rect.top + hit.rect.height / 2
      ) {
        index++;
      }

      next = moveTo( layout, drag.id, to.column.id, index );
    }

    setDrag( { id: drag.id, overId: hit.id, layout: next } );

    onAnnounce(
      sprintf(
        /* translators: 1: title of a card, 2: its place in the list, 3: number of cards, 4: title of the column it is in. */
        __( '%1$s is over position %2$d of %3$d in %4$s.', 'wedocs' ),
        inHand?.title ?? '',
        index + 1,
        next[ to.column.id ]?.length ?? 0,
        to.column.title
      )
    );
  }

  function putBack(): void {
    setDrag( null );
    onAnnounce(
      sprintf(
        /* translators: %s: title of a card. */
        __( 'Move cancelled. %s is back in its place.', 'wedocs' ),
        inHand?.title ?? ''
      )
    );
  }

  function drop( { over: hit }: DragEndEvent ): void {
    const to = hit && target( hit.id );

    if ( ! to || ! inHand ) {
      putBack();
      return;
    }

    setDrag( null );
    onMove?.( inHand, to.column.id, to.index );
  }

  return (
    <DndContext
      sensors={ sensors }
      collisionDetection={ detect }
      onDragStart={ start }
      onDragOver={ moveOver }
      onDragEnd={ drop }
      onDragCancel={ putBack }
      accessibility={ {
        announcements: SILENT,
        screenReaderInstructions: { draggable: dragHelp },
      } }
    >
      <div
        ref={ box }
        // Snapping would fight the scroll that follows a dragged card.
        className={ `min-h-0 flex-1 overflow-auto scroll-px-5 ${
          drag ? '' : 'max-md:snap-x max-md:snap-mandatory'
        }` }
      >
        <div className="flex min-h-full w-max gap-4 px-5 pb-6 md:gap-10.5 md:px-7.5">
          { columns.map( ( column ) => {
            const ids = layout[ column.id ] ?? [];
            const items = ids.map( ( id ) => {
              const parts = cards.get( id );

              return parts ? (
                <SortableCard
                  key={ id }
                  card={ parts.card }
                  movable={ Boolean( onMove ) }
                  picture={ inHand?.id === id ? face( inHand, {} ) : null }
                  menu={ parts.menu }
                >
                  { parts.live }
                </SortableCard>
              ) : null;
            } );

            // Moved out to another column, the card leaves its old place marked.
            if (
              inHand &&
              homeColumn === column &&
              ! ids.includes( inHand.id )
            ) {
              items.splice(
                column.cards.indexOf( inHand ),
                0,
                <li key="old-place">
                  <DashedPlace label="">{ face( inHand, {} ) }</DashedPlace>
                </li>
              );
            }

            return (
              <ColumnFrame
                key={ column.id }
                column={ column }
                empty={ ids.length === 0 }
                head={ frames.get( column.id )?.head }
              >
                <SortableContext
                  items={ [ ...ids ] }
                  strategy={ verticalListSortingStrategy }
                >
                  { items.length ? (
                    <ul className="flex flex-col gap-4">{ items }</ul>
                  ) : (
                    <DashedPlace label={ emptyLabel( column ) } quiet>
                      <div className="h-20" />
                    </DashedPlace>
                  ) }
                </SortableContext>
                { frames.get( column.id )?.foot }
              </ColumnFrame>
            );
          } ) }
        </div>
      </div>
      <DragOverlay dropAnimation={ dropAnimation() }>
        { inHand ? (
          <InHand>{ face( inHand, { lifted: true } ) }</InHand>
        ) : null }
      </DragOverlay>
    </DndContext>
  );
}
