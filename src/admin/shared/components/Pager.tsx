/**
 * Pages of a long list: which rows, and the buttons under them.
 *
 * The list itself is whole, so a search or a filter looks through every page,
 * and an order can be saved for all of it.
 */

import { Button } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import type { JSX } from 'react';

import { count } from '@/shared/utils/numbers';

const PER_PAGE = 20;

export interface Pages< Row > {
  /** The rows of the current page. */
  readonly rows: readonly Row[];
  /** Place of the first of them in the whole list. */
  readonly start: number;
  readonly page: number;
  readonly pages: number;
  readonly total: number;
  readonly setPage: ( page: number ) => void;
}

const pageOf = ( index: number ) => Math.floor( index / PER_PAGE ) + 1;

/**
 * @param list The whole list.
 * @param key  What it is filtered and sorted by: another one starts at page 1.
 */
export function usePages< Row extends { readonly id: number | string } >(
  list: readonly Row[],
  key = ''
): Pages< Row > {
  const [ at, setAt ] = useState( { key, page: 1 } );
  const ids = list.map( ( { id } ) => id ).join();
  const [ seen, setSeen ] = useState( { key, ids } );

  // One more than before was just created: open the page it is on.
  if ( seen.key !== key || seen.ids !== ids ) {
    const before = new Set( seen.ids ? seen.ids.split( ',' ) : [] );
    const index = list.findIndex( ( { id } ) => ! before.has( String( id ) ) );

    setSeen( { key, ids } );

    if ( seen.key === key && index >= 0 && list.length === before.size + 1 ) {
      setAt( { key, page: pageOf( index ) } );
    }
  }

  const pages = Math.max( 1, Math.ceil( list.length / PER_PAGE ) );
  // The last page can go away with its only row.
  const page = Math.min( at.key === key ? at.page : 1, pages );
  const start = ( page - 1 ) * PER_PAGE;

  return {
    rows: useMemo(
      () => list.slice( start, start + PER_PAGE ),
      [ list, start ]
    ),
    start,
    page,
    pages,
    total: list.length,
    setPage: ( next ) => setAt( { key, page: next } ),
  };
}

/**
 * The first and the last page, and the ones around the current. 0 is a gap.
 * @param page
 * @param pages
 */
export function pageNumbers( page: number, pages: number ): number[] {
  const near = [ 1, page - 1, page, page + 1, pages ].filter(
    ( number ) => number >= 1 && number <= pages
  );

  return [ ...new Set( near ) ].flatMap( ( number, index, all ) =>
    number > ( all[ index - 1 ] ?? number ) + 1 ? [ 0, number ] : [ number ]
  );
}

interface PagerProps
  extends Pick<
    Pages< unknown >,
    'start' | 'page' | 'pages' | 'total' | 'setPage'
  > {
  /** What the pages are of, for a screen reader: "Pages of docs". */
  readonly label: string;
  readonly className?: string;
}

/**
 * Nothing for a list that fits on one page.
 * @param root0
 * @param root0.start
 * @param root0.page
 * @param root0.pages
 * @param root0.total
 * @param root0.setPage
 * @param root0.label
 * @param root0.className
 */
export function Pager( {
  start,
  page,
  pages,
  total,
  setPage,
  label,
  className = '',
}: PagerProps ): JSX.Element | null {
  const nav = useRef< HTMLElement >( null );

  if ( pages < 2 ) {
    return null;
  }

  const open = ( next: number ) => {
    setPage( next );
    // The new page starts at its first row, not where the old one ended.
    nav.current?.closest( '[data-scroll-area]' )?.scrollTo( { top: 0 } );
  };

  return (
    <nav
      ref={ nav }
      aria-label={ label }
      data-testid="wedocs-pager"
      className={ `flex flex-wrap items-center justify-between gap-3 ${ className }` }
    >
      <p aria-live="polite" className="text-sm text-muted-foreground">
        { sprintf(
          /* translators: 1: number of the first row shown, 2: of the last one, 3: number of rows. */
          __( '%1$s to %2$s of %3$s', 'wedocs' ),
          count( start + 1 ),
          count( Math.min( start + PER_PAGE, total ) ),
          count( total )
        ) }
      </p>
      <div className="flex items-center gap-1">
        <Button
          data-testid="wedocs-pager-prev"
          variant="ghost"
          size="icon"
          aria-label={ __( 'Previous page', 'wedocs' ) }
          disabled={ page === 1 }
          onClick={ () => open( page - 1 ) }
        >
          <ChevronLeft aria-hidden="true" className="rtl:rotate-180" />
        </Button>
        { pageNumbers( page, pages ).map( ( number, index ) =>
          number ? (
            <Button
              key={ number }
              data-testid={ `wedocs-pager-${ number }` }
              variant={ number === page ? 'secondary' : 'ghost' }
              size="icon"
              aria-label={ sprintf(
                /* translators: %s: number of a page. */
                __( 'Page %s', 'wedocs' ),
                count( number )
              ) }
              aria-current={ number === page ? 'page' : undefined }
              onClick={ () => open( number ) }
            >
              { count( number ) }
            </Button>
          ) : (
            <span
              key={ `gap-${ index }` }
              aria-hidden="true"
              className="px-1 text-muted-foreground"
            >
              …
            </span>
          )
        ) }
        <Button
          data-testid="wedocs-pager-next"
          variant="ghost"
          size="icon"
          aria-label={ __( 'Next page', 'wedocs' ) }
          disabled={ page === pages }
          onClick={ () => open( page + 1 ) }
        >
          <ChevronRight aria-hidden="true" className="rtl:rotate-180" />
        </Button>
      </div>
    </nav>
  );
}
