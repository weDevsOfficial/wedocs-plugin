/** What every drag has in common, on a board and in a list: how it starts, and how it ends. */

import {
  KeyboardSensor,
  MouseSensor,
  TouchSensor,
  useSensor,
  useSensors,
} from '@dnd-kit/core';
import { sortableKeyboardCoordinates } from '@dnd-kit/sortable';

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
