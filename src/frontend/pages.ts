import { useCallback, useEffect, useRef } from 'react';
import type { RefObject } from 'react';

/** A part as another page of the site has it. */
export interface PartPage< Data > {
  data: Data;
  /** The element of the part there. */
  part: Element;
  /** Title of that page. */
  title: string;
}

// Address of the page without the place on it.
const address = () => window.location.pathname + window.location.search;

// Other pages of a part: the next ones of a list, or a filter. The page of the
// site is loaded and the part read from it, so filters, rights and attributes
// are the server's, as for a reader who follows the link. That is also what
// happens when it does not load.
//
// `list` is busy meanwhile. `show` gets the page that was opened, also with the
// Back button of the browser. `load` gets one without opening it: null when
// another was asked for since.
export function usePartPages< Data >(
  root: HTMLElement,
  list: RefObject< HTMLElement | null >,
  show: ( page: PartPage< Data > ) => void
): {
  load: ( url: string ) => Promise< PartPage< Data > | null >;
  open: ( url: string ) => Promise< void >;
} {
  // The address of the page shown, and the last one asked for.
  const shown = useRef( address() );
  const asked = useRef( '' );
  const latestShow = useRef( show );

  useEffect( () => {
    latestShow.current = show;
  } );

  const load = useCallback(
    async ( url: string ) => {
      asked.current = url;
      list.current?.setAttribute( 'aria-busy', 'true' );

      try {
        const response = await fetch( url, { credentials: 'same-origin' } );
        const page = new DOMParser().parseFromString(
          await response.text(),
          'text/html'
        );
        const part = page.querySelector( `[id="${ root.id }"]` );
        const json = part?.querySelector(
          ':scope > script[type="application/json"]'
        );
        const data: Data = JSON.parse( json?.textContent ?? '' );

        if ( asked.current !== url ) {
          return null;
        }

        list.current?.removeAttribute( 'aria-busy' );

        return { data, part: part!, title: page.title };
      } catch {
        if ( asked.current === url ) {
          window.location.assign( url );
        }

        return null;
      }
    },
    [ root, list ]
  );

  const go = useCallback(
    async ( url: string, isNew: boolean ) => {
      const page = await load( url );

      if ( ! page ) {
        return;
      }

      if ( isNew ) {
        window.history.pushState( null, '', url );
      }

      shown.current = address();
      latestShow.current( page );
    },
    [ load ]
  );

  useEffect( () => {
    // Also fires for a link to a place on this page.
    const onPopState = () =>
      shown.current !== address() && go( window.location.href, false );

    window.addEventListener( 'popstate', onPopState );

    return () => window.removeEventListener( 'popstate', onPopState );
  }, [ go ] );

  return { load, open: ( url ) => go( url, true ) };
}
