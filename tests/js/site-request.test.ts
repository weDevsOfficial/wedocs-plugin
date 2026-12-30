/** Requests of a page of the site that has been open for longer than its nonce lives. */

const answer = ( status: number, body: object ) => ( {
  ok: status < 400,
  json: async () => body,
} );
const refused = {
  code: 'rest_cookie_invalid_nonce',
  message: 'Cookie check failed',
};

// The nonces that were sent, undefined for none.
const nonces = () =>
  ( global.fetch as jest.Mock ).mock.calls.map(
    ( [ , { headers } ] ) => headers[ 'X-WP-Nonce' ]
  );

let request: typeof import('../../src/frontend/request').request;

beforeEach( async () => {
  jest.resetModules();
  window.wedocsFrontend = {
    assets: '',
    rest: 'https://example.test/wp-json/wedocs/v1',
    nonce: 'old',
    user: null,
    text: { error: 'Something went wrong.' },
  };
  ( { request } = await import( '../../src/frontend/request' ) );
} );

test( 'an old nonce is left out, and the same is asked once more', async () => {
  global.fetch = jest
    .fn()
    .mockResolvedValueOnce( answer( 403, refused ) )
    .mockResolvedValue( answer( 200, { message: 'Thanks' } ) );

  await expect(
    request( '/feedback/7/vote', { data: { vote: 'positive' } } )
  ).resolves.toEqual( { message: 'Thanks' } );
  expect( nonces() ).toEqual( [ 'old', undefined ] );
  expect( ( global.fetch as jest.Mock ).mock.calls[ 1 ][ 1 ].body ).toBe(
    '{"vote":"positive"}'
  );

  // From now on at once without it.
  await request( '/search/quick' );
  expect( nonces() ).toEqual( [ 'old', undefined, undefined ] );
} );

test( 'it is not asked a third time', async () => {
  global.fetch = jest.fn().mockResolvedValue( answer( 403, refused ) );

  await expect( request( '/search/quick' ) ).rejects.toThrow(
    'Cookie check failed'
  );
  expect( nonces() ).toEqual( [ 'old', undefined ] );
} );

test( 'another refusal is final', async () => {
  global.fetch = jest
    .fn()
    .mockResolvedValue(
      answer( 403, { code: 'rest_forbidden', message: 'Not for you' } )
    );

  await expect( request( '/search/quick' ) ).rejects.toThrow( 'Not for you' );
  expect( nonces() ).toEqual( [ 'old' ] );
} );
