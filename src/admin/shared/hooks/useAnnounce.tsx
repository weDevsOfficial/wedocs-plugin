/** What a screen says to a screen reader. */

import { useCallback, useRef } from 'react';
import type { JSX } from 'react';

/**
 * The region to render, and the function that says something in it. The text is
 * no state: a dragged card speaks at every place, and the screen with its many
 * cards would draw itself again each time.
 */
export function useAnnounce(): [ JSX.Element, ( message: string ) => void ] {
  const region = useRef< HTMLDivElement >( null );

  return [
    <div
      key="announce"
      ref={ region }
      aria-live="assertive"
      className="sr-only"
    />,
    useCallback( ( message ) => {
      if ( region.current ) {
        region.current.textContent = message;
      }
    }, [] ),
  ];
}
