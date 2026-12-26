/** The thin line along the top of the app that runs while something loads. */

import { useEffect, useState, useSyncExternalStore } from 'react';
import type { JSX } from 'react';

import { isWaiting, onWaiting } from '@/shared/utils/busy';

// What is there sooner needs no line, and one request after the other is one wait.
const PATIENCE = 120;
const FADE = 350;

export function TopLine(): JSX.Element {
  const isBusy = useSyncExternalStore( onWaiting, isWaiting );
  // The page had a line of its own until now (`fullscreen.css`), and this one goes on from it.
  const [ state, setState ] = useState< 'idle' | 'busy' | 'done' >( 'busy' );

  useEffect( () => {
    const timer = setTimeout(
      () =>
        setState( ( now ) => {
          if ( isBusy ) {
            return 'busy';
          }

          return now === 'busy' ? 'done' : now;
        } ),
      PATIENCE
    );

    return () => clearTimeout( timer );
  }, [ isBusy ] );

  useEffect( () => {
    if ( state !== 'done' ) {
      return undefined;
    }

    const timer = setTimeout( () => setState( 'idle' ), FADE );

    return () => clearTimeout( timer );
  }, [ state ] );

  // A screen reader has the words of the screen that loads.
  return (
    <div
      aria-hidden="true"
      data-testid="wedocs-admin-line"
      data-state={ state }
      className="wedocs-line"
    />
  );
}
