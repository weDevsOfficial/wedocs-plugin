/** The thin line along the top of the app that runs while a page loads, and not for what is done on it. */

import { useEffect, useRef, useState, useSyncExternalStore } from 'react';
import type { JSX } from 'react';
import { useLocation } from 'react-router-dom';

import { isWaiting, onWaiting } from '@/shared/utils/busy';

// What is there sooner needs no line, and one request after the other is one wait.
const PATIENCE = 120;
const FADE = 350;

export function TopLine(): JSX.Element {
  const isBusy = useSyncExternalStore( onWaiting, isWaiting );
  const { pathname } = useLocation();
  // From the change of the page until all it asked for is there.
  const isOpening = useRef( true );
  // The page had a line of its own until now (`fullscreen.css`), and this one goes on from it.
  const [ state, setState ] = useState< 'idle' | 'busy' | 'done' >( 'busy' );

  useEffect( () => {
    isOpening.current = true;
  }, [ pathname ] );

  useEffect( () => {
    const timer = setTimeout( () => {
      if ( ! isBusy ) {
        isOpening.current = false;
        setState( ( now ) => ( now === 'busy' ? 'done' : now ) );
      } else if ( isOpening.current ) {
        setState( 'busy' );
      }
    }, PATIENCE );

    return () => clearTimeout( timer );
  }, [ isBusy, pathname ] );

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
