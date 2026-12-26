/**
 * CSS scope check of the new admin app: `node tests/js/css-scope.js`, after
 * `pnpm run build:admin`.
 *
 * Every rule of assets/dist/app.css has to sit under `.pui-root`, the app
 * root, so the stylesheet cannot restyle wp-admin around the app. Keyframes
 * and font faces have no selector to scope. The full-screen rules are the one
 * exception, and they are pinned here: exactly these selectors, each once, no
 * other. Lists what differs and exits 1 when something does.
 */

/* eslint-disable no-console -- a command line tool: printing is what it does. */

const fs = require( 'fs' );
const path = require( 'path' );
const postcss = require( 'postcss' );

const file =
  process.argv[ 2 ] || path.resolve( __dirname, '../../assets/dist/app.css' );
const root = postcss.parse( fs.readFileSync( file, 'utf8' ) );

// A selector is inside the app when one of its compounds is `.pui-root` (but
// not a longer class such as `.pui-root-dataviews`) or an `:is()` or `:where()`
// that opens with it, and what follows that compound is inside it too: a
// sibling of the app root is not.
const appRoot = /^(?::(?:is|where)\()?\.pui-root(?![\w-])/;

function isScoped( selector ) {
  const compounds = [];
  let depth = 0;
  let current = '';

  // Split on the combinators outside brackets, keeping each with what follows it.
  for ( const char of selector ) {
    if ( char === '(' || char === '[' ) {
      depth++;
    } else if ( char === ')' || char === ']' ) {
      depth--;
    }

    if ( depth === 0 && /[\s>+~]/.test( char ) ) {
      if ( current.trim() ) {
        compounds.push( current.trim() );
      }
      current = /\s/.test( char ) ? '' : char;
      continue;
    }

    current += char;
  }
  compounds.push( current.trim() );

  const at = compounds.findIndex( ( compound ) =>
    appRoot.test( compound.replace( /^[>+~]/, '' ) )
  );
  const next = compounds[ at + 1 ];

  return (
    at !== -1 &&
    ! (
      compounds[ at ].replace( /^[>+~]/, '' ).startsWith( '.' ) &&
      next &&
      /^[+~]/.test( next )
    )
  );
}

// src/admin/styles/fullscreen.css, on <body> while the app is mounted.
const FULL_SCREEN = [
  'body.wedocs-fullscreen #adminmenumain',
  'body:has(#wedocs-app) #wpfooter',
  'body.wedocs-fullscreen .wp-responsive-open #adminmenumain',
  'body.wedocs-fullscreen #wpcontent',
  // The line while the app is not there yet.
  '#wedocs-app:empty::before',
  '#wedocs-app:empty:dir(rtl)::before',
];

const outside = [];
let rules = 0;
let properties = 0;

root.walkAtRules( 'property', () => properties++ );

root.walkRules( ( rule ) => {
  if (
    rule.parent.type === 'atrule' &&
    /keyframes$/.test( rule.parent.name )
  ) {
    return;
  }

  rules++;

  for ( const selector of rule.selectors ) {
    if ( ! isScoped( selector.trim() ) ) {
      outside.push( selector.trim() );
    }
  }
} );

const unexpected = outside.filter(
  ( selector ) => ! FULL_SCREEN.includes( selector )
);
const wrongCount = FULL_SCREEN.filter(
  ( selector ) =>
    outside.filter( ( candidate ) => candidate === selector ).length !== 1
);

console.log(
  `${ path.relative( process.cwd(), file ) }: ${ rules } rules, ${
    outside.length
  } selectors outside .pui-root, ${ unexpected.length } of them not allowed`
);
unexpected.forEach( ( selector ) =>
  console.log( `  not allowed: ${ selector }` )
);
wrongCount.forEach( ( selector ) =>
  console.log( `  full-screen selector missing or repeated: ${ selector }` )
);
// `@property` has no selector: it registers a custom property for the whole
// document. Tailwind registers its own `--tw-*` names, nothing wp-admin reads.
console.log(
  `${ properties } @property registrations (document-wide by definition, all --tw-*)`
);
process.exit( unexpected.length || wrongCount.length ? 1 : 0 );
