/**
 * Writes the icons a doc can have: from Lucide to includes/Frontend/icon-list.php,
 * and the same ones from Hugeicons to includes/Frontend/icon-list-hugeicons.php.
 * Run it after a change of the lists below:
 *
 *   npm pack @hugeicons/core-free-icons && tar xzf hugeicons-*.tgz
 *   node bin/build-icons.mjs package
 *
 * That package is 88 MB, so it is not among the dependencies.
 *
 * An icon that is gone from here disappears from the docs that use it, so add
 * and do not remove.
 */
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import path from 'node:path';

const root = path.join( import.meta.dirname, '..' );
const lucide = path.dirname(
  createRequire( path.join( root, 'package.json' ) ).resolve(
    'lucide-react/package.json'
  )
);
const { version } = JSON.parse(
  readFileSync( path.join( lucide, 'package.json' ), 'utf8' )
);

// The words of a group find its icons, too.
const GROUPS = {
  'start guide begin':
    'rocket book-open book graduation-cap lightbulb map compass flag play circle-play sparkles star footprints signpost',
  'file page text write':
    'file-text file files folder folder-open notebook newspaper clipboard-list list-checks list pencil pen-line bookmark archive paperclip quote type image',
  'money payment billing price':
    'credit-card receipt-text wallet banknote coins piggy-bank badge-percent percent tag tags hand-coins landmark calculator gem',
  'shop order product delivery':
    'shopping-cart shopping-bag store package package-open boxes truck gift ticket barcode undo-2 repeat',
  'people user team account':
    'user users user-plus user-cog circle-user contact handshake heart baby id-card building briefcase',
  'message mail contact support help':
    'message-circle messages-square mail inbox send phone headphones life-buoy circle-question-mark megaphone bell at-sign',
  'security lock privacy access':
    'lock lock-open key shield shield-check fingerprint-pattern eye eye-off scan-face siren',
  'settings tools setup repair':
    'settings settings-2 sliders-horizontal wrench hammer cog plug puzzle toggle-right bug',
  'code developer api server':
    'code code-xml terminal webhook braces database server cpu cloud cloud-upload git-branch package-check container bot workflow',
  'chart report number data':
    'chart-column chart-line chart-pie trending-up gauge activity target table funnel sigma',
  'design media screen':
    'palette brush layers layout-dashboard layout-grid layout-template monitor smartphone tablet laptop camera video mic printer',
  'time date calendar':
    'calendar calendar-days clock timer hourglass alarm-clock',
  'web link search place':
    'globe link search map-pin navigation house earth wifi languages share-2 download upload',
  'health science nature food':
    'heart-pulse stethoscope pill flask-conical atom leaf sprout sun moon droplet flame snowflake coffee utensils',
  'travel sport hobby':
    'plane car train-front ship bed trophy medal dumbbell gamepad-2 motorbike',
  'rule legal finish check':
    'scale gavel stamp check circle-check badge-check triangle-exclamation-point award info zap refresh-cw trash crown infinity',
};

// Names of Hugeicons that do not follow from those of Lucide.
const HUGEICONS = {
  'circle-play': 'PlayCircle',
  'clipboard-list': 'TaskDaily01',
  'undo-2': 'Undo02',
  'circle-user': 'UserCircle',
  'life-buoy': 'Lifebuoy',
  'settings-2': 'Settings02',
  'chart-pie': 'PieChart',
  'share-2': 'Share01',
  'gamepad-2': 'GameController01',
  'triangle-exclamation-point': 'Alert02',
};

const [ , , folder ] = process.argv;

if ( ! folder ) {
  throw new Error( 'Name the folder of @hugeicons/core-free-icons.' );
}

const hugeicons = path.resolve( folder );

const php = ( value ) => `'${ String( value ).replace( /[\\']/g, '\\$&' ) }'`;
const load = ( file ) => import( file ).catch( () => ( {} ) );

