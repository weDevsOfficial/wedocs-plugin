/** The Trash screen with its store: what a row says, and what each button asks, sends and shows after it. */

import { act } from 'react';
import { createMemoryRouter, RouterProvider } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import TrashPage from '@/features/trash';
import { request } from '@/shared/utils/request';

import { render } from './render';

jest.mock( '@/shared/utils/request', () => ( {
  ...jest.requireActual( '@/shared/utils/request' ),
  request: jest.fn(),
} ) );

const send = request as jest.Mock;

const row = ( id: number, more = {} ) => ( {
  id,
  title: `Doc ${ id }`,
  type: 'doc',
  parent: null,
  trashed_at: '2026-12-01T10:00:00Z',
  deleted_at: '2026-12-31T10:00:00Z',
  entries: 0,
  ...more,
} );

const find = ( id: string ) =>
  document.querySelector< HTMLElement >( `[data-testid="${ id }"]` );
const text = ( id: string ) => find( id )?.textContent ?? '';

const settle = () =>
  act( async () => {
    await new Promise( ( resolve ) => setTimeout( resolve, 20 ) );
  } );

async function click( id: string ): Promise< void > {
  expect( find( id ) ).not.toBeNull();
  await act( async () => find( id )!.click() );
  await settle();
}

/** The writes that were sent: method and path. */
const writes = () =>
  send.mock.calls.flatMap( ( [ path, options ] ) =>
    options?.method ? [ `${ options.method } ${ path }` ] : []
  );

async function open( rows: object[] ): Promise< void > {
  send.mockReset().mockResolvedValue( rows );
  const router = createMemoryRouter( [
    { path: '/', element: <TrashPage /> },
  ] );
  await render(
    <Providers>
      <RouterProvider router={ router } />
    </Providers>
  );
  await settle();
}

test( 'a row says what it is, where it was and what went along, and a title is text', async () => {
  await open( [
    row( 1, { title: '<b>Pay</b>', entries: 5 } ),
    row( 2, {
      type: 'section',
      parent: { id: 9, title: 'Payments', trashed: false },
      entries: 1,
    } ),
    row( 3, {
      type: 'article',
      parent: { id: 8, title: null, trashed: true },
    } ),
    row( 4, { title: '', trashed_at: null, deleted_at: null } ),
  ] );

  expect( text( 'wedocs-trash-row-1' ) ).toContain(
    '<b>Pay</b> and 5 entries'
  );
  expect( text( 'wedocs-trash-row-1' ) ).toContain( 'after Dec 31, 2026' );
  expect( text( 'wedocs-trash-row-2' ) ).toContain(
    'and 1 entrySection in Payments'
  );
  expect( text( 'wedocs-trash-row-3' ) ).toContain( 'Doc 3 ArticleMoved' );
  expect( text( 'wedocs-trash-row-4' ) ).toBe(
    '(no title) DocRestoreDelete permanently'
  );
} );

test( 'a doc is restored with one click and leaves the list', async () => {
  await open( [ row( 1 ), row( 2 ) ] );
  send.mockResolvedValue( [ row( 2 ) ] );
  await click( 'wedocs-trash-restore-1' );

  expect( writes() ).toEqual( [ 'POST /wedocs/v1/docs/1/restore' ] );
  expect( find( 'wedocs-trash-row-1' ) ).toBeNull();
  expect( find( 'wedocs-trash-row-2' ) ).not.toBeNull();
  // The button is gone: the keyboard goes on from the list.
  expect(
    document.querySelector( ':focus' )?.contains( find( 'wedocs-trash-list' ) )
  ).toBe( true );
} );

test( 'a refusal shows what the server said, and the button works again', async () => {
  await open( [ row( 1 ) ] );
  send
    .mockRejectedValueOnce( { message: 'Restore “Pay” first.' } )
    .mockResolvedValue( [ row( 1 ) ] );
  await click( 'wedocs-trash-restore-1' );

  expect( document.body.textContent ).toContain( 'Restore “Pay” first.' );
  expect( find( 'wedocs-trash-restore-1' ) ).toHaveProperty(
    'disabled',
    false
  );
} );

test( 'a doc is deleted only after the question, which says what goes with it', async () => {
  await open( [ row( 1, { entries: 5 } ) ] );
  await click( 'wedocs-trash-delete-1' );
  expect( text( 'wedocs-confirm' ) ).toContain( 'The 5 entries that' );

  await click( 'wedocs-confirm-no' );
  expect( writes() ).toEqual( [] );

  await click( 'wedocs-trash-delete-1' );
  send.mockResolvedValue( [] );
  await click( 'wedocs-confirm-yes' );

  expect( writes() ).toEqual( [ 'DELETE /wedocs/v1/docs/trash/1' ] );
  expect( text( 'wedocs-empty' ) ).toContain( 'Trash is empty' );
  expect( find( 'wedocs-trash-empty' ) ).toBeNull();
} );

test( 'the question goes away when somebody else restored the doc', async () => {
  await open( [ row( 1 ), row( 2 ) ] );
  await click( 'wedocs-trash-delete-1' );
  send
    .mockRejectedValueOnce( { message: 'Not in Trash any more.' } )
    .mockResolvedValue( [ row( 2 ) ] );
  await click( 'wedocs-confirm-yes' );

  expect( document.body.textContent ).toContain( 'Not in Trash any more.' );
  expect( find( 'wedocs-confirm' ) ).toBeNull();
} );

