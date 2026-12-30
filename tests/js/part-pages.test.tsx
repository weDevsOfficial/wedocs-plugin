/** Other pages of a part of the site: opened by a click, by the Back button, and asked for too late. */

import { act, useRef, useState } from 'react';

import { usePartPages } from '../../src/frontend/pages';

import { render } from './render';

const part = document.createElement( 'div' );
part.id = 'part';

// The page of the site with this address, and when it answers.
const answers = new Map< string, () => void >();

beforeEach( () => {
  answers.clear();
  window.history.replaceState( null, '', '/docs' );
  global.fetch = jest.fn(
    ( url: string ) =>
      new Promise( ( resolve ) =>
        answers.set( new URL( url, window.location.href ).pathname, () =>
          resolve( {
            text: async () =>
              `<title>T</title><div id="part"><script type="application/json">"${ url }"</script></div>`,
          } )
        )
      )
  ) as jest.Mock;
} );

let open: ( url: string ) => Promise< void >;

function Part() {
  const [ shown, setShown ] = useState( 'first' );
  const list = useRef< HTMLUListElement >( null );
  ( { open } = usePartPages< string >( part, list, ( page ) =>
    setShown( page.data )
  ) );

  return <ul ref={ list }>{ shown }</ul>;
}

const answer = ( path: string ) =>
  act( async () => {
    answers.get( path )!();
    await new Promise( ( resolve ) => setTimeout( resolve ) );
  } );

test( 'a page is opened with its address, and Back opens the one before', async () => {
  const app = await render( <Part /> );
  const list = app.querySelector( 'ul' )!;

  void open( '/docs/2' );
  expect( list.getAttribute( 'aria-busy' ) ).toBe( 'true' );
  await answer( '/docs/2' );
  expect( list.textContent ).toBe( '/docs/2' );
  expect( list.hasAttribute( 'aria-busy' ) ).toBe( false );
  expect( window.location.pathname ).toBe( '/docs/2' );

  await act( async () => {
    window.history.back();
    await new Promise( ( resolve ) => setTimeout( resolve, 50 ) );
  } );
  await answer( '/docs' );
  expect( list.textContent ).toContain( '/docs' );
  expect( window.location.pathname ).toBe( '/docs' );
} );

test( 'an answer that comes after another page was asked for is dropped', async () => {
  const app = await render( <Part /> );

  void open( '/docs/2' );
  void open( '/docs/3' );
  await answer( '/docs/3' );
  await answer( '/docs/2' );
  expect( app.textContent ).toBe( '/docs/3' );
  expect( window.location.pathname ).toBe( '/docs/3' );
} );
