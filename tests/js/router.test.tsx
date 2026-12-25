/**
 * The route table: what a route shows to a user with and without its
 * capability, what an unknown address shows, and that a screen that throws
 * is caught. The same table as the app, on a memory history.
 */

import { dispatch } from '@wordpress/data';
import { addFilter, removeAllFilters } from '@wordpress/hooks';
import { RouterProvider, createMemoryRouter } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import { buildRoutes } from '@/app/router';
import type { AppRoute } from '@/app/router';
import { FILTERS } from '@/shared/filters';
import { CAPS } from '@/shared/hooks/useCan';
import { meStore } from '@/stores/me';

import { render, waitForText } from './render';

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
    CAPS.MANAGE_SETTINGS,
    CAPS.MANAGE_MIGRATION,
  ] )
);

afterEach( () => removeAllFilters( FILTERS.ROUTES ) );

test( 'a route opens its screen inside the shell', async () => {
  const app = await open( '/' );

  await waitForText( app, 'No docs yet' );
  expect(
    app.querySelector( 'nav[aria-label="weDocs"] a[aria-current="page"]' )
      ?.textContent
  ).toBe( 'Docs' );
  expect( app.querySelector( 'main' ) ).not.toBeNull();
} );

test( 'an unknown address shows "Page not found"', async () => {
  const app = await open( '/no-such-screen' );

  await waitForText( app, 'Page not found' );
} );

test( 'a route the user has no capability for shows "no access", not the screen', async () => {
  signInWith( [ CAPS.MANAGE_DOCS ] );
  const app = await open( '/migrate' );

  await waitForText( app, NO_ACCESS );
  expect( app.textContent ).not.toContain( 'Start migration' );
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
  await waitForText( general, 'The docs home page, the URL structure' );
  expect(
    general.querySelector( 'nav[aria-label="Settings"] a[aria-current="page"]' )
      ?.textContent
  ).toBe( 'General' );

  const chat = await open( '/settings/assistant/ai-chat' );
  await waitForText( chat, 'A.I. Chat is part of weDocs Pro' );

  const missing = await open( '/settings/no-such-panel' );
  await waitForText( missing, 'Page not found' );
} );

test( 'a Pro screen is a locked preview while Pro is absent', async () => {
  const app = await open( '/changelogs' );

  await waitForText( app, 'Changelogs is part of weDocs Pro' );
  expect(
    app.querySelector( 'a[href^="https://wedocs.co/pricing/"]' )
  ).not.toBeNull();
} );
