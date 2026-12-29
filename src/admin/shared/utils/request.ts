/**
 * The one way the admin app talks to the server.
 *
 * A component never calls REST itself: a store calls `request()`. On top of
 * `@wordpress/api-fetch` this adds:
 *   - the REST root and the nonce from the boot data,
 *   - every failure in one shape, `{ code, message, status, data }`,
 *   - a 30 second timeout,
 *   - two retries on a 5xx for GET and HEAD, never for a write,
 *   - `abort_error` when the caller cancels (a screen left mid-load), so the
 *     caller can stay quiet.
 */

import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

import { readBoot } from '@/shared/hooks/useBoot';

import { startWaiting } from './busy';

export interface ApiError {
  readonly code: string;
  readonly message: string;
  readonly status: number;
  readonly data?: unknown;
}

export interface RequestOptions {
  readonly method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  readonly data?: unknown;
  /** Abort it in the effect cleanup to cancel the request on unmount. */
  readonly signal?: AbortSignal;
}

const TIMEOUT_MS = 30000;
const MAX_RETRIES = 2;

let booted = false;

/** Register the middlewares, once per page load. */
export function bootRequest(): void {
  if ( booted ) {
    return;
  }
  booted = true;

  // In wp-admin WordPress has already registered the root and the nonce, and
  // its nonce middleware is the one that gets a fresh nonce when the old one
  // expires. A second nonce middleware would keep sending the expired one.
  if ( ! apiFetch.nonceMiddleware ) {
    const { restRoot, nonce } = readBoot();
    apiFetch.use( apiFetch.createRootURLMiddleware( restRoot ) );
    apiFetch.use( apiFetch.createNonceMiddleware( nonce ) );
  }

  apiFetch.use( async ( options, next ) => {
    try {
      return await next( options );
    } catch ( raw ) {
      throw normalizeError( raw, options.method );
    }
  } );

  // Registered last, so it wraps the others: the timeout and the retry see
  // errors that are already normalised.
  apiFetch.use( async ( options, next ) => {
    const method = ( options.method ?? 'GET' ).toUpperCase();
    const canRetry = method === 'GET' || method === 'HEAD';
    const callerSignal = options.signal ?? undefined;
    // eslint-disable-next-line @wordpress/no-unused-vars-before-return -- it waits while the request runs; `finally` ends it.
    const stopWaiting = startWaiting();

    try {
      for ( let attempt = 0; ; attempt++ ) {
        try {
          return await once( options, next, callerSignal );
        } catch ( error ) {
          const status = ( error as ApiError ).status;

          if (
            ! canRetry ||
            status < 500 ||
            attempt >= MAX_RETRIES ||
            callerSignal?.aborted
          ) {
            throw error;
          }

          // 500ms, then 1000ms.
          await new Promise( ( resolve ) =>
            setTimeout( resolve, 2 ** attempt * 500 )
          );
        }
      }
    } finally {
      stopWaiting();
    }
  } );
}

/**
 * What the server says about each value it refused, by the name of the value.
 * @param error
 */
export const fieldErrors = ( error: ApiError ): Record< string, string > =>
  ( error.data as { params?: Record< string, string > } | undefined )?.params ??
  {};

type Options = Parameters< typeof apiFetch >[ 0 ];

async function once(
  options: Options,
  next: ( options: Options ) => Promise< unknown >,
  callerSignal: AbortSignal | undefined
): Promise< unknown > {
  const controller = new AbortController();
  let timedOut = false;
  // eslint-disable-next-line @wordpress/no-unused-vars-before-return -- the timer runs while the request does; `finally` clears it.
  const timer = setTimeout( () => {
    timedOut = true;
    controller.abort();
  }, TIMEOUT_MS );
  const cancel = () => controller.abort();

  if ( callerSignal?.aborted ) {
    cancel();
  }
  callerSignal?.addEventListener( 'abort', cancel );

  try {
    return await next( { ...options, signal: controller.signal } );
  } catch ( error ) {
    if ( callerSignal?.aborted ) {
      throw {
        code: 'abort_error',
        message: __( 'The request was cancelled.', 'wedocs' ),
        status: 0,
      } satisfies ApiError;
    }

    if ( timedOut ) {
      throw {
        code: 'wedocs_request_timeout',
        message: isRead( options.method )
          ? __(
              'The server took too long to respond. Please try again.',
              'wedocs'
            )
          : maybeSaved(),
        status: 0,
      } satisfies ApiError;
    }

    throw error;
  } finally {
    clearTimeout( timer );
    callerSignal?.removeEventListener( 'abort', cancel );
  }
}

const isRead = ( method = 'GET' ): boolean =>
  [ 'GET', 'HEAD' ].includes( method.toUpperCase() );

// The server can have done it before the connection broke: a second try would do it twice.
const maybeSaved = (): string =>
  __(
    'The server did not answer. This may have been saved: look at the list before you try again.',
    'wedocs'
  );

/**
 * What WordPress says in a way nobody can act on, in other words.
 * @param code
 * @param method
 */
function inOtherWords( code?: string, method?: string ): string | undefined {
  if ( code === 'rest_cookie_invalid_nonce' ) {
    return __(
      'You are logged out. Log in again in another tab, then come back here and try again.',
      'wedocs'
    );
  }

  if ( code !== 'fetch_error' && code !== 'invalid_json' ) {
    return undefined;
  }

  return isRead( method )
    ? __(
        'The server did not send a proper answer. Check your connection and try again. If it stays, ask your host.',
        'wedocs'
      )
    : maybeSaved();
}

function normalizeError( raw: unknown, method?: string ): ApiError {
  const error = (
    raw && typeof raw === 'object' ? raw : {}
  ) as Partial< ApiError > & {
    data?: { status?: number };
  };

  // A PHP error on the server: WordPress words it as a page, in HTML.
  const message =
    error.code === 'internal_server_error' ? undefined : error.message;

  return {
    code: error.code ?? 'wedocs_unknown_error',
    message:
      inOtherWords( error.code, method ) ??
      message ??
      __( 'Something went wrong. Please try again.', 'wedocs' ),
    status: error.data?.status ?? error.status ?? 0,
    data: error.data,
  };
}

/**
 * A path under the `wedocs/v1` namespace.
 *
 * @param path  The route inside the namespace, for example `/docs`.
 * @param query Query args. Empty, null and undefined ones are left out.
 * @example restPath( '/docs', { per_page: 20 } ) // '/wedocs/v1/docs?per_page=20'
 */
export function restPath(
  path: string,
  query: Record< string, unknown > = {}
): string {
  const params = new URLSearchParams();

  for ( const [ key, value ] of Object.entries( query ) ) {
    if ( value !== undefined && value !== null && value !== '' ) {
      params.append( key, String( value ) );
    }
  }

  const full = `/wedocs/v1/${ path.replace( /^\//, '' ) }`;

  return params.size ? `${ full }?${ params }` : full;
}

/**
 * Resolves with the response body, rejects with an `ApiError`.
 *
 * @param path    What `restPath()` returned.
 * @param options The method, the body and a signal to cancel with.
 */
export function request< T = unknown >(
  path: string,
  options: RequestOptions = {}
): Promise< T > {
  return apiFetch< T >( { ...options, path } );
}
