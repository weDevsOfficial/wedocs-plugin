/** What every drag has in common, on a board and in a list: how it starts, and how it ends. */

import {
  KeyboardSensor,
  MouseSensor,
  TouchSensor,
  useSensor,
  useSensors,
} from '@dnd-kit/core';
import type {
  CollisionDetection,
  DndContextProps,
  KeyboardCoordinateGetter,
} from '@dnd-kit/core';
import { sortableKeyboardCoordinates } from '@dnd-kit/sortable';
import { __, isRTL, sprintf } from '@wordpress/i18n';
import { useCallback, useEffect, useRef } from 'react';
import type { RefObject } from 'react';

/**
 * Right to left, a box is scrolled from 0 down to a negative number. dnd-kit
 * takes 0 and all below it for the left end, and never scrolls to the left. So
 * the board is scrolled here when an arrow key goes to a column out of sight:
 * the column comes under the card, and the card moves by what is left of the way.
 * @param event
 * @param args
 */
const nextPlace: KeyboardCoordinateGetter = ( event, args ) => {
  const place = sortableKeyboardCoordinates( event, args );
  const { collisionRect, scrollableAncestors } = args.context;
  const board = scrollableAncestors[ 0 ];

  if (
    ! place ||
    ! collisionRect ||
    ! board ||
    ! isRTL() ||
    ! [ 'ArrowLeft', 'ArrowRight' ].includes( event.code )
  ) {
    return place;
  }

  const { left, right } = board.getBoundingClientRect();
  const before = board.scrollLeft;

  if ( place.x < left || place.x + collisionRect.width > right ) {
    board.scrollLeft += place.x - args.currentCoordinates.x;
  }

  return { ...place, x: place.x - ( board.scrollLeft - before ) };
};

/**
 * The same for the mouse and a finger: scrolls a board that is read from right
 * to left on to the left, while a card is held at that edge. Numbers as in
 * dnd-kit, which does it for the other edges.
 * @param board
 * @param isDragging
 * @param detect     The `collisionDetection` of the board, which is told where the pointer is.
 * @return What to give dnd-kit in place of it.
 */
export function useScrollLeft(
  board: RefObject< HTMLElement | null >,
  isDragging: boolean,
  detect: CollisionDetection
): CollisionDetection {
  const pointer = useRef< number | undefined >( undefined );

  useEffect( () => {
    if ( ! isDragging || ! isRTL() ) {
      return undefined;
    }

    pointer.current = undefined;
    let start: number | undefined;
    const timer = setInterval( () => {
      const box = board.current;
      const x = pointer.current;
      start ??= x;

      // Not before the card has moved that way: it can start at the edge.
      if ( ! box || x === undefined || x >= start! ) {
        return;
      }

      const { left, width } = box.getBoundingClientRect();
      const edge = width * 0.2;

      if ( x < left + edge ) {
        box.scrollLeft -= ( 10 * ( left + edge - x ) ) / edge;
      }
    }, 5 );

    return () => clearInterval( timer );
  }, [ board, isDragging ] );

  return useCallback(
    ( args ) => {
      pointer.current = args.pointerCoordinates?.x;

      return detect( args );
    },
    [ detect ]
  );
}

export function useDragSensors() {
  return useSensors(
    // A few pixels first, so a click still opens the card.
    useSensor( MouseSensor, { activationConstraint: { distance: 6 } } ),
    useSensor( TouchSensor, {
      activationConstraint: { delay: 250, tolerance: 8 },
    } ),
    useSensor( KeyboardSensor, {
      coordinateGetter: nextPlace,
    } )
  );
}

/**
 * For `dropAnimation`. The drop slides through the Web Animations API, which
 * the reduced-motion rule in app.css does not reach.
 */
export const dropAnimation = (): null | undefined =>
  window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
    ? null
    : undefined;

// How far beyond its list or board something can be held and still be dropped there.
const REACH = 40;

type Box = Pick< DOMRect, 'left' | 'top' | 'right' | 'bottom' >;

