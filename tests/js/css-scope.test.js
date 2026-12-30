/** The scope check lets the full-screen selectors through, and nothing beside them. */

const { spawnSync } = require( 'child_process' );
const fs = require( 'fs' );
const os = require( 'os' );
const path = require( 'path' );

const FULL_SCREEN = `body:has(#wedocs-app) #wpfooter { display: none }
#wedocs-app:empty::before { content: "" }
#wedocs-app:empty:dir(rtl)::before { transform-origin: right }`;

function check( css ) {
  const file = path.join(
    fs.mkdtempSync( path.join( os.tmpdir(), 'css-scope-' ) ),
    'app.css'
  );
  fs.writeFileSync( file, css );
  const { status, stdout } = spawnSync(
    process.execPath,
    [ path.join( __dirname, 'css-scope.js' ), file ],
    { encoding: 'utf8' }
  );
  fs.rmSync( path.dirname( file ), { recursive: true } );

  return { status, stdout };
}

test( 'the app root and the full-screen rules pass', () => {
  expect(
    check( `.pui-root .p-4 { padding: 1rem }${ FULL_SCREEN }` ).status
  ).toBe( 0 );
} );

test.each( [
  '#wpcontent',
  'body:has(#wedocs-app) #wpadminbar',
  'body.wedocs-fullscreen #adminmenumain',
  '.pui-root + #wpfooter',
] )( '%s does not', ( selector ) => {
  const { status, stdout } = check(
    `${ FULL_SCREEN } ${ selector } { color: red }`
  );

  expect( status ).toBe( 1 );
  expect( stdout ).toContain( `not allowed: ${ selector }` );
} );

test( 'a build that lost the full-screen rules does not pass', () => {
  expect( check( '.pui-root a { color: red }' ).status ).toBe( 1 );
} );
