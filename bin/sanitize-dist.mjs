/**
 * Last step of `pnpm run build`: no compiled file may load a script, style,
 * font or image from another server. wordpress.org refuses such a plugin.
 *
 * Known image addresses of the bundled packages are replaced. Any other remote
 * file fails the build, so a package update cannot bring one in unseen. Links
 * and XML namespaces load nothing and stay as they are.
 */
import fs from 'node:fs';
import path from 'node:path';

const DIST = path.join( import.meta.dirname, '../assets/dist' );

// The Google logo in a demo field of @wedevs/plugin-ui that weDocs never shows.
const REPLACED = /https:\/\/upload\.wikimedia\.org\/[^"'`\\)\s]+/g;

// 1x1 transparent GIF.
const BLANK =
  'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';

// Loaded on purpose, in every release so far.
const ALLOWED = [
  // The introduction video, played in a frame.
  'https://www.youtube-nocookie.com/embed/',
  // What changed in weDocs, a page in a frame. Only after a click on "What's new".
  'https://headway-widget.net/widgets/',
];

const REMOTE_FILES = [
  // An address of a file that a page can load.
  /["'`(](?<url>(?:https?:)?\/\/[^\s"'`()<>\\]+\.(?:css|m?js|png|jpe?g|gif|svg|webp|avif|ico|woff2?|ttf|otf|eot)(?=["'`)?#\\]))/gi,
  // The same without a file extension, where it is loaded.
  /(?:\bsrc\s*[:=]\s*["'`]|url\(\s*["'`]?|@import\s+["'])(?<url>(?:https?:)?\/\/[^\s"'`()<>\\]+)/g,
];

let failed = false;

for ( const name of fs.readdirSync( DIST, { recursive: true } ) ) {
  if ( ! /\.(js|css)$/.test( name ) ) {
    continue;
  }

  const file = path.join( DIST, name );
  const before = fs.readFileSync( file, 'utf8' );
  const after = before.replace( REPLACED, BLANK );

  if ( after !== before ) {
    fs.writeFileSync( file, after );
    process.stdout.write( `sanitize-dist: replaced a remote image in ${ name }\n` );
  }

  const urls = REMOTE_FILES.flatMap( ( pattern ) =>
    [ ...after.matchAll( pattern ) ].map( ( match ) => match.groups.url )
  );

  for ( const url of new Set( urls ) ) {
    if ( ! ALLOWED.some( ( allowed ) => url.startsWith( allowed ) ) ) {
      process.stderr.write( `sanitize-dist: ${ name } loads ${ url }\n` );
      failed = true;
    }
  }
}

if ( failed ) {
  process.stderr.write(
    'Ship the file with the plugin, or add its address to bin/sanitize-dist.mjs.\n'
  );
  process.exitCode = 1;
}
