import { config, text } from './config';

interface Options {
  /** A form is sent as it is, with its files; anything else as JSON. */
  data?: Record< string, unknown > | FormData;
  signal?: AbortSignal;
  /** Send it even when the reader leaves the page. */
  keepalive?: boolean;
}

// Call `wedocs/v1`. Sends a POST when there is data, a GET otherwise.
// When it fails, the error has a message for the reader.
//
// Not `@wordpress/api-fetch`: it and what it loads weigh more than the whole
// runtime.
export async function request< T >(
  path: string,
  { data, signal, keepalive }: Options = {}
): Promise< T > {
  // Without pretty permalinks the route is a query argument already.
  const url =
    config.rest +
    ( config.rest.includes( '?' ) ? path.replace( '?', '&' ) : path );

  const json = data && ! ( data instanceof FormData );

  const response = await fetch( url, {
    method: data ? 'POST' : 'GET',
    body: json ? JSON.stringify( data ) : data,
    credentials: 'same-origin',
    headers: {
      ...( json ? { 'Content-Type': 'application/json' } : {} ),
      ...( config.nonce ? { 'X-WP-Nonce': config.nonce } : {} ),
    },
    signal,
    keepalive,
  } ).catch( ( reason ) => {
    // The browser's own words for "no connection" are in English.
    throw signal?.aborted ? reason : new Error( text( 'error' ) );
  } );
  const answer = await response.json().catch( () => null );

  if ( ! response.ok || answer === null ) {
    throw new Error( answer?.message || text( 'error' ) );
  }

  return answer;
}
