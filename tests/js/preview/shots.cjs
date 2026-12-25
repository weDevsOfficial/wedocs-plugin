/**
 * Screenshots of the standalone preview at desktop and phone width, with a
 * check that the browser console stayed clean on every screen:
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
// eslint-disable-next-line import/no-extraneous-dependencies -- not a dependency of this plugin, see above.
const { chromium } = require( '@playwright/test' );

const base = process.env.PREVIEW_URL || 'http://127.0.0.1:8765/';
const out = path.resolve( process.argv[ 2 ] || 'preview-shots' );

// name, query string, hash route, the heading the screen must show.
const screens = [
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

const widths = { desktop: 1440, phone: 390 };

( async () => {
  fs.mkdirSync( out, { recursive: true } );
  const browser = await chromium.launch();
  const problems = [];

  for ( const [ size, width ] of Object.entries( widths ) ) {
    const page = await browser.newPage( { viewport: { width, height: 900 } } );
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

    for ( const [ name, query, route, heading ] of screens ) {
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
      await page.waitForTimeout( 400 );
      await page.screenshot( {
        path: path.join( out, `${ name }.${ size }.png` ),
        fullPage: true,
      } );
    }

    // The navigation toggle: folds the sidebar to its icons on desktop, opens
    // it as a sheet on a phone. Once more in RTL, where it sits on the other side.
    for ( const [ name, query ] of [
      [ 'navigation-toggled', '' ],
      [ 'navigation-toggled-rtl', '?rtl=1' ],
    ] ) {
      screen = name;
      await page.goto( 'about:blank' );
      await page.goto( `${ base }${ query }#/dashboard` );
      await page.getByRole( 'button', { name: 'Toggle navigation' } ).click();
      await page.waitForTimeout( 500 );
      await page.screenshot( {
        path: path.join( out, `${ name }.${ size }.png` ),
      } );
    }

    await page.close();
  }

  await browser.close();

  console.log( `${ ( screens.length + 2 ) * 2 } screenshots in ${ out }` );
  problems.forEach( ( problem ) => console.log( `  ${ problem }` ) );
  console.log(
    problems.length
      ? `${ problems.length } problems`
      : 'console clean on every screen'
  );
  process.exit( problems.length ? 1 : 0 );
} )();
