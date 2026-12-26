/** The docs store: what a load makes of the board route, and how a move is shown, saved and undone. */

import { dispatch, resolveSelect, select } from '@wordpress/data';

import { request } from '@/shared/utils/request';
import { docsStore } from '@/stores/docs';

jest.mock( '@/shared/utils/request', () => ( {
  request: jest.fn(),
  restPath: ( path: string, query = {} ) =>
    [ path, ...Object.values( query ) ].join( ' ' ),
} ) );

const send = request as jest.Mock;

const section = ( id: number, more = {} ) => ( {
  id,
  title: `Section ${ id }`,
  status: 'publish',
  modified: '2026-12-01T10:00:00Z',
  edit_url: `https://example.test/${ id }`,
  editor: { name: 'Mira', avatar_url: '' },
  articles: [ { id: id * 10, title: '', edit_url: null } ],
  ...more,
} );

const doc = ( id: number, ...sections: object[] ) => ( {
  id,
  title: `Doc ${ id }`,
  status: 'publish',
  modified: null,
  edit_url: null,
  sections,
} );

const board = [
  doc( 1, section( 11 ), section( 12 ) ),
  doc( 2, section( 21 ) ),
];
const layout = () =>
  select( docsStore )
    .getDocs()
    ?.map( ( { id, sections } ) => [ id, ...sections.map( ( s ) => s.id ) ] );
const writes = () =>
  send.mock.calls
    .filter( ( [ , options ] ) => options )
    .map( ( [ path, { data } ] ) => [ path, data ] );
const { load, moveSection, saveEntry } = dispatch( docsStore );

beforeEach( async () => {
  send.mockReset().mockResolvedValue( board );
  await load();
  send.mockReset();
} );

test( 'a load turns rows into docs and gives an untitled article a name', () => {
  const first = select( docsStore ).getDocs()?.[ 0 ];

  expect( first ).toMatchObject( { id: 1, title: 'Doc 1', modified: '' } );
  expect( first?.sections[ 0 ] ).toEqual( {
    id: 11,
    title: 'Section 11',
    status: 'publish',
    modified: '2026-12-01T10:00:00Z',
    editUrl: 'https://example.test/11',
    editor: { name: 'Mira', avatarUrl: undefined },
    articles: [
      expect.objectContaining( {
        id: 110,
        title: '(no title)',
        isUntitled: true,
        editUrl: null,
      } ),
    ],
  } );
} );

test( 'a load asks for the next page while a page is full', async () => {
  send
    .mockResolvedValueOnce(
      Array.from( { length: 50 }, ( _, i ) => doc( i + 1 ) )
    )
    .mockResolvedValueOnce( [ doc( 51 ) ] );
  await load();

  expect( send.mock.calls ).toEqual( [
    [ '/docs/board 1 50' ],
    [ '/docs/board 2 50' ],
  ] );
  expect( layout() ).toHaveLength( 51 );
} );

test( 'a failed load says why, until the next one, and keeps the docs on screen', async () => {
  const error = () => select( docsStore ).getError();
  send.mockRejectedValueOnce( { message: 'Down' } );

  await load();
  expect( error() ).toBe( 'Down' );
  expect( layout() ).toEqual( [
    [ 1, 11, 12 ],
    [ 2, 21 ],
  ] );

  send.mockResolvedValue( board );
  const again = load();
  expect( error() ).toBeUndefined();
  await again;
  expect( error() ).toBeUndefined();
} );

test( 'a move inside a doc shows at once and saves only the order', async () => {
  send.mockResolvedValue( { updated: [ 12, 11 ] } );
  const saved = moveSection( 12, 1, [ 12, 11 ] );

  expect( layout() ).toEqual( [
    [ 1, 12, 11 ],
    [ 2, 21 ],
  ] );
  await saved;
  // With what was on screen before, so that an old window moves nothing.
  expect( writes() ).toEqual( [
    [
      '/docs/order',
      { ids: [ 12, 11 ], seen: [ { parent: 1, ids: [ 11, 12 ] } ] },
    ],
  ] );
} );

test( 'a move to another doc saves the doc first, then the order', async () => {
  send.mockResolvedValue( { updated: [ 21, 11 ] } );
  await moveSection( 11, 2, [ 21, 11 ] );

  expect( layout() ).toEqual( [
    [ 1, 12 ],
    [ 2, 21, 11 ],
  ] );
  expect( writes() ).toEqual( [
    [
      '/docs/11',
      {
        parent: 2,
        seen: [
          { parent: 1, ids: [ 11, 12 ] },
          { parent: 2, ids: [ 21 ] },
        ],
      },
    ],
    [ '/docs/order', { ids: [ 21, 11 ] } ],
  ] );
} );

