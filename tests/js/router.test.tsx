/**
 * The route table: what a route shows to a user with and without its
 * capability, what an unknown address shows, and that a screen that throws
 * is caught. The same table as the app, on a memory history.
 */

import { dispatch } from '@wordpress/data';
import { addFilter, removeAllFilters } from '@wordpress/hooks';
import { act } from 'react';
import { RouterProvider, createMemoryRouter } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import { buildRoutes } from '@/app/router';
import type { AppRoute } from '@/app/router';
import { FILTERS } from '@/shared/filters';
import { CAPS } from '@/shared/hooks/useCan';
import { meStore } from '@/stores/me';
import { settingsStore } from '@/stores/settings';

import { render, unmountAll, waitForText } from './render';

// The screens load their data; this site has no docs and no settings.
beforeEach( () => {
  global.fetch = jest.fn( async ( url ) => ( {
    status: 200,
    ok: true,
    json: async () =>
      String( url ).includes( '/settings' )
        ? { groups: [], values: {}, secrets: {} }
        : [],
  } ) ) as jest.Mock;
} );

// The router makes one for each step, and jsdom has none.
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

const NO_ACCESS = 'You do not have access to this page';

async function open( path: string ): Promise< HTMLElement > {
  const router = createMemoryRouter( buildRoutes(), {
    initialEntries: [ path ],
  } );

  return render(
    <Providers>
      <RouterProvider router={ router } />
    </Providers>
  );
}

function signInWith( caps: string[] ): void {
  dispatch( meStore ).setMe( { id: 1, name: 'Tester', caps } );
}

beforeEach( () => {
  document.body.append( menu );
  signInWith( [
    CAPS.MANAGE_DOCS,
    CAPS.CREATE_DOCS,
    CAPS.MANAGE_SETTINGS,
    CAPS.MANAGE_MIGRATION,
  ] );
} );

afterEach( () => removeAllFilters( FILTERS.ROUTES ) );

// The menu of WordPress, as PHP prints it beside the app.
const menu = document.createElement( 'ul' );
menu.id = 'toplevel_page_wedocs';
menu.innerHTML = `<div class="wp-submenu">
  <li><a href="admin.php?page=wedocs#/docs">Docs</a></li>
  <li><a href="admin.php?page=wedocs#/settings">Settings</a></li>
</div>`;

const lit = () =>
  [ ...menu.querySelectorAll( 'li.current a[aria-current="page"]' ) ].map(
    ( { textContent } ) => textContent
  );

test( 'a route opens its screen inside the shell and lights its entry in the menu of WordPress', async () => {
  const app = await open( '/' );

  await waitForText( app, 'No docs yet' );
  expect( lit() ).toEqual( [ 'Docs' ] );
  expect( app.querySelector( 'main' ) ).not.toBeNull();

  await unmountAll();
  await open( '/settings/general' );
  expect( lit() ).toEqual( [ 'Settings' ] );
} );

test( 'the migration screen shows to a user who holds its capability', async () => {
  await waitForText( await open( '/migrate' ), 'No migration to run' );
} );

test( 'the Trash opens to who edits docs, with Docs lit in the menu', async () => {
  signInWith( [ CAPS.MANAGE_DOCS, CAPS.EDIT_DOCS ] );
  const app = await open( '/trash' );

  await waitForText( app, 'Trash is empty' );
  expect( lit() ).toEqual( [ 'Docs' ] );

  unmountAll();
  signInWith( [ CAPS.MANAGE_DOCS ] );
  await waitForText( await open( '/trash' ), NO_ACCESS );
} );

