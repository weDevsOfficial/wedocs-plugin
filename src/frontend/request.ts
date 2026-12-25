import { config, text } from './config';

interface Options {
  data?: Record< string, unknown >;
  signal?: AbortSignal;
}

// Call `wedocs/v1`. Sends a POST when there is data, a GET otherwise.
// When it fails, the error has a message for the reader.
//
// Not `@wordpress/api-fetch`: it and what it loads weigh more than the whole
// runtime.
export async function request< T >(
  path: string,
  { data, signal }: Options = {}
): Promise< T > {
  // Without pretty permalinks the route is a query argument already.
  const url =
    config.rest +
    ( config.rest.includes( '?' ) ? path.replace( '?', '&' ) : path );

  const response = await fetch( url, {
    method: data ? 'POST' : 'GET',
    body: data ? JSON.stringify( data ) : undefined,
    credentials: 'same-origin',
    headers: {
      ...( data ? { 'Content-Type': 'application/json' } : {} ),
      ...( config.nonce ? { 'X-WP-Nonce': config.nonce } : {} ),
    },
    signal,
  } );
  const answer = await response.json().catch( () => null );

  if ( ! response.ok || answer === null ) {
    throw new Error( answer?.message || text( 'error' ) );
  }

  return answer;
}
