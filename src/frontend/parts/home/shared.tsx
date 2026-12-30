/**
 * What the templates of the docs home share: the data, the search field and
 * the pages of the list. Add-ons get it as `window.wedocs.frontend.home`.
 */
import { useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent, RefObject } from 'react';

import { openSearch } from '../../dialogs/open';
import { Button, Icon } from '../../kit';
import type { Shape } from '../../kit/Drawing';
import type { PaginationData } from '../../kit/Pagination';
import { usePartPages } from '../../pages';

export interface Entry {
  id: number;
  title: string;
  url: string;
  children: Entry[];
  icon?: Shape[];
  text?: string;
  count?: string;
}

/** What `Frontend\DocsHomePart::data()` answers, with what the template adds. */
export interface HomeData {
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
  heading?: string;
  popular?: {
    label: string;
    docs: Pick< Entry, 'id' | 'title' | 'url' >[];
  };
}

export const target = ( newTab: boolean ) =>
  newTab ? { target: '_blank', rel: 'noopener noreferrer' } : {};

export function SearchField( { data }: { data: HomeData } ) {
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

// The page of the list that is shown, and the way to another one. `list` goes
// on the element that gets the focus then.
export function useDocsHome< Data extends HomeData >(
  first: Data,
  root: HTMLElement
): {
  data: Data;
  list: RefObject< HTMLUListElement | null >;
  show: ( url: string ) => void;
  moved: boolean;
} {
  const [ data, setData ] = useState( first );
  const list = useRef< HTMLUListElement >( null );
  const { open } = usePartPages< Data >( root, list, ( page ) =>
    setData( page.data )
  );

  // Reading goes on at the start of the page that was opened.
  useEffect( () => {
    if ( data !== first ) {
      list.current?.focus( { preventScroll: true } );
      root.scrollIntoView( { block: 'start' } );
    }
  }, [ data, first, root ] );

  return {
    data,
    list,
    show: ( url ) => void open( url ),
    moved: data !== first,
  };
}
