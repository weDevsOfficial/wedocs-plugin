/** What every drag has in common, on a board and in a list: how it starts, and how it ends. */

import {
  KeyboardSensor,
  MouseSensor,
  TouchSensor,
  useSensor,
  useSensors,
} from '@dnd-kit/core';
import type { CollisionDetection, DndContextProps } from '@dnd-kit/core';
import { sortableKeyboardCoordinates } from '@dnd-kit/sortable';
import { __, sprintf } from '@wordpress/i18n';

export function useDragSensors() {
  return useSensors(
    // A few pixels first, so a click still opens the card.
    useSensor( MouseSensor, { activationConstraint: { distance: 6 } } ),
    useSensor( TouchSensor, {
      activationConstraint: { delay: 250, tolerance: 8 },
    } ),
    useSensor( KeyboardSensor, {
      coordinateGetter: sortableKeyboardCoordinates,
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
export const passed: CollisionDetection = ( {
  active,
  collisionRect,
  droppableContainers,
  droppableRects,
} ) => {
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
};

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
