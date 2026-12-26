/** The menu of WordPress beside the app: the room it takes, and which entry is lit. */

import {
  useEffect,
  useLayoutEffect,
  useState,
  useSyncExternalStore,
} from 'react';

// There WordPress puts its menu over the page and has no room beside it.
const NARROW = '(max-width: 782px)';

function onNarrow( listener: () => void ): () => void {
  const query = window.matchMedia( NARROW );

  query.addEventListener( 'change', listener );

  return () => query.removeEventListener( 'change', listener );
}

export function useMenuWidth(): number {
  const [ width, setWidth ] = useState( 0 );
  const isNarrow = useSyncExternalStore(
    onNarrow,
    () => window.matchMedia( NARROW ).matches
  );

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

    if ( isNarrow || ! menu ) {
      setWidth( 0 );
      return;
    }

    // It is folded and unfolded by hand and by the width of the window.
    const measure = () => setWidth( menu.offsetWidth );
    const observer = new ResizeObserver( measure );

    measure();
    observer.observe( menu );

    return () => observer.disconnect();
  }, [ isNarrow ] );

  return width;
}