/**
 * Whether the pointer is too far away from all of these. The keyboard has no pointer, and never is.
 * @param pointer
 * @param boxes
 */
export function isOutOfReach(
  pointer: { readonly x: number; readonly y: number } | null,
  boxes: readonly Box[]
): boolean {
  return (
    pointer !== null &&
    boxes.length > 0 &&
    ( pointer.x < Math.min( ...boxes.map( ( { left } ) => left ) ) - REACH ||
      pointer.x > Math.max( ...boxes.map( ( { right } ) => right ) ) + REACH ||
      pointer.y < Math.min( ...boxes.map( ( { top } ) => top ) ) - REACH ||
      pointer.y > Math.max( ...boxes.map( ( { bottom } ) => bottom ) ) + REACH )
  );
}

/**
 * For `collisionDetection` of a list: nothing is hit out of its reach, and a drop there puts the row back.
 * @param detect
 */
export const withinReach =
  ( detect: CollisionDetection ): CollisionDetection =>
  ( args ) =>
    isOutOfReach(
      args.pointerCoordinates,
      args.droppableContainers.flatMap(
        ( { id } ) => args.droppableRects.get( id ) ?? []
      )
    )
      ? []
      : detect( args );

/**
 * For `collisionDetection` of a list: the furthest row whose middle the edge of
 * the dragged one has passed. A row can be much taller than its neighbour, and
 * then their centres never come near each other.
 * @param root0
 * @param root0.active
 * @param root0.collisionRect
 * @param root0.droppableContainers
 * @param root0.droppableRects
 */
export const passed = withinReach(
  ( { active, collisionRect, droppableContainers, droppableRects } ) => {
    const from = droppableRects.get( active.id )?.top ?? collisionRect.top;
    const over = droppableContainers.flatMap( ( { id } ) => {
      const { top = from, height = 0 } = droppableRects.get( id ) ?? {};
      const middle = top + height / 2;
      const isPassed =
        top > from ? collisionRect.bottom > middle : collisionRect.top < middle;

      return id !== active.id && isPassed
        ? [ { id, data: { value: Math.abs( top - from ) } } ]
        : [];
    } );

    return over.length
      ? over.sort( ( a, b ) => b.data.value - a.data.value )
      : [ { id: active.id } ];
  }
);

/**
 * For `accessibility` of a list: what a screen reader says while a row moves.
 * @param rows Every row, those on other pages too.
 */
export function spoken(
  rows: readonly { readonly id: number; readonly title: string }[]
): DndContextProps[ 'accessibility' ] {
  const at = ( id: unknown, over: unknown ) =>
    [
      rows.find( ( row ) => row.id === id )?.title ?? '',
      rows.findIndex( ( row ) => row.id === over ) + 1,
      rows.length,
    ] as const;
  const cancelled = __( 'Move cancelled.', 'wedocs' );

  return {
    announcements: {
      onDragStart: ( { active } ) =>
        sprintf(
          /* translators: 1: title of a row, 2: its place in the list, 3: number of rows. */
          __( 'Picked up %1$s. Position %2$d of %3$d.', 'wedocs' ),
          ...at( active.id, active.id )
        ),
      onDragOver: ( { active, over } ) =>
        over
          ? sprintf(
              /* translators: 1: title of a row, 2: its place in the list, 3: number of rows. */
              __( '%1$s is over position %2$d of %3$d.', 'wedocs' ),
              ...at( active.id, over.id )
            )
          : undefined,
      onDragEnd: ( { active, over } ) =>
        over
          ? sprintf(
              /* translators: 1: title of a row, 2: its place in the list, 3: number of rows. */
              __( '%1$s was moved to position %2$d of %3$d.', 'wedocs' ),
              ...at( active.id, over.id )
            )
          : cancelled,
      onDragCancel: () => cancelled,
    },
    screenReaderInstructions: {
      draggable: __(
        'Press Space to pick it up, the arrow keys to move it, Space again to drop it and Escape to put it back.',
        'wedocs'
      ),
    },
  };
}