test( 'Empty Trash counts everything and goes on until nothing is left', async () => {
  await open( [ row( 1, { entries: 5 } ), row( 2 ) ] );
  await click( 'wedocs-trash-empty' );
  expect( text( 'wedocs-confirm' ) ).toContain( '7 entries are' );

  send
    .mockResolvedValueOnce( { deleted: 4, left: 3 } )
    .mockResolvedValueOnce( { deleted: 3, left: 0 } )
    .mockResolvedValue( [] );
  await click( 'wedocs-confirm-yes' );

  expect( writes() ).toEqual(
    Array( 2 ).fill( 'DELETE /wedocs/v1/docs/trash' )
  );
  expect( find( 'wedocs-empty' ) ).not.toBeNull();
} );

test( 'Empty Trash stops when the server cannot delete any more', async () => {
  await open( [ row( 1 ) ] );
  await click( 'wedocs-trash-empty' );
  send
    .mockResolvedValueOnce( { deleted: 0, left: 1 } )
    .mockResolvedValue( [ row( 1 ) ] );
  await click( 'wedocs-confirm-yes' );

  expect( writes() ).toHaveLength( 1 );
  expect( document.body.textContent ).toContain( 'could not be deleted' );
  expect( find( 'wedocs-trash-row-1' ) ).not.toBeNull();
} );

test( 'saved, but the Trash cannot be loaded: no old row stays, and it can be tried again', async () => {
  await open( [ row( 1 ) ] );
  send.mockResolvedValueOnce( {} ).mockRejectedValueOnce( { message: 'Down' } );
  await click( 'wedocs-trash-restore-1' );
  expect( text( 'wedocs-problem' ) ).toContain( 'Down' );

  send.mockResolvedValue( [] );
  await click( 'wedocs-retry' );
  expect( text( 'wedocs-empty' ) ).toContain( 'Trash is empty' );
} );

test( 'several are restored at once, a doc before what was in it, and a refusal does not hold up the others', async () => {
  const rows = [
    row( 3, { type: 'article' } ),
    row( 1 ),
    row( 2, { type: 'section' } ),
    row( 9 ),
  ];
  await open( rows );
  expect( find( 'wedocs-trash-restore-picked' ) ).toBeNull();

  for ( const id of [ 3, 1, 2 ] ) {
    await click( `wedocs-trash-pick-${ id }` );
  }

  send.mockImplementation( ( path, options ) => {
    if ( path.includes( '/docs/1/' ) ) {
      return Promise.reject( { message: 'Not yours.', status: 403 } );
    }
    return Promise.resolve( options?.method ? {} : [ row( 1 ), row( 9 ) ] );
  } );
  await click( 'wedocs-trash-restore-picked' );

  expect( writes() ).toEqual( [
    'POST /wedocs/v1/docs/1/restore',
    'POST /wedocs/v1/docs/2/restore',
    'POST /wedocs/v1/docs/3/restore',
  ] );
  expect( document.body.textContent ).toContain(
    '1 entry stays in Trash: Not yours.'
  );
  expect( find( 'wedocs-trash-row-2' ) ).toBeNull();
  expect( find( 'wedocs-trash-row-1' ) ).not.toBeNull();
} );

test( 'only the picked ones are deleted, after a question that says how many', async () => {
  await open( [ row( 1, { entries: 4 } ), row( 2 ), row( 3 ) ] );
  await click( 'wedocs-trash-pick-1' );
  await click( 'wedocs-trash-pick-2' );
  await click( 'wedocs-trash-delete-picked' );
  expect( writes() ).toEqual( [] );
  expect( text( 'wedocs-confirm' ) ).toContain( 'Delete 2 entries' );
  expect( text( 'wedocs-confirm' ) ).toContain( '6 entries are deleted' );

  send.mockImplementation( ( path, options ) => {
    // Somebody else was faster with the first one.
    if ( options?.method && path.endsWith( '/1' ) ) {
      return Promise.reject( { message: 'Gone.', status: 404 } );
    }
    return Promise.resolve( options?.method ? {} : [ row( 3 ) ] );
  } );
  await click( 'wedocs-confirm-yes' );

  expect( writes() ).toEqual( [
    'DELETE /wedocs/v1/docs/trash/1',
    'DELETE /wedocs/v1/docs/trash/2',
  ] );
  expect( document.body.textContent ).toContain( 'Deleted permanently.' );
  expect( find( 'wedocs-trash-row-3' ) ).not.toBeNull();
} );

test( 'what a search hides is not picked any more', async () => {
  await open( [ row( 1 ), row( 2 ) ] );
  await click( 'wedocs-trash-pick-all' );
  const search = find( 'wedocs-admin-search' ) as HTMLInputElement;
  await act( async () => {
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( search, 'Doc 2' );
    search.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  } );
  await click( 'wedocs-trash-restore-picked' );

  expect( writes() ).toEqual( [ 'POST /wedocs/v1/docs/2/restore' ] );
} );
