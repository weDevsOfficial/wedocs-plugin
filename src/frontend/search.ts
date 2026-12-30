import { useEffect, useRef, useState } from 'react';

import { text } from './config';
import { request } from './request';

export interface SearchResult {
  id: number;
  title: string;
  link: string;
  /** Titles of the docs above it. */
  path: string;
  /** The text around the words. '' when it may not be shown. */
  excerpt: string;
}

interface Row {
  id: number;
  title: { rendered: string };
  permalink: string;
  path: string[];
  excerpt: string;
}

// Most results shown.
const LIMIT = 20;

// Milliseconds without a key after which the reader has finished typing.
const FINISHED = 1500;

// WordPress sends titles as markup. This gives the text and runs nothing.
const plain = ( html: string ) =>
  new DOMParser().parseFromString( html, 'text/html' ).body.textContent ?? '';

// Bytes, as the server counts: one Chinese letter can be a word.
const isLongEnough = ( query: string ) =>
  new TextEncoder().encode( query ).length > 1;

// Search the docs while the reader types. `results` is null until there are
// some to show, and `status` the line that says how it goes: '' while waiting.
export function useSearch( query: string ): {
  results: SearchResult[] | null;
  status: string;
} {
  const [ results, setResults ] = useState< SearchResult[] | null >( null );
  const [ error, setError ] = useState( '' );
  const words = query.trim();
  // Counts the search whose results are on screen. Null when that is done, or while there are none.
  const count = useRef< ( () => void ) | null >( null );

  // A reader who closes the search or opens a result has finished typing too.
  useEffect( () => {
    const leave = () => count.current?.();

    window.addEventListener( 'pagehide', leave );

    return () => {
      window.removeEventListener( 'pagehide', leave );
      leave();
    };
  }, [] );

  useEffect( () => {
    count.current = null;
    setError( '' );

    if ( ! isLongEnough( words ) ) {
      setResults( null );
      return;
    }

    const stop = new AbortController();
    let finished: ReturnType< typeof setTimeout >;
    const timer = setTimeout( () => {
      request< Row[] >(
        `/search/quick?path=1&excerpt=1&per_page=${ LIMIT }&query=${ encodeURIComponent(
          words
        ) }`,
        { signal: stop.signal }
      )
        .then( ( rows ) => {
          setResults(
            rows.map( ( { id, title, permalink, path, excerpt } ) => ( {
              id,
              title: plain( title.rendered ),
              link: permalink,
              path: path.map( plain ).join( ' / ' ),
              // Text already.
              excerpt: excerpt ?? '',
            } ) )
          );

          count.current = () => {
            count.current = null;
            request( '/search/count', {
              data: { query: words, results: rows.length },
              keepalive: true,
            } ).catch( () => {} );
          };
          finished = setTimeout( () => count.current?.(), FINISHED );
        } )
        .catch( ( reason: Error ) => {
          if ( ! stop.signal.aborted ) {
            setResults( null );
            setError( reason.message );
          }
        } );
    }, 250 );

    return () => {
      clearTimeout( timer );
      clearTimeout( finished );
      stop.abort();
    };
  }, [ words ] );

  let status = text( 'searchHint' );

  if ( error ) {
    status = error;
  } else if ( results ) {
    status = results.length
      ? text( 'searchResults' ).replace(
          '%d',
          results.length + ( results.length < LIMIT ? '' : '+' )
        )
      : text( 'searchEmpty' );
  } else if ( isLongEnough( words ) ) {
    status = '';
  }

  return { results, status };
}
