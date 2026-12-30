/**
 * The request layer: the nonce and the REST root from the boot data, one
 * error shape, a retry for a failed GET and never for a write, and a
 * cancelled or timed-out request told apart.
 */

import { bootRequest, request, restPath } from '@/shared/utils/request';

// A response as `fetch` resolves it, with a JSON body.
function response( status: number, body: unknown ): Partial< Response > {
  return { status, ok: status >= 200 && status < 300, json: async () => body };
}

/** A fetch that never answers, and rejects as the browser does once aborted. */
function hangingFetch(): jest.Mock {
  return jest.fn(
    ( _url: string, init: RequestInit ) =>
      new Promise( ( _resolve, reject ) => {
        init.signal?.addEventListener( 'abort', () =>
          reject(
            new DOMException( 'signal is aborted without reason', 'AbortError' )
          )
        );
      } )
  );
}

const serverError = {
  code: 'wedocs_db_error',
  message: 'Database is down.',
  data: { status: 503 },
};

beforeAll( () => bootRequest() );

afterEach( () => jest.useRealTimers() );

test( 'sends the nonce and the REST root from the boot data', async () => {
  global.fetch = jest.fn().mockResolvedValue( response( 200, { id: 7 } ) );

  await expect(
    request( restPath( '/docs', { per_page: 20 } ) )
  ).resolves.toEqual( {
    id: 7,
  } );

  const [ url, init ] = ( global.fetch as jest.Mock ).mock.calls[ 0 ];
  // `_locale=user` is api-fetch's own: it asks for messages in the user's language.
  expect( url ).toBe(
    'https://example.test/wp-json/wedocs/v1/docs?per_page=20&_locale=user'
  );
  expect( init.headers[ 'X-WP-Nonce' ] ).toBe( 'test-nonce' );
} );

test( 'restPath stays in wedocs/v1 and leaves empty args out', () => {
  expect( restPath( 'docs/7' ) ).toBe( '/wedocs/v1/docs/7' );
  expect(
    restPath( '/docs', {
      search: '',
      parent: null,
      page: 0,
      status: undefined,
    } )
  ).toBe( '/wedocs/v1/docs?page=0' );
} );

test( 'a failure rejects as { code, message, status, data }', async () => {
  global.fetch = jest.fn().mockResolvedValue(
    response( 403, {
      code: 'rest_forbidden',
      message: 'Sorry, you are not allowed to do that.',
      data: { status: 403 },
    } )
  );

  await expect(
    request( restPath( '/settings' ), { method: 'POST', data: {} } )
  ).rejects.toEqual( {
    code: 'rest_forbidden',
    message: 'Sorry, you are not allowed to do that.',
    status: 403,
    data: { status: 403 },
  } );
} );

test( 'a GET that fails with 503 is sent again and can succeed', async () => {
  jest.useFakeTimers();
  global.fetch = jest
    .fn()
    .mockResolvedValueOnce( response( 503, serverError ) )
    .mockResolvedValueOnce( response( 200, [ 'doc' ] ) );

  const pending = request( restPath( '/docs' ) );
  await jest.advanceTimersByTimeAsync( 500 );

  await expect( pending ).resolves.toEqual( [ 'doc' ] );
  expect( global.fetch ).toHaveBeenCalledTimes( 2 );
} );

test( 'a GET gives up after two retries and rejects with the server error', async () => {
  jest.useFakeTimers();
  global.fetch = jest.fn().mockResolvedValue( response( 503, serverError ) );

  const pending = request( restPath( '/docs' ) );
  const settled = expect( pending ).rejects.toMatchObject( {
    code: 'wedocs_db_error',
    status: 503,
  } );
  await jest.advanceTimersByTimeAsync( 1500 );

  await settled;
  expect( global.fetch ).toHaveBeenCalledTimes( 3 );
} );

test( 'a POST that fails with 503 is never sent again', async () => {
  jest.useFakeTimers();
  global.fetch = jest.fn().mockResolvedValue( response( 503, serverError ) );

  const pending = request( restPath( '/docs' ), {
    method: 'POST',
    data: { title: 'Guide' },
  } );
  const settled = expect( pending ).rejects.toMatchObject( { status: 503 } );
  await jest.advanceTimersByTimeAsync( 5000 );

  await settled;
  expect( global.fetch ).toHaveBeenCalledTimes( 1 );
} );

test( 'a request the caller cancels rejects with abort_error and is not retried', async () => {
  global.fetch = hangingFetch();
  const controller = new AbortController();

  const pending = request( restPath( '/docs' ), { signal: controller.signal } );
  controller.abort();

  await expect( pending ).rejects.toEqual( {
    code: 'abort_error',
    message: 'The request was cancelled.',
    status: 0,
  } );
  expect( global.fetch ).toHaveBeenCalledTimes( 1 );
} );

test( 'a request that runs past 30 seconds rejects as a timeout', async () => {
  jest.useFakeTimers();
  global.fetch = hangingFetch();

  const pending = request( restPath( '/docs' ) );
  const settled = expect( pending ).rejects.toMatchObject( {
    code: 'wedocs_request_timeout',
    status: 0,
  } );
  await jest.advanceTimersByTimeAsync( 30000 );

  await settled;
} );

test( 'a crash on the server is told in words, not in the HTML WordPress sends', async () => {
  global.fetch = jest.fn().mockResolvedValue(
    response( 500, {
      code: 'internal_server_error',
      message: '<p>There has been a critical error on this website.</p>',
      data: { status: 500 },
    } )
  );

  await expect(
    request( restPath( '/settings' ), { method: 'POST', data: {} } )
  ).rejects.toMatchObject( {
    message: 'Something went wrong. Please try again.',
    status: 500,
  } );
} );

test( 'a write without an answer says that it may be saved, a load does not', async () => {
  global.fetch = jest.fn().mockRejectedValue( new TypeError( 'cut' ) );

  await expect(
    request( restPath( '/docs' ), { method: 'POST', data: {} } )
  ).rejects.toMatchObject( {
    message: expect.stringContaining( 'may have been saved' ),
  } );
  await expect( request( restPath( '/docs' ) ) ).rejects.toMatchObject( {
    message: expect.stringContaining( 'Check your connection' ),
  } );
} );

test( 'a login that is gone is told in words', async () => {
  global.fetch = jest.fn().mockResolvedValue(
    response( 403, {
      code: 'rest_cookie_invalid_nonce',
      message: 'Cookie check failed',
      data: { status: 403 },
    } )
  );

  await expect(
    request( restPath( '/docs' ), { method: 'POST', data: {} } )
  ).rejects.toMatchObject( {
    message: expect.stringContaining( 'You are logged out.' ),
    status: 403,
  } );
} );
