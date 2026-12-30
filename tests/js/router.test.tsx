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

beforeEach( () =>
  signInWith( [
    CAPS.MANAGE_DOCS,
    CAPS.CREATE_DOCS,
    CAPS.MANAGE_SETTINGS,
    CAPS.MANAGE_MIGRATION,
  ] )
);

afterEach( () => removeAllFilters( FILTERS.ROUTES ) );

test( 'without Pro a card leads to it, and nobody without docs or with Pro sees one', async () => {
  const boot = window.wedocsBoot!;
  const card = ( app: HTMLElement ) =>
    app.querySelector( '[data-testid="wedocs-pro-card"]' );

  let app = await open( '/' );
  await waitForText( app, 'No docs yet' );
  expect( card( app )!.querySelector( 'a' )!.getAttribute( 'href' ) ).toBe(
    '/premium'
  );
  // One way to a screen, not two.
  expect( app.querySelectorAll( 'a[href="/premium"]' ) ).toHaveLength( 1 );

  await unmountAll();
  window.wedocsBoot = { ...boot, isPro: true };
  app = await open( '/' );
  await waitForText( app, 'No docs yet' );
  expect( card( app ) ).toBeNull();

  await unmountAll();
  window.wedocsBoot = boot;
  signInWith( [] );
  expect( card( await open( '/' ) ) ).toBeNull();
} );

test( 'a route opens its screen inside the shell', async () => {
  const app = await open( '/' );

  await waitForText( app, 'No docs yet' );
  expect(
    app.querySelector( 'nav[aria-label="weDocs"] a[aria-current="page"]' )
      ?.textContent
  ).toBe( 'Docs' );
  expect( app.querySelector( 'main' ) ).not.toBeNull();
} );

test( 'the migration screen shows to a user who holds its capability', async () => {
  await waitForText( await open( '/migrate' ), 'No migration to run' );
} );

test( 'the Trash opens to who edits docs, with Docs lit in the menu', async () => {
  signInWith( [ CAPS.MANAGE_DOCS, CAPS.EDIT_DOCS ] );
  const app = await open( '/trash' );

  await waitForText( app, 'Trash is empty' );
  expect(
    app.querySelector( 'nav[aria-label="weDocs"] a[aria-current="page"]' )
      ?.textContent
  ).toBe( 'Docs' );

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
  expect( marks( app ) ).toEqual( [ 'SettingsUnsaved changes' ] );

  unmountAll();
  app = await open( '/settings/ai' );
  await waitForText( app, 'AI ControlUnsaved changes' );
  expect( marks( app ) ).toHaveLength( 2 );

  await change();
  expect( marks( app ) ).toEqual( [] );
  expect( isStopped() ).toBe( false );
} );

test( 'an unknown address shows "Page not found"', async () => {
  const app = await open( '/no-such-screen' );

  await waitForText( app, 'Page not found' );
} );

test( 'an address from before 3.0 opens what it opened', async () => {
  for ( const path of [ '/section/12', '/manager/12' ] ) {
    const docs = await open( path );
    await waitForText( docs, 'No docs yet' );
    await unmountAll();
  }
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
  // The entry is gone from the navigation too.
  expect(
    app.querySelector( 'nav[aria-label="weDocs"]' )?.textContent
  ).not.toContain( 'Migration' );
} );

test( 'a user with no weDocs capability sees "no access" instead of a blank page', async () => {
  signInWith( [] );
  const app = await open( '/' );

  await waitForText( app, NO_ACCESS );
  expect( app.querySelector( 'nav' ) ).toBeNull();
  // The WordPress menu is hidden, so the way back has to be here for everybody.
  expect(
    app.querySelector( 'a[href="https://example.test/wp-admin/"]' )?.textContent
  ).toBe( 'Back to WordPress' );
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
  expect( app.querySelector( 'nav[aria-label="weDocs"]' ) ).not.toBeNull();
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
  await waitForText( general, 'The docs home page and what readers can do' );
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

test( 'the full-screen class is on <body> while the app is mounted, and only then', async () => {
  document.body.className = 'wp-admin';
  await open( '/' );
  expect( document.body.className ).toBe( 'wp-admin wedocs-fullscreen' );

  unmountAll();
  expect( document.body.className ).toBe( 'wp-admin' );
} );

test( 'the menu is one list, the Pro screens included', async () => {
  const nav = ( await open( '/' ) ).querySelector(
    'nav[aria-label="weDocs"]'
  )!;

  expect( nav.querySelectorAll( 'ul' ) ).toHaveLength( 1 );
  expect( nav.querySelector( 'a[href$="/changelogs"]' ) ).not.toBeNull();
} );
