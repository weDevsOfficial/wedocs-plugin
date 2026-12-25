import { useEffect, useState } from 'react';

import { text } from './config';
import { request } from './request';

export interface SearchResult {
  id: number;
  title: string;
  link: string;
  /** Titles of the docs above it. */
  path: string;
}

interface Row {
  id: number;
  title: { rendered: string };
  permalink: string;
  path: string[];
}

// Most results shown.
const LIMIT = 20;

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

  useEffect( () => {
    setError( '' );

    if ( ! isLongEnough( words ) ) {
      setResults( null );
      return;
    }

    const stop = new AbortController();
    const timer = setTimeout( () => {
      request< Row[] >(
        `/search/quick?path=1&per_page=${ LIMIT }&query=${ encodeURIComponent(
          words
        ) }`,
        { signal: stop.signal }
      )
        .then( ( rows ) =>
          setResults(
            rows.map( ( { id, title, permalink, path } ) => ( {
              id,
              title: plain( title.rendered ),
              link: permalink,
              path: path.map( plain ).join( ' / ' ),
            } ) )
          )
        )
        .catch( ( reason: Error ) => {
          if ( ! stop.signal.aborted ) {
            setResults( null );
            setError( reason.message );
          }
        } );
    }, 250 );

    return () => {
      clearTimeout( timer );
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
