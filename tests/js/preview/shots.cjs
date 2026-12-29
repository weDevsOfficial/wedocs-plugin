/**
 * Screenshots of the standalone preview at desktop, tablet and phone width,
 * with a check that the browser console stayed clean on every screen and that
 * no page scrolls sideways. The builds and the server come first, see
 * server.mjs:
 *
 *   node tests/js/preview/server.mjs &
 *   NODE_PATH=<a node_modules that has @playwright/test> node tests/js/preview/shots.cjs <output folder>
 *
 * Playwright is not a dependency of this plugin; NODE_PATH points at a copy.
 * Exits 1 when a screen logged an error or a warning, failed a request or
 * rendered without its heading.
 */

/* eslint-disable no-console -- a command line tool: printing is what it does. */

const fs = require( 'fs' );
const path = require( 'path' );

// eslint-disable-next-line import/no-extraneous-dependencies -- it is found through NODE_PATH, in the folder of the browser tests.
const { chromium } = require( '@playwright/test' );

const base = process.env.PREVIEW_URL || 'http://127.0.0.1:8765/';
const out = path.resolve( process.argv[ 2 ] || 'preview-shots' );

const button = ( page, name ) =>
  page.getByRole( 'button', { name, exact: true } );

// Picks the "Invoices" card up and holds it over the next column, so its old
// place and its target are both drawn.
async function lift( page ) {
  const from = await button( page, 'Invoices' ).boundingBox();
  const to = await button( page, 'Webhooks' ).boundingBox();

  await page.mouse.move( from.x + 30, from.y + 80 );
  await page.mouse.down();
  await page.mouse.move( to.x, to.y + 40, { steps: 20 } );
}

// Picks it up and leaves it half out of its place.
async function liftAtHome( page ) {
  const { x, y } = await button( page, 'Invoices' ).boundingBox();

  await page.mouse.move( x + 30, y + 80 );
  await page.mouse.down();
  await page.mouse.move( x + 80, y + 56, { steps: 8 } );
}

const openPanel = ( page ) => button( page, 'Installation' ).click();
const openMenu = ( page ) => button( page, 'Actions for Installation' ).click();
const openList = ( page ) => button( page, 'List' ).click();
const openSite = ( page ) =>
  page.getByRole( 'button', { name: 'Example Site' } ).click();

// name, query string, hash route, the heading the screen must show, what to do
// before the picture and the only width to do it at.
const screens = [
  [ 'board', '?docs=sample', '/', 'Docs' ],
  [ 'board-lifted', '?docs=sample', '/', 'Docs', liftAtHome, 'desktop' ],
  [ 'board-target', '?docs=sample', '/', 'Docs', lift, 'desktop' ],
  [ 'board-menu', '?docs=sample', '/', 'Docs', openMenu ],
  [ 'board-list', '?docs=sample', '/', 'Docs', openList ],
  [ 'board-panel', '?docs=sample', '/', 'Docs', openPanel ],
  [ 'board-extreme', '?docs=extreme', '/', 'Docs' ],
  [ 'board-loading', '?docs=loading', '/', 'Docs' ],
  [ 'board-rtl', '?docs=sample&rtl=1', '/', 'Docs' ],
  [ 'board-lifted-rtl', '?docs=sample&rtl=1', '/', 'Docs', lift, 'desktop' ],
  [ 'board-panel-rtl', '?docs=sample&rtl=1', '/', 'Docs', openPanel ],
  [ 'site-menu', '', '/dashboard', 'Dashboard', openSite, 'desktop' ],
  [ 'docs', '', '/', 'Docs' ],
  [ 'section', '', '/section/1', 'Section' ],
  [ 'dashboard', '', '/dashboard', 'Dashboard' ],
  [ 'settings', '', '/settings', 'Settings' ],
  [ 'settings-general', '', '/settings/general', 'General' ],
  [ 'settings-locked-panel', '', '/settings/assistant/ai-chat', 'A.I. Chat' ],
  [ 'faq', '', '/faq', 'FAQ' ],
  [ 'migration', '', '/migrate', 'Migration' ],
  [ 'pro-preview', '', '/changelogs', 'Changelogs' ],
  [ 'not-found', '', '/no-such-screen', 'Page not found' ],
  [ 'forbidden', '?caps=', '/', 'You do not have access to this page' ],
  [ 'with-pro', '?pro=1', '/settings/general', 'General' ],
  [ 'rtl', '?rtl=1', '/settings/general', 'General' ],
];

const widths = { desktop: 1440, tablet: 820, phone: 390 };

( async () => {
  fs.mkdirSync( out, { recursive: true } );
  const browser = await chromium.launch();
  const problems = [];
  let taken = 0;

  for ( const [ size, width ] of Object.entries( widths ) ) {
    const page = await browser.newPage( { viewport: { width, height: 1056 } } );
    let screen = '';
    const report = ( text ) =>
      problems.push( `${ screen }.${ size }: ${ text }` );

    page.on( 'console', ( message ) => {
      if ( [ 'error', 'warning' ].includes( message.type() ) ) {
        report( `console ${ message.type() }: ${ message.text() }` );
      }
    } );
    page.on( 'pageerror', ( error ) =>
      report( `page error: ${ error.message }` )
    );
    page.on( 'requestfailed', ( request ) =>
      report( `request failed: ${ request.url() }` )
    );
    page.on( 'response', ( response ) => {
      if ( response.status() >= 400 ) {
        report( `${ response.status() }: ${ response.url() }` );
      }
    } );

    for ( const [ name, query, route, heading, act, only ] of screens ) {
      if ( only && only !== size ) {
        continue;
      }

      screen = name;
      // Through a blank page: a change of hash alone would not load the app again,
      // and each screen has to start from a cold app as a reload would.
      await page.goto( 'about:blank' );
      await page.goto( `${ base }${ query }#${ route }` );

      try {
        await page
          .getByRole( 'heading', { name: heading, exact: true } )
          .first()
          .waitFor( { timeout: 10000 } );
      } catch {
        report( `heading "${ heading }" did not show` );
      }

      // Let the entrance animation finish.
      await page.waitForTimeout( 300 );

      if ( act ) {
        await act( page );
        await page.waitForTimeout( 400 );
      }

      const sideways = await page.evaluate(
        () =>
          document.documentElement.scrollWidth -
          document.documentElement.clientWidth
      );

      if ( sideways > 0 ) {
        report( `the page scrolls ${ sideways }px sideways` );
      }

      await page.screenshot( {
        path: path.join( out, `${ name }.${ size }.png` ),
      } );
      taken++;
      await page.mouse.up();
    }

    // The navigation sheet. Once more in RTL, where it sits on the other side.
    for ( const [ name, query ] of size === 'phone'
      ? [
          [ 'navigation', '' ],
          [ 'navigation-rtl', '?rtl=1' ],
        ]
      : [] ) {
      screen = name;
      await page.goto( 'about:blank' );
      await page.goto( `${ base }${ query }#/dashboard` );
      await page.getByRole( 'button', { name: 'Open navigation' } ).click();
      await page.waitForTimeout( 500 );
      await page.screenshot( {
        path: path.join( out, `${ name }.${ size }.png` ),
      } );
      taken++;
    }

    await page.close();
  }

  await browser.close();

  console.log( `${ taken } screenshots in ${ out }` );
  problems.forEach( ( problem ) => console.log( `  ${ problem }` ) );
  console.log(
    problems.length
      ? `${ problems.length } problems`
      : 'console clean on every screen'
  );
  process.exit( problems.length ? 1 : 0 );
} )();
