/** Pages of a list that is loaded whole: which rows show, and which page opens by itself. */

import { act, useState } from 'react';

import { pageNumbers, usePages } from '@/shared/components/Pager';
import type { Pages } from '@/shared/components/Pager';

import { render } from './render';

interface Row {
  readonly id: number;
}

const rows = ( from: number, to: number ): Row[] =>
  Array.from( { length: to - from + 1 }, ( _, index ) => ( {
    id: from + index,
  } ) );

/**
 * A list on screen: `now()` is what it shows, `show()` gives it other rows.
 * @param first The rows it starts with.
 */
async function open( first: readonly Row[] ) {
  let pages: Pages< Row >;
  let update: ( next: { list: readonly Row[]; filter: string } ) => void;

  const List = () => {
    const [ { list, filter }, set ] = useState( { list: first, filter: '' } );
    pages = usePages( list, filter );
    update = set;
    return null;
  };

  await render( <List /> );

  return {
    now: () => ( {
      page: pages.page,
      pages: pages.pages,
      ids: pages.rows.map( ( { id } ) => id ),
    } ),
    go: ( page: number ) => act( async () => pages.setPage( page ) ),
    show: ( list: readonly Row[], filter = '' ) =>
      act( async () => update( { list, filter } ) ),
  };
}

const ids = ( from: number, to: number ) =>
  rows( from, to ).map( ( { id } ) => id );

test( 'a page holds 20 rows, and the last one what is left', async () => {
  const list = await open( rows( 1, 45 ) );
  expect( list.now() ).toEqual( { page: 1, pages: 3, ids: ids( 1, 20 ) } );

  await list.go( 3 );
  expect( list.now() ).toEqual( { page: 3, pages: 3, ids: ids( 41, 45 ) } );
} );

test( 'another filter starts at the first page', async () => {
  const list = await open( rows( 1, 60 ) );
  await list.go( 3 );

  await list.show( rows( 1, 50 ), 'draft' );
  expect( list.now().page ).toBe( 1 );
} );

test( 'the last page goes away with its only row', async () => {
  const list = await open( rows( 1, 41 ) );
  await list.go( 3 );

  await list.show( rows( 1, 40 ) );
  expect( list.now() ).toEqual( { page: 2, pages: 2, ids: ids( 21, 40 ) } );
} );

test( 'one new row opens the page it is on, wherever it was put', async () => {
  const list = await open( rows( 1, 40 ) );

  await list.show( rows( 1, 41 ) );
  expect( list.now() ).toMatchObject( { page: 3, ids: [ 41 ] } );

  await list.show( [ { id: 99 }, ...rows( 1, 41 ) ] );
  expect( list.now().page ).toBe( 1 );
} );

test( 'rows that came from elsewhere do not turn the page', async () => {
  const list = await open( rows( 1, 40 ) );
  await list.go( 2 );

  // Several at once: another window, or the first load.
  await list.show( rows( 1, 42 ) );
  expect( list.now().page ).toBe( 2 );

  // One went and another came.
  await list.show( [ { id: 99 }, ...rows( 2, 42 ) ] );
  expect( list.now().page ).toBe( 2 );
} );

test.each( [
  [ 1, 1, [ 1 ] ],
  [ 2, 3, [ 1, 2, 3 ] ],
  [ 1, 9, [ 1, 2, 0, 9 ] ],
  [ 3, 9, [ 1, 2, 3, 4, 0, 9 ] ],
  [ 5, 9, [ 1, 0, 4, 5, 6, 0, 9 ] ],
  [ 9, 9, [ 1, 0, 8, 9 ] ],
] )( 'on page %i of %i the buttons are %j', ( page, pages, buttons ) => {
  expect( pageNumbers( page, pages ) ).toEqual( buttons );
} );