// The colour and the line are those of the page: only the shape counts.
const SHAPE = [
  'd',
  'fill',
  'x',
  'y',
  'width',
  'height',
  'cx',
  'cy',
  'r',
  'rx',
  'ry',
  'x1',
  'y1',
  'x2',
  'y2',
  'points',
  'transform',
];
const shapesOf = ( node ) =>
  `[ ${ node
    .map( ( [ tag, attributes ] ) => {
      const list = Object.entries( attributes )
        .filter( ( [ attribute ] ) => SHAPE.includes( attribute ) )
        .map(
          ( [ attribute, value ] ) =>
            `${ php( attribute ) } => ${ php( value ) }`
        );

      return `[ ${ php( tag ) }, [ ${ list.join( ', ' ) } ] ]`;
    } )
    .join( ', ' ) } ]`;

const loadHugeicon = async ( name ) => {
  const pascal = name.replace( /(?:^|-)(\w)/g, ( _, letter ) =>
    letter.toUpperCase()
  );

  for ( const known of [
    HUGEICONS[ name ],
    pascal,
    `${ pascal }01`,
    `${ pascal }1`,
  ] ) {
    const { default: node } = known
      ? await load( path.join( hugeicons, `dist/esm/${ known }Icon.js` ) )
      : {};

    if ( node ) {
      // At the size of an icon the third decimal cannot be seen.
      return node.map( ( [ tag, { d, ...attributes } ] ) => [
        tag,
        d
          ? {
              d: d.replace( /\d+\.\d{3,}/g, ( long ) =>
                String( +( +long ).toFixed( 2 ) )
              ),
              ...attributes,
            }
          : attributes,
      ] );
    }
  }

  return undefined;
};

const rows = [];
const hugeRows = [];
const seen = new Set();
const missing = [];

for ( const [ words, names ] of Object.entries( GROUPS ) ) {
  for ( const name of names.split( ' ' ) ) {
    const node = (
      await load( path.join( lucide, 'dist/esm/icons', `${ name }.mjs` ) )
    ).__iconData?.node;
    const huge = await loadHugeicon( name );

    if ( ! node || ! huge || seen.has( name ) ) {
      missing.push( name );
      continue;
    }

    seen.add( name );
    rows.push(
      `    ${ php( name ) } => [ ${ php( words ) }, ${ shapesOf( node ) } ],`
    );
    hugeRows.push( `    ${ php( name ) } => ${ shapesOf( huge ) },` );
  }
}

if ( missing.length ) {
  throw new Error( `No icon, or twice: ${ missing.join( ' ' ) }` );
}

writeFileSync(
  path.join( root, 'includes/Frontend/icon-list.php' ),
  `<?php
/**
 * The icons a doc can have: words that find it, and its shapes. Written by
 * bin/build-icons.mjs, do not edit.
 *
 * Lucide ${ version }, https://lucide.dev, ISC License, Copyright (c) Lucide
 * Contributors. Some icons come from Feather, MIT License, Copyright (c)
 * 2013-present Cole Bemis.
 *
 * @package WeDocs
 */

defined( 'ABSPATH' ) || exit;

return [
${ rows.join( '\n' ) }
];
`
);

const { version: hugeVersion } = JSON.parse(
  readFileSync( path.join( hugeicons, 'package.json' ), 'utf8' )
);

writeFileSync(
  path.join( root, 'includes/Frontend/icon-list-hugeicons.php' ),
  `<?php
/**
 * The shapes of the icons in icon-list.php as Hugeicons draws them. Written by
 * bin/build-icons.mjs, do not edit.
 *
 * Hugeicons ${ hugeVersion }, the free set, https://hugeicons.com, MIT License,
 * Copyright (c) 2025 Hugeicons.
 *
 * @package WeDocs
 */

defined( 'ABSPATH' ) || exit;

return [
${ hugeRows.join( '\n' ) }
];
`
);
process.stdout.write( `${ rows.length } icons\n` );
