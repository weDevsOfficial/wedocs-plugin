/**
 * Rules of the source, checked by reading it:
 *
 *  1. Every filter and action name lives in `shared/filters/index.ts`. A
 *     string literal passed to a hooks function anywhere else fails.
 *  2. No component calls REST. Only `shared/utils/request.ts` may touch
 *     `apiFetch` or `fetch`.
 *  3. The default colours of the site are in two stylesheets only.
 *  4. Two counters beside each other are no keys for React.
 *  5. The layers point one way: a screen uses the shared parts and the stores,
 *     and these know no screen.
 */

import fs from 'fs';
import path from 'path';

const root = path.resolve( __dirname, '../../src/admin' );

function sourceFiles( dir: string ): string[] {
  return fs.readdirSync( dir, { withFileTypes: true } ).flatMap( ( entry ) => {
    const file = path.join( dir, entry.name );

    if ( entry.isDirectory() ) {
      return sourceFiles( file );
    }

    return /\.tsx?$/.test( entry.name ) ? [ file ] : [];
  } );
}

// `file: text` for every place in the given files that matches. The whole
// file is searched at once, so a call broken over two lines is still found.
function matches( files: string[], pattern: RegExp ): string[] {
  return files.flatMap( ( file ) =>
    [ ...fs.readFileSync( file, 'utf8' ).matchAll( pattern ) ].map(
      ( match ) => `${ path.relative( root, file ) }: ${ match[ 0 ] }`
    )
  );
}

const files = sourceFiles( root );

test( 'the app has source files to check', () => {
  expect( files.length ).toBeGreaterThan( 20 );
} );

test( 'no hook name is written as a string literal outside shared/filters', () => {
  const others = files.filter(
    ( file ) =>
      path.relative( root, file ) !==
      path.join( 'shared', 'filters', 'index.ts' )
  );
  const hookCall =
    /\b(applyFilters|applyFiltersAsync|addFilter|removeFilter|hasFilter|didFilter|doAction|doActionAsync|addAction|removeAction|hasAction|didAction)\(\s*['"`]/g;

  expect( matches( others, hookCall ) ).toEqual( [] );
} );

test( 'no component calls REST itself', () => {
  const components = files.filter( ( file ) => file.endsWith( '.tsx' ) );

  expect( matches( components, /apiFetch|fetch\(/g ) ).toEqual( [] );
} );

test( 'only the request layer imports @wordpress/api-fetch', () => {
  const others = files.filter(
    ( file ) =>
      path.relative( root, file ) !==
      path.join( 'shared', 'utils', 'request.ts' )
  );

  expect( matches( others, /@wordpress\/api-fetch/g ) ).toEqual( [] );
} );

test( 'only the two stylesheets with the picked colours after them have the default ones', () => {
  const styles = path.resolve( root, '../frontend/styles' );
  const withColors = fs
    .readdirSync( styles, { recursive: true, encoding: 'utf8' } )
    .filter(
      ( name ) =>
        name.endsWith( '.css' ) &&
        /@import '.*colors\.css'/.test(
          fs.readFileSync( path.join( styles, name ), 'utf8' )
        )
    );

  // Any other one loads later and would undo the pick.
  expect( withColors.sort() ).toEqual( [ 'single-doc.css', 'site.css' ] );
  expect(
    fs.readFileSync( path.join( styles, 'tokens.css' ), 'utf8' )
  ).not.toMatch( /--wedocs-fe-primary:/ );
} );

test( 'a key that is only a counter has a word with it', () => {
  // The page of a list and the dialog beside it both count from 1. With the
  // same key, React left the old page standing above the new one.
  expect( matches( files, /key=\{ (?!field\.)\w+\.(?:key|page) \}/g ) ).toEqual(
    []
  );
} );

// Screens that show a part of another one: what weDocs Pro would add there.
const BETWEEN_SCREENS = [
  'dashboard > pro-preview',
  'pro-preview > settings',
  'settings > pro-preview',
];

test( 'the layers of the app point one way', () => {
  const wrong = files.flatMap( ( file ) => {
    const place = path.relative( root, file );
    const [ layer, screen ] = place.split( path.sep );

    return [
      ...fs
        .readFileSync( file, 'utf8' )
        .matchAll(
          /^(?:import|export)(?! type)[^;'"]*from ['"]([^'"]+)['"]/gm
        ),
    ].flatMap( ( [ , from = '' ] ) => {
      const [ target, other ] = (
        from.startsWith( '.' )
          ? path.relative( root, path.resolve( path.dirname( file ), from ) )
          : from.replace( /^@\//, '' )
      ).split( /[\\/]/ );
      const isWrong =
        layer === 'features'
          ? target === 'app' ||
            ( target === 'features' &&
              other !== screen &&
              ! BETWEEN_SCREENS.includes( `${ screen } > ${ other }` ) )
          : // What every screen is made of, and the data, know no screen.
            [ 'shared', 'stores' ].includes( layer! ) &&
            [ 'features', 'app' ].includes( target! );

      return isWrong ? [ `${ place } takes ${ from }` ] : [];
    } );
  } );

  expect( wrong ).toEqual( [] );
} );
