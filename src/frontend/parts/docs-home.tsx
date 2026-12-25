import { useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';

import { openSearch } from '../dialogs/open';
import { Button, Card, Icon, Pagination, cx } from '../kit';
import type { PaginationData } from '../kit/Pagination';
import type { PartProps } from '../mount';

interface Entry {
  id: number;
  title: string;
  url: string;
  children: Entry[];
}

/** What `Frontend\DocsHomePart::data()` answers. */
interface Data {
  docs: Entry[];
  columns: number;
  col: number;
  newTab: boolean;
  open: boolean;
  search: { action: string; value: string } | null;
  pagination: PaginationData | null;
  text: Record<
    'more' | 'empty' | 'toggle' | 'search' | 'searchLabel' | 'placeholder',
    string
  >;
}

const target = ( newTab: boolean ) =>
  newTab ? { target: '_blank', rel: 'noopener noreferrer' } : {};

function Articles( {
  entries,
  newTab,
}: {
  entries: Entry[];
  newTab: boolean;
} ) {
  return (
    <ul className="wedocs-fe-articles children">
      { entries.map( ( { id, title, url, children }, index ) => (
        <li key={ index } className="wedocs-fe-articles__item">
          <a
            className="wedocs-fe-articles__link"
            href={ url }
            data-testid={ `wedocs-home-article-${ id }` }
            { ...target( newTab ) }
          >
            { title }
          </a>
          { children.length > 0 && (
            <Articles entries={ children } newTab={ newTab } />
          ) }
        </li>
      ) ) }
    </ul>
  );
}

function Section( { entry, data }: { entry: Entry; data: Data } ) {
  return (
    <li
      className="wedocs-fe-section"
      data-testid={ `wedocs-home-section-${ entry.id }` }
    >
      <a
        className="wedocs-fe-section__link"
        href={ entry.url }
        data-testid={ `wedocs-home-section-link-${ entry.id }` }
        { ...target( data.newTab ) }
      >
        { entry.title }
      </a>
      { entry.children.length > 0 && (
        <details
          className="wedocs-fe-section__fold"
          open={ data.open }
          data-testid={ `wedocs-home-articles-${ entry.id }` }
        >
          <summary
            className="wedocs-fe-section__toggle"
            aria-label={ data.text.toggle.replace( '%s', () => entry.title ) }
            data-testid={ `wedocs-home-section-toggle-${ entry.id }` }
          >
            <Icon name="chevron" />
          </summary>
          <Articles entries={ entry.children } newTab={ data.newTab } />
        </details>
      ) }
    </li>
  );
}

function Doc( { entry, data }: { entry: Entry; data: Data } ) {
  return (
    <Card
      as="li"
      className="wedocs-docs-single"
      data-testid={ `wedocs-home-doc-${ entry.id }` }
    >
      <h3 className="wedocs-fe-card__title">
        <span className="wedocs-fe-card__icon">
          <Icon name="doc" />
        </span>
        <a
          className="wedocs-fe-card__link"
          href={ entry.url }
          data-testid={ `wedocs-home-doc-link-${ entry.id }` }
          { ...target( data.newTab ) }
        >
          { entry.title }
        </a>
      </h3>
      { entry.children.length > 0 ? (
        <ul className="wedocs-fe-sections wedocs-doc-sections">
          { entry.children.map( ( section, index ) => (
            <Section key={ index } entry={ section } data={ data } />
          ) ) }
        </ul>
      ) : (
        <p
          className="wedocs-fe-empty"
          data-testid={ `wedocs-home-empty-${ entry.id }` }
        >
          <Icon name="info" />
          <span className="wedocs-fe-empty__text">{ data.text.empty }</span>
        </p>
      ) }
      { data.text.more && (
        <div className="wedocs-fe-card__foot wedocs-doc-link">
          <Button
            variant="secondary"
            className="wedocs-view-details-btn"
            href={ entry.url }
            aria-label={ `${ data.text.more }: ${ entry.title }` }
            data-testid={ `wedocs-home-more-${ entry.id }` }
            { ...target( data.newTab ) }
          >
            { data.text.more }
          </Button>
        </div>
      ) }
    </Card>
  );
}

function SearchField( { data }: { data: Data } ) {
  const field = useRef< HTMLInputElement >( null );
  const { newTab } = data;

  const open = useCallback( () => {
    const query = field.current?.value ?? '';

    // The form still searches the site when the dialog does not load.
    openSearch( { query, newTab } ).catch(
      () => field.current?.form?.submit()
    );
  }, [ newTab ] );

  useEffect( () => {
    const onKeyDown = ( event: KeyboardEvent ) => {
      // The script of the blocks and of the single doc page has the shortcut on their pages.
      if (
        ( event.metaKey || event.ctrlKey ) &&
        event.key === 'k' &&
        ! ( 'weDocs_Vars' in window ) &&
        ! event.defaultPrevented
      ) {
        event.preventDefault();
        open();
      }
    };

    document.addEventListener( 'keydown', onKeyDown );

    return () => document.removeEventListener( 'keydown', onKeyDown );
  }, [ open ] );

  return (
    <form
      className="wedocs-fe-search"
      role="search"
      method="get"
      action={ data.search?.action }
      data-testid="wedocs-home-search"
      onSubmit={ ( event: FormEvent ) => {
        event.preventDefault();
        open();
      } }
    >
      <Icon name="search" />
      <input
        ref={ field }
        className="wedocs-fe-search__field"
        type="search"
        name="s"
        defaultValue={ data.search?.value }
        placeholder={ data.text.placeholder }
        aria-label={ data.text.searchLabel }
        data-testid="wedocs-home-search-field"
        onClick={ open }
      />
      <input type="hidden" name="post_type" value="docs" />
      <Button type="submit" data-testid="wedocs-home-search-submit">
        { data.text.search }
      </Button>
    </form>
  );
}

// Address of the page without the place on it.
const address = () => window.location.pathname + window.location.search;

// The docs home, `[wedocs]`. The PHP drawing is `Frontend\DocsHomePart`.
export default function DocsHome( { data: first, root }: PartProps< Data > ) {
  const [ data, setData ] = useState( first );
  const list = useRef< HTMLUListElement >( null );
  // The address of the page shown, and the last one asked for.
  const shown = useRef( address() );
  const asked = useRef( '' );

  // Show another page of the list. The page of the site is loaded and the data
  // read from it, so filters, rights and attributes are the server's, as for a
  // reader who follows the link.
  const show = useCallback(
    async ( url: string, isNew = false ) => {
      list.current?.setAttribute( 'aria-busy', 'true' );
      asked.current = url;

      let next: Data;

      try {
        const response = await fetch( url, { credentials: 'same-origin' } );
        const page = new DOMParser().parseFromString(
          await response.text(),
          'text/html'
        );
        const json = page.querySelector(
          `[id="${ root.id }"] > script[type="application/json"]`
        );

        next = JSON.parse( json?.textContent ?? '' );
      } catch {
        window.location.assign( url );
        return;
      }

      // Another page was asked for in the meantime.
      if ( asked.current !== url ) {
        return;
      }

      if ( isNew ) {
        window.history.pushState( null, '', url );
      }

      shown.current = address();
      list.current?.removeAttribute( 'aria-busy' );
      setData( next );
    },
    [ root ]
  );

  // Reading goes on at the start of the page that was opened.
  useEffect( () => {
    if ( data !== first ) {
      list.current?.focus( { preventScroll: true } );
      root.scrollIntoView( { block: 'start' } );
    }
  }, [ data, first, root ] );

  useEffect( () => {
    // Also fires for a link to a place on this page.
    const onPopState = () =>
      shown.current !== address() && show( window.location.href );

    window.addEventListener( 'popstate', onPopState );

    return () => window.removeEventListener( 'popstate', onPopState );
  }, [ show ] );

  return (
    <>
      { data.search && <SearchField data={ data } /> }
      <ul
        ref={ list }
        className={ cx(
          'wedocs-fe-grid',
          `wedocs-fe-grid--${ data.columns }`,
          'wedocs-docs-list',
          `col-${ data.col }`
        ) }
        tabIndex={ data === first ? undefined : -1 }
        data-testid="wedocs-home-list"
      >
        { data.docs.map( ( entry ) => (
          <Doc key={ entry.url } entry={ entry } data={ data } />
        ) ) }
      </ul>
      { data.pagination && (
        <Pagination
          data={ data.pagination }
          testId="wedocs-home-pagination"
          onOpen={ ( url ) => show( url, true ) }
        />
      ) }
    </>
  );
}
