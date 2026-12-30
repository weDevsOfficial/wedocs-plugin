import { useState } from 'react';
import type { KeyboardEvent } from 'react';

import { text } from '../config';
import { Dialog, Icon, Marked, Skeleton } from '../kit';
import { useSearch } from '../search';

export interface SearchProps {
  /** Words to start with. */
  query?: string;
  /** Whether a result opens in a new tab. */
  newTab?: boolean;
}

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
  const { results, status } = useSearch( query );

  return (
    <Dialog
      title={ text( 'searchTitle' ) }
      hideTitle
      className="wedocs-fe-dialog--search"
      testId="wedocs-search"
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
            data-testid="wedocs-search-field"
            onChange={ ( event ) => setQuery( event.target.value ) }
          />
        </div>
        <p
          className="wedocs-fe-finder__status"
          role="status"
          data-testid="wedocs-search-status"
        >
          { status }
        </p>
        { ! status && (
          <Skeleton lines={ 4 } data-testid="wedocs-search-loading" />
        ) }
        { results && results.length > 0 && (
          <ul
            className="wedocs-fe-finder__results"
            data-testid="wedocs-search-results"
          >
            { results.map( ( { id, title, link, path, excerpt } ) => (
              <li key={ id } className="wedocs-fe-finder__item">
                <a
                  className="wedocs-fe-result"
                  href={ link }
                  data-testid={ `wedocs-search-result-${ id }` }
                  { ...( newTab && {
                    target: '_blank',
                    rel: 'noopener noreferrer',
                  } ) }
                >
                  <Icon name="doc" />
                  <span className="wedocs-fe-result__text">
                    <span className="wedocs-fe-result__title">
                      <Marked text={ title } words={ query } />
                    </span>
                    { path && (
                      <span className="wedocs-fe-result__path">{ path }</span>
                    ) }
                    { excerpt && (
                      <span
                        className="wedocs-fe-result__excerpt"
                        data-testid={ `wedocs-search-excerpt-${ id }` }
                      >
                        <Marked text={ excerpt } words={ query } />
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
