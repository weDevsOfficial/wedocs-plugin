import { useEffect, useState } from 'react';
import type { KeyboardEvent } from 'react';

import { text } from '../config';
import { Dialog, Icon, Skeleton } from '../kit';
import { request } from '../request';

export interface SearchProps {
  /** Words to start with. */
  query?: string;
  /** Whether a result opens in a new tab. */
  newTab?: boolean;
}

interface Result {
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

// Let the arrow keys walk from the field through the results.
function onKeyDown( event: KeyboardEvent< HTMLElement > ) {
  const step = { ArrowDown: 1, ArrowUp: -1 }[ event.key ];

  if ( ! step ) {
    return;
  }

  const stops = [
    ...event.currentTarget.querySelectorAll< HTMLElement >(
      '.wedocs-fe-search__field, .wedocs-fe-result'
    ),
  ];

  event.preventDefault();
  stops[ stops.indexOf( event.target as HTMLElement ) + step ]?.focus();
}

// The search of the docs. Results come while the reader types.
export default function Search( {
  query: first = '',
  newTab = false,
  onClose,
}: SearchProps & { onClose: () => void } ) {
  const [ query, setQuery ] = useState( first );
  const [ results, setResults ] = useState< Result[] | null >( null );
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
      request< Result[] >(
        `/search/quick?path=1&per_page=${ LIMIT }&query=${ encodeURIComponent(
          words
        ) }`,
        { signal: stop.signal }
      )
        .then( setResults )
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

  return (
    <Dialog
      title={ text( 'searchTitle' ) }
      hideTitle
      className="wedocs-fe-dialog--search"
      onClose={ onClose }
    >
      { /* eslint-disable-next-line jsx-a11y/no-static-element-interactions -- the arrow keys of the field and the links inside. */ }
      <div className="wedocs-fe-finder" onKeyDown={ onKeyDown }>
        <div className="wedocs-fe-search wedocs-fe-search--flat">
          <Icon name="search" />
          { /* Not of the type search: there Escape empties the field and leaves the dialog open. */ }
          <input
            className="wedocs-fe-search__field"
            type="text"
            role="searchbox"
            autoComplete="off"
            enterKeyHint="search"
            value={ query }
            maxLength={ 200 }
            placeholder={ text( 'placeholder' ) }
            aria-label={ text( 'searchTitle' ) }
            data-autofocus
            onChange={ ( event ) => setQuery( event.target.value ) }
          />
        </div>
        <p className="wedocs-fe-finder__status" role="status">
          { status }
        </p>
        { ! status && <Skeleton lines={ 4 } /> }
        { results && results.length > 0 && (
          <ul className="wedocs-fe-finder__results">
            { results.map( ( { id, title, permalink, path } ) => (
              <li key={ id } className="wedocs-fe-finder__item">
                <a
                  className="wedocs-fe-result"
                  href={ permalink }
                  { ...( newTab && {
                    target: '_blank',
                    rel: 'noopener noreferrer',
                  } ) }
                >
                  <Icon name="doc" />
                  <span className="wedocs-fe-result__text">
                    <span className="wedocs-fe-result__title">
                      { plain( title.rendered ) }
                    </span>
                    { path.length > 0 && (
                      <span className="wedocs-fe-result__path">
                        { path.map( plain ).join( ' / ' ) }
                      </span>
                    ) }
                  </span>
                </a>
              </li>
            ) ) }
          </ul>
        ) }
      </div>
    </Dialog>
  );
}
