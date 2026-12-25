/**
 * Which menu is beside the app: weDocs' own, or the WordPress one. With weDocs'
 * own, <body> carries a class that hides the WordPress side menu
 * (`styles/fullscreen.css`). The browser remembers what was chosen last.
 */

import {
  useEffect,
  useLayoutEffect,
  useState,
  useSyncExternalStore,
} from 'react';

export type MenuMode = 'wedocs' | 'wordpress';

const FULL_SCREEN_CLASS = 'wedocs-fullscreen';
const KEY = 'wedocs-menu';
// There WordPress puts its menu over the page and has no room beside it.
const NARROW = '(max-width: 782px)';

function onNarrow( listener: () => void ): () => void {
  const query = window.matchMedia( NARROW );

  query.addEventListener( 'change', listener );

  return () => query.removeEventListener( 'change', listener );
}

function stored(): MenuMode {
  try {
    return window.localStorage.getItem( KEY ) === 'wordpress'
      ? 'wordpress'
      : 'wedocs';
  } catch {
    // A browser that stores nothing.
    return 'wedocs';
  }
}

export function useMenuMode(): {
  mode: MenuMode;
  onChange: ( mode: MenuMode ) => void;
  /** Width of the WordPress menu, which the app leaves free. */
  offset: number;
} {
  const [ chosen, setChosen ] = useState( stored );
  const [ offset, setOffset ] = useState( 0 );
  const isNarrow = useSyncExternalStore(
    onNarrow,
    () => window.matchMedia( NARROW ).matches
  );
  const mode = isNarrow ? 'wedocs' : chosen;

  useLayoutEffect( () => {
    document.body.classList.toggle( FULL_SCREEN_CLASS, mode === 'wedocs' );

    return () => document.body.classList.remove( FULL_SCREEN_CLASS );
  }, [ mode ] );

  // On a phone the WordPress menu lies over the app. WordPress counts on a new
  // page to close it, and a screen of the app is none.
  useEffect( () => {
    const close = () =>
      document
        .querySelector< HTMLElement >(
          '.wp-responsive-open #wp-admin-bar-menu-toggle a'
        )
        ?.click();

    window.addEventListener( 'hashchange', close );

    return () => window.removeEventListener( 'hashchange', close );
  }, [] );

  useLayoutEffect( () => {
    const menu = document.getElementById( 'adminmenuwrap' );

    if ( mode === 'wedocs' || ! menu ) {
      setOffset( 0 );
      return;
    }

    // It is folded and unfolded by hand and by the width of the window.
    const measure = () => setOffset( menu.offsetWidth );
    const observer = new ResizeObserver( measure );

    measure();
    observer.observe( menu );

    return () => observer.disconnect();
  }, [ mode ] );

  return {
    mode,
    offset,
    onChange: ( next ) => {
      setChosen( next );
      try {
        window.localStorage.setItem( KEY, next );
      } catch {}
    },
  };
}