test( 'two quick moves are saved one after the other', async () => {
  let answer: ( value: object ) => void = () => undefined;
  send.mockImplementationOnce(
    () => new Promise( ( resolve ) => ( answer = resolve ) )
  );
  const first = moveSection( 12, 1, [ 12, 11 ] );
  const second = moveSection( 12, 1, [ 11, 12 ] );
  await new Promise( ( resolve ) => setTimeout( resolve ) );
  expect( writes() ).toHaveLength( 1 );

  send.mockResolvedValue( { updated: [ 11, 12 ] } );
  answer( { updated: [ 12, 11 ] } );
  await Promise.all( [ first, second ] );

  expect( writes().map( ( [ , data ] ) => data ) ).toEqual( [
    { ids: [ 12, 11 ], seen: [ { parent: 1, ids: [ 11, 12 ] } ] },
    { ids: [ 11, 12 ], seen: [ { parent: 1, ids: [ 12, 11 ] } ] },
  ] );
} );

test.each( [
  [ 'refused', () => send.mockRejectedValueOnce( { message: 'No' } ) ],
  [ 'saved in part', () => send.mockResolvedValueOnce( { updated: [ 11 ] } ) ],
] )(
  'a move that was %s rejects and shows what the server has',
  async ( _, answer ) => {
    answer();
    send.mockResolvedValue( board );

    await expect( moveSection( 12, 1, [ 12, 11 ] ) ).rejects.toHaveProperty(
      'message'
    );
    expect( layout() ).toEqual( [
      [ 1, 11, 12 ],
      [ 2, 21 ],
    ] );
  }
);

test( 'a move made while the docs load again is not undone by the older answer', async () => {
  let answer: ( value: object ) => void = () => undefined;
  const moved = [ doc( 1, section( 12 ), section( 11 ) ), board[ 1 ] ];
  send.mockImplementationOnce(
    () => new Promise( ( resolve ) => ( answer = resolve ) )
  );
  const loading = load();
  await new Promise( ( resolve ) => setTimeout( resolve ) );

  send.mockResolvedValueOnce( { updated: [ 12, 11 ] } );
  await moveSection( 12, 1, [ 12, 11 ] );
  send.mockResolvedValue( moved );
  answer( board );
  await loading;

  expect( layout() ).toEqual( [
    [ 1, 12, 11 ],
    [ 2, 21 ],
  ] );
} );

test( 'a refused move is taken off the board when the one after it succeeds', async () => {
  send
    .mockRejectedValueOnce( { message: 'No' } )
    .mockResolvedValueOnce( { updated: [ 12, 11 ] } );
  const refused = moveSection( 21, 1, [ 21, 11, 12 ] );
  const after = moveSection( 12, 1, [ 21, 12, 11 ] );
  send.mockResolvedValue( [
    doc( 1, section( 12 ), section( 11 ) ),
    board[ 1 ],
  ] );

  await expect( refused ).rejects.toEqual( { message: 'No' } );
  await after.catch( () => undefined );

  expect( layout() ).toEqual( [
    [ 1, 12, 11 ],
    [ 2, 21 ],
  ] );
} );

test( 'an icon is saved by itself, and the docs load again with it', async () => {
  send.mockResolvedValueOnce( { id: 11 } );
  send.mockResolvedValue( [ doc( 1, section( 11, { icon: 'rocket' } ) ) ] );
  await saveEntry( 11, { icon: 'rocket' } );
  await saveEntry( 11, { icon: '' } );

  expect( writes() ).toEqual( [
    [ '/docs/11', { icon: 'rocket' } ],
    [ '/docs/11', { icon: '' } ],
  ] );
  expect( select( docsStore ).getDocs()?.[ 0 ]?.sections[ 0 ]?.icon ).toBe(
    'rocket'
  );
} );

test( 'the icons load once, again after an error, and stay when the docs change', async () => {
  const icons = [ { name: 'rocket', words: 'start', shapes: [] } ];
  send.mockRejectedValueOnce( { message: 'Down' } );
  const { getIcons } = resolveSelect( docsStore );

  await expect( getIcons() ).rejects.toEqual( { message: 'Down' } );
  expect( select( docsStore ).getIcons() ).toBeUndefined();
  expect( send ).toHaveBeenCalledTimes( 1 );

  await dispatch( docsStore ).invalidateResolution( 'getIcons', [] );
  send.mockResolvedValue( icons );
  await getIcons();
  await getIcons();
  expect( send.mock.calls ).toEqual( [ [ '/icons' ], [ '/icons' ] ] );

  send.mockResolvedValue( board );
  await load();
  send.mockResolvedValue( { updated: [ 12, 11 ] } );
  await moveSection( 12, 1, [ 12, 11 ] );
  expect( select( docsStore ).getIcons() ).toEqual( icons );
} );
