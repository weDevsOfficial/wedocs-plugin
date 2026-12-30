/**
 * Serves the standalone preview of the new admin app (src/admin/preview.html):
 *
 *   pnpm run build:admin
 *   node tests/js/preview/server.mjs        # http://127.0.0.1:8765/
 *
 * The build leaves React and the @wordpress packages to WordPress, so the
 * page loads them from a WordPress install: the one this plugin sits in, or
 * the folder in WP_ROOT. Their order comes from WordPress's own package list.
 *
 * Query args change the boot fixture: `?pro=1`, `?rtl=1`, `?caps=` (a comma
 * list; empty is a user with no weDocs capability).
 *
 * `?docs=sample` shows the Docs screen with the docs of tests/js/fixtures,
 * `?docs=extreme` with long and lopsided ones, `?docs=loading` while they load.
 * That needs one more build, which writes outside assets/dist:
 *
 *   pnpm exec wp-scripts build --config tests/js/preview/webpack.config.js
 */

/* eslint-disable no-console -- a command line tool: printing is what it does. */

import { createReadStream, existsSync, readFileSync, statSync } from 'node:fs';
import { createServer } from 'node:http';
import { extname, join, resolve, sep } from 'node:path';

const plugin = resolve( import.meta.dirname, '../../..' );
const wp = resolve( process.env.WP_ROOT || join( plugin, '../../..' ) );
const port = Number( process.env.PORT || 8765 );

// The only folders the server reads from. Nothing else of the site is served.
const folders = {
  '/assets/': join( plugin, 'assets' ),
  '/wp-includes/': join( wp, 'wp-includes' ),
  '/wp-admin/css/': join( wp, 'wp-admin/css' ),
  '/preview/': join( plugin, 'node_modules/.cache/wedocs-preview' ),
};

const types = {
  '.css': 'text/css',
  '.js': 'text/javascript',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.woff2': 'font/woff2',
};

// Scripts WordPress registers by hand, outside its package list.
const vendor = {
  react: [],
  'react-dom': [ 'react' ],
  'react-jsx-runtime': [ 'react' ],
  moment: [],
  lodash: [],
};

/** Handle => dependencies, from wp-includes/assets/script-loader-packages.php. */
function packages() {
  const php = readFileSync(
    join( wp, 'wp-includes/assets/script-loader-packages.php' ),
    'utf8'
  );
  const list = { ...vendor };

  for ( const [ , name, deps ] of php.matchAll(
    /'([\w-]+)\.js' => array\(\s*'dependencies' => array\(([^)]*)\)/g
  ) ) {
    list[ `wp-${ name }` ] = [ ...deps.matchAll( /'([\w-]+)'/g ) ].map(
      ( match ) => match[ 1 ]
    );
  }

  return list;
}

/**
 * The script tags of the app's dependencies, each after what it depends on.
 *
 * @param {boolean} withDocs Whether the sample docs are asked for.
 */
function scripts( withDocs ) {
  const list = packages();
  const asset = readFileSync(
    join( plugin, 'assets/dist/app.asset.php' ),
    'utf8'
  );
  const wanted = [ ...asset.matchAll( /'([\w-]+)'(?=[,\s)]*)/g ) ]
    .map( ( match ) => match[ 1 ] )
    .filter( ( handle ) => handle in list );
  const order = [];

  const add = ( handle ) => {
    if ( order.includes( handle ) || ! ( handle in list ) ) {
      return;
    }
    list[ handle ].forEach( add );
    order.push( handle );
  };
  wanted.forEach( add );

  const tags = order.map( ( handle ) => {
    const file =
      handle in vendor ? `vendor/${ handle }` : handle.replace( /^wp-/, '' );
    // WordPress prints the same line after lodash, to free the `_` global.
    const after =
      handle === 'lodash'
        ? '<script>window.lodash = _.noConflict();</script>'
        : '';

    return `<script src="/wp-includes/js/dist/${ file }.js"></script>${ after }`;
  } );

  return [
    ...tags,
    '<script src="/assets/dist/vendor.js"></script>',
    '<script src="/assets/dist/app.js"></script>',
    ...( withDocs ? [ '<script src="/preview/board.js"></script>' ] : [] ),
  ].join( '\n\t' );
}

function page( query ) {
  const boot = JSON.parse(
    readFileSync( join( plugin, 'tests/js/fixtures/boot.json' ), 'utf8' )
  );
  const rtl = query.get( 'rtl' ) === '1';

  boot.isPro = query.get( 'pro' ) === '1';
  boot.isRtl = rtl;
  boot.urls.assets = '/assets';
  if ( query.has( 'caps' ) ) {
    boot.user.caps = query.get( 'caps' ).split( ',' ).filter( Boolean );
  }

  const slots = {
    dir: rtl ? 'rtl' : 'ltr',
    rtl: rtl ? '-rtl' : '',
    // `<` escaped, so a value can never close the script element.
    boot: JSON.stringify( boot ).replace( /</g, '\\u003c' ),
    scripts: scripts( query.has( 'docs' ) ),
  };

  return readFileSync(
    join( plugin, 'src/admin/preview.html' ),
    'utf8'
  ).replace( /\{\{(\w+)\}\}/g, ( _, name ) => slots[ name ] );
}

if ( ! existsSync( join( wp, 'wp-includes/js/dist' ) ) ) {
  console.error(
    `No WordPress at ${ wp }. Set WP_ROOT to a WordPress folder.`
  );
  process.exit( 1 );
}

if ( ! existsSync( join( plugin, 'assets/dist/app.js' ) ) ) {
  console.error(
    'assets/dist/app.js is missing. Run `pnpm run build:admin` first.'
  );
  process.exit( 1 );
}

createServer( ( request, response ) => {
  const url = new URL( request.url, 'http://localhost' );

  if ( url.pathname === '/' ) {
    response.writeHead( 200, { 'Content-Type': 'text/html; charset=utf-8' } );
    response.end( page( url.searchParams ) );
    return;
  }

  const prefix = Object.keys( folders ).find( ( candidate ) =>
    url.pathname.startsWith( candidate )
  );
  const file =
    prefix &&
    resolve(
      folders[ prefix ],
      decodeURIComponent( url.pathname.slice( prefix.length ) )
    );

  // `resolve` has folded any `..`, so a path that left its folder no longer starts with it.
  if (
    ! file ||
    ! file.startsWith( folders[ prefix ] + sep ) ||
    ! existsSync( file ) ||
    ! statSync( file ).isFile()
  ) {
    response.writeHead( 404 );
    response.end( 'Not found' );
    return;
  }

  response.writeHead( 200, {
    'Content-Type': types[ extname( file ) ] ?? 'application/octet-stream',
  } );
  createReadStream( file ).pipe( response );
} ).listen( port, '127.0.0.1', () =>
  console.log( `weDocs admin app preview: http://127.0.0.1:${ port }/` )
);