test( 'a changed option marks its panel and the menu, and the page asks before it is left from any screen', async () => {
  const field = { key: 'ai.model', readonly: true };
  global.fetch = jest.fn( async ( url ) => ( {
    status: 200,
    ok: true,
    json: async () =>
      String( url ).includes( '/settings' )
        ? {
            groups: [ { id: 'ai', fields: [ field ] } ],
            values: {},
            secrets: {},
          }
        : [],
  } ) ) as jest.Mock;
  const change = ( value?: string ) =>
    act( async () => {
      void dispatch( settingsStore ).change( field.key, value );
    } );
  const isStopped = () =>
    ! window.dispatchEvent( new Event( 'beforeunload', { cancelable: true } ) );
  const marks = ( app: HTMLElement ) =>
    [ ...app.querySelectorAll( 'nav a' ) ]
      .map( ( { textContent } ) => textContent )
      .filter( ( text ) => text?.includes( 'Unsaved changes' ) );

  let app = await open( '/' );
  await waitForText( app, 'No docs yet' );
  expect( isStopped() ).toBe( false );

  await change( 'other' );
  expect( isStopped() ).toBe( true );
  // The menu of WordPress has no room for a mark; the list of the settings has.
  expect( marks( app ) ).toEqual( [] );

  unmountAll();
  app = await open( '/settings/ai' );
  await waitForText( app, 'AI ControlUnsaved changes' );
  expect( marks( app ) ).toEqual( [ 'AI ControlUnsaved changes' ] );

  await change();
  expect( marks( app ) ).toEqual( [] );
  expect( isStopped() ).toBe( false );
} );

test( 'an unknown address shows "Page not found"', async () => {
  const app = await open( '/no-such-screen' );

  await waitForText( app, 'Page not found' );
} );

test( 'an address from before 3.0 opens what it opened', async () => {
  const access = await open( '/manager/12' );
  await waitForText( access, 'No docs yet' );
  await unmountAll();
} );

test( 'every entry of the settings menu is a link of its own', async () => {
  const app = await open( '/settings' );
  await waitForText( app, 'AI Control' );

  const paths = [
    ...app.querySelectorAll< HTMLAnchorElement >(
      'nav[aria-label="Settings"] a'
    ),
  ].map( ( { pathname } ) => pathname );
  expect( paths.length ).toBeGreaterThan( 10 );
  expect( new Set( paths ).size ).toBe( paths.length );
} );

test( 'a route the user has no capability for shows "no access", not the screen', async () => {
  signInWith( [ CAPS.MANAGE_DOCS ] );
  const app = await open( '/migrate' );

  await waitForText( app, NO_ACCESS );
  expect( app.textContent ).not.toContain( 'No migration to run' );
} );

test( 'a user with no weDocs capability sees "no access" instead of a blank page', async () => {
  signInWith( [] );
  const app = await open( '/' );

  await waitForText( app, NO_ACCESS );
  expect( app.querySelector( 'nav' ) ).toBeNull();
} );

test( 'an error thrown by a screen is caught and the shell stays', async () => {
  const Broken = (): never => {
    throw new Error( 'screen failed' );
  };
  addFilter( FILTERS.ROUTES, 'test', ( routes: AppRoute[] ) => [
    ...routes,
    { path: '/broken', element: Broken },
  ] );

  const app = await open( '/broken' );

  await waitForText( app, 'Something went wrong' );
  expect( app.querySelector( 'main' ) ).not.toBeNull();
  // React reports the error it caught; that report is the expected one.
  expect( console ).toHaveErrored();
} );

test( 'a route an add-on registers gets the same capability gate', async () => {
  signInWith( [ CAPS.MANAGE_DOCS ] );
  addFilter( FILTERS.ROUTES, 'test', ( routes: AppRoute[] ) => [
    ...routes,
    {
      path: '/licence',
      element: () => <>the licence screen</>,
      caps: [ CAPS.MANAGE_SETTINGS ],
    },
  ] );

  const app = await open( '/licence' );

  await waitForText( app, NO_ACCESS );
  expect( app.textContent ).not.toContain( 'the licence screen' );
} );

test( 'a settings panel has its own address, and a Pro panel is locked while Pro is absent', async () => {
  const general = await open( '/settings/general' );
  await waitForText( general, 'All settings' );
  expect( general.textContent ).toContain(
    'The docs home page and what readers can do on an article.'
  );
  expect(
    general.querySelector( 'nav[aria-label="Settings"] a[aria-current="page"]' )
      ?.textContent
  ).toBe( 'General' );

  const chat = await open( '/settings/assistant/ai-chat' );
  await waitForText( chat, 'AI Chat is part of weDocs Pro' );

  const missing = await open( '/settings/no-such-panel' );
  await waitForText( missing, 'Page not found' );
} );

test( 'a Pro screen is a locked preview while Pro is absent', async () => {
  const app = await open( '/changelogs' );

  await waitForText( app, 'Changelogs is part of weDocs Pro' );
  expect(
    app.querySelector( '[data-testid="wedocs-pro-upgrade"]' )
  ).not.toBeNull();
} );
