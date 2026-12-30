/** The question before a form with unsaved text is left: by its own button, by another screen, by the WordPress menu. */

import { act, useState } from 'react';
import { createMemoryRouter, RouterProvider } from 'react-router-dom';
import type { RouteObject } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import { createCountedRouter } from '@/app/router';
import { useLeaveGuard } from '@/shared/hooks/useLeaveGuard';

import { render } from './render';

// The router makes one for each navigation, and jsdom has none.
beforeAll( () => {
  globalThis.Request = class {
    constructor(
      readonly url: string,
      { signal }: RequestInit
    ) {
      Object.assign( this, { signal, method: 'GET' } );
    }
  } as unknown as typeof Request;
} );

const find = < E extends Element = HTMLElement >( id: string ) =>
  document.querySelector< E >( `[data-testid="${ id }"]` );

const settle = () =>
  act( async () => {
    await new Promise( ( resolve ) => setTimeout( resolve, 20 ) );
  } );

async function click( element: Element | null ): Promise< void > {
  await act( async () => ( element as HTMLElement ).click() );
  await settle();
}

type Router = ReturnType< typeof createMemoryRouter >;

const isAsked = () => find( 'wedocs-confirm' ) !== null;

function Form(): JSX.Element {
  const [ isOpen, setIsOpen ] = useState( true );
  const [ text, setText ] = useState( '' );
  const [ question, leave ] = useLeaveGuard( isOpen && text !== '', () =>
    setIsOpen( false )
  );

  return isOpen ? (
    <>
      <input
        data-testid="text"
        value={ text }
        onChange={ ( event ) => setText( event.target.value ) }
      />
      <button data-testid="close" onClick={ leave } />
      { question }
    </>
  ) : (
    <p data-testid="closed" />
  );
}

/**
 * The form at `/`, and another screen at `/faq`.
 * @param create Makes the router.
 */
async function open(
  create: ( routes: RouteObject[] ) => Router = createMemoryRouter
) {
  const router = create( [
    { path: '/', element: <Form /> },
    { path: '/faq', element: <p data-testid="faq" /> },
  ] );

  await render(
    <Providers>
      <RouterProvider router={ router } />
    </Providers>
  );

  return router;
}

async function type( text: string ): Promise< void > {
  await act( async () => {
    const input = find< HTMLInputElement >( 'text' )!;
    // React listens to the setter of the element itself.
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( input, text );
    input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  } );
}

const typed = () => find< HTMLInputElement >( 'text' )?.value;

test( 'a form nobody typed in closes, and the screen changes, without a question', async () => {
  const router = await open();
  await act( () => router.navigate( '/faq' ) );
  expect( find( 'faq' ) ).not.toBeNull();

  await act( () => router.navigate( '/' ) );
  await click( find( 'close' ) );
  expect( isAsked() ).toBe( false );
  expect( find( 'closed' ) ).not.toBeNull();
} );

test( 'closing asks first: Cancel keeps the text, Leave closes', async () => {
  await open();
  await type( 'Half a question' );

  await click( find( 'close' ) );
  expect( isAsked() ).toBe( true );

  await click( find( 'wedocs-confirm-no' ) );
  expect( isAsked() ).toBe( false );
  expect( typed() ).toBe( 'Half a question' );

  await click( find( 'close' ) );
  await click( find( 'wedocs-confirm-yes' ) );
  expect( find( 'closed' ) ).not.toBeNull();
} );

test( 'another screen is stopped until the user says so', async () => {
  const router = await open();
  await type( 'Half a question' );

  await act( () => router.navigate( '/faq' ) );
  await settle();
  expect( isAsked() ).toBe( true );
  expect( router.state.location.pathname ).toBe( '/' );

  await click( find( 'wedocs-confirm-no' ) );
  expect( router.state.location.pathname ).toBe( '/' );
  expect( typed() ).toBe( 'Half a question' );

  await act( () => router.navigate( '/faq' ) );
  await settle();
  await click( find( 'wedocs-confirm-yes' ) );
  expect( router.state.location.pathname ).toBe( '/faq' );
  expect( find( 'faq' ) ).not.toBeNull();
} );

test( 'closing the tab is stopped, only while there is text', async () => {
  await open();

  const unload = () => {
    const event = new Event( 'beforeunload', { cancelable: true } );
    window.dispatchEvent( event );
    return event.defaultPrevented;
  };

  expect( unload() ).toBe( false );
  await type( 'Half a question' );
  expect( unload() ).toBe( true );

  await click( find( 'close' ) );
  await click( find( 'wedocs-confirm-yes' ) );
  expect( unload() ).toBe( false );
} );

test( 'entries of the history the router did not make are stopped too: Back, a link of WordPress, an address typed by hand', async () => {
  // As the WordPress menu and the address bar do it.
  const go = async ( hash: string ) => {
    await act( async () => {
      window.location.hash = hash;
    } );
    await settle();
  };
  const back = async () => {
    await act( async () => window.history.back() );
    await settle();
  };
  const router = await open( createCountedRouter );

  // Nothing typed: the way there and back is free.
  await go( '#/faq' );
  await go( '#/' );
  await back();
  expect( isAsked() ).toBe( false );
  expect( find( 'faq' ) ).not.toBeNull();

  await go( '#/' );
  await type( 'Half a question' );

  for ( const leave of [
    back,
    () => go( '#/faq' ),
    // The menu entry of the open screen. jsdom does nothing there; a browser empties the state and tells.
    async () => {
      window.history.replaceState( null, '' );
      await act( async () => {
        window.dispatchEvent( new PopStateEvent( 'popstate' ) );
      } );
      await settle();
    },
  ] ) {
    await leave();
    expect( isAsked() ).toBe( true );

    await click( find( 'wedocs-confirm-no' ) );
    expect( isAsked() ).toBe( false );
    expect( window.location.hash ).toBe( '#/' );
    expect( typed() ).toBe( 'Half a question' );
  }

  await back();
  await click( find( 'wedocs-confirm-yes' ) );
  expect( window.location.hash ).toBe( '#/faq' );
  expect( router.state.location.pathname ).toBe( '/faq' );
  expect( find( 'faq' ) ).not.toBeNull();
} );
