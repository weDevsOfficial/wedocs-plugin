/**
 * Measures the look of the preview against docs/openspec/architecture-revamp/design-admin.md:
 * the font, the tokens as computed colours, the contrast of every text on what
 * is behind it, the focus ring of every control, dragging and reduced motion. Run it as
 * shots.cjs, with the same server and NODE_PATH. Exits 1 when one is off.
 */

/* global getComputedStyle, NodeFilter -- in the functions that run in the page. */
/* eslint-disable no-console, @wordpress/no-global-active-element -- a command line tool: it prints, and it follows the focus through the whole page. */

// eslint-disable-next-line import/no-extraneous-dependencies -- it is found through NODE_PATH, in the folder of the browser tests.
const { chromium } = require( '@playwright/test' );

const base = process.env.PREVIEW_URL || 'http://127.0.0.1:8765/';
let failed = 0;

function check( ok, text ) {
  failed += ok ? 0 : 1;
  console.log( `${ ok ? 'ok  ' : 'FAIL' } ${ text }` );
}

// Runs in the page: every visible text with its colour, what is behind it and
// the ratio between the two, one row per combination.
function contrasts() {
  const canvas = document.createElement( 'canvas' ).getContext( '2d', {
    willReadFrequently: true,
  } );
  // Any CSS colour as [ r, g, b, a ], through the browser's own parser.
  const rgba = ( colour ) => {
    canvas.clearRect( 0, 0, 1, 1 );
    canvas.fillStyle = colour;
    canvas.fillRect( 0, 0, 1, 1 );
    const [ r, g, b, a ] = canvas.getImageData( 0, 0, 1, 1 ).data;
    return [ r, g, b, a / 255 ];
  };
  const over = ( [ r, g, b, a ], back ) =>
    [ r, g, b ].map( ( value, i ) => value * a + back[ i ] * ( 1 - a ) );
  const luminance = ( colour ) => {
    const [ r, g, b ] = colour.map( ( value ) => {
      const part = value / 255;
      return part <= 0.04045
        ? part / 12.92
        : ( ( part + 0.055 ) / 1.055 ) ** 2.4;
    } );
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
  };
  const behind = ( element ) => {
    const layers = [];
    for ( let node = element; node; node = node.parentElement ) {
      const colour = rgba( getComputedStyle( node ).backgroundColor );
      layers.unshift( colour );
      if ( colour[ 3 ] === 1 ) {
        break;
      }
    }
    return layers.reduce(
      ( back, layer ) => over( layer, back ),
      [ 255, 255, 255 ]
    );
  };
  const hex = ( colour ) =>
    `#${ colour
      .map( ( value ) => Math.round( value ).toString( 16 ).padStart( 2, '0' ) )
      .join( '' ) }`;
  const rows = {};
  const add = ( element, text, colour ) => {
    const back = behind( element );
    const front = over( rgba( colour ), back );
    const [ light, dark ] = [ luminance( front ), luminance( back ) ].sort(
      ( a, b ) => b - a
    );
    const key = `${ hex( front ) } on ${ hex( back ) }`;
    rows[ key ] ??= {
      ratio: ( light + 0.05 ) / ( dark + 0.05 ),
      text: text.trim().slice( 0, 32 ),
    };
  };

  const walker = document.createTreeWalker(
    document.body,
    NodeFilter.SHOW_TEXT
  );
  while ( walker.nextNode() ) {
    const element = walker.currentNode.parentElement;
    const box = element.getBoundingClientRect();
    if (
      walker.currentNode.data.trim() &&
      element.closest( '.pui-root' ) &&
      ! element.closest(
        'script, style, .sr-only, [disabled], [data-disabled]'
      ) &&
      box.width > 1 &&
      element.checkVisibility( {
        opacityProperty: true,
        visibilityProperty: true,
      } )
    ) {
      add(
        element,
        walker.currentNode.data,
        getComputedStyle( element ).color
      );
    }
  }
  document
    .querySelectorAll( '.pui-root input[placeholder]' )
    .forEach( ( input ) =>
      add(
        input,
        `placeholder ${ input.placeholder }`,
        getComputedStyle( input, '::placeholder' ).color
      )
    );

  return rows;
}

( async () => {
  const browser = await chromium.launch();
  const open = async ( url, options = {} ) => {
    const page = await browser.newPage( {
      viewport: { width: 1440, height: 1056 },
      ...options,
    } );
    page.requests = [];
    page.on( 'request', ( request ) => page.requests.push( request.url() ) );
    await page.goto( base + url );
    await page.locator( 'h1, h2' ).first().waitFor();
    await page.waitForTimeout( 400 );
    return page;
  };
  const style = ( locator, property ) =>
    locator
      .first()
      .evaluate(
        ( element, name ) => getComputedStyle( element )[ name ],
        property
      );

  const page = await open( '?docs=sample#/' );
  const button = ( name ) => page.getByRole( 'button', { name, exact: true } );

  console.log( '\nFont' );
  const faces = await page.evaluate( () => ( {
    check: document.fonts.check( '600 16px "Plus Jakarta Sans"' ),
    loaded: [ ...document.fonts ].filter(
      ( { family, status } ) =>
        family.includes( 'Plus Jakarta Sans' ) && status === 'loaded'
    ).length,
  } ) );
  check(
    faces.check && faces.loaded === 1,
    `font loaded: ${ JSON.stringify( faces ) }`
  );
  for ( const [ name, locator ] of [
    [ 'title', page.locator( 'h1' ) ],
    [ 'menu entry', page.locator( 'nav a' ) ],
    [ 'card', page.locator( 'main li h3' ) ],
    [ 'input', page.locator( 'input[type=search]' ) ],
    [ 'button', button( 'Filter' ) ],
  ] ) {
    const family = await style( locator, 'fontFamily' );
    check(
      family.startsWith( '"Plus Jakarta Sans"' ),
      `${ name }: ${ family.split( ',' )[ 0 ] } ${ await style(
        locator,
        'fontSize'
      ) } ${ await style( locator, 'fontWeight' ) }`
    );
  }
  const fonts = page.requests.filter( ( url ) => url.includes( '.woff2' ) );
  check(
    fonts.length === 1 && fonts[ 0 ].includes( '/assets/dist/fonts/' ),
    `font files loaded: ${ fonts.join( ', ' ) }`
  );
  const remote = page.requests.filter(
    ( url ) => ! url.startsWith( base ) && ! url.startsWith( 'data:' )
  );
  check( remote.length === 0, `requests to another host: ${ remote.length }` );

  console.log( '\nTokens' );
  for ( const [ name, locator, property, wanted ] of [
    [
      'outline primary button, text',
      page.getByRole( 'link', { name: 'New doc' } ),
      'color',
      'rgb(65, 61, 250)',
    ],
    [
      'outline primary button, border',
      page.getByRole( 'link', { name: 'New doc' } ),
      'borderTopColor',
      'rgb(65, 61, 250)',
    ],
    [
      'frame',
      page.locator( '[data-slot=layout]' ),
      'backgroundColor',
      'rgb(17, 17, 17)',
    ],
    [
      'open menu entry',
      page.locator( 'nav [aria-current=page]' ),
      'backgroundColor',
      'rgb(40, 39, 39)',
    ],
    [ 'page', page.locator( 'main' ), 'backgroundColor', 'rgb(246, 247, 248)' ],
    [ 'panel corner', page.locator( 'main' ), 'borderTopLeftRadius', '24px' ],
    [
      'card corner',
      page.locator( 'main li .shadow-card' ),
      'borderTopLeftRadius',
      '12px',
    ],
    [
      'button corner',
      page.getByRole( 'link', { name: 'New doc' } ),
      'borderTopLeftRadius',
      '12px',
    ],
    [
      'search corner',
      page.locator( '[data-slot=input-group]' ),
      'borderTopLeftRadius',
      '12px',
    ],
  ] ) {
    const value = await style( locator, property );
    check( value === wanted, `${ name }: ${ value }` );
  }

  console.log( '\nContrast' );
  const all = await page.evaluate( contrasts );
  const collect = async ( from ) =>
    Object.entries( await from.evaluate( contrasts ) ).forEach(
      ( [ key, row ] ) => ( all[ key ] ??= row )
    );
  await button( 'Actions for Invoices' ).click();
  await page.waitForTimeout( 300 );
  await collect( page );
  await page.keyboard.press( 'Escape' );
  await page.waitForTimeout( 300 );
  const card = await button( 'Invoices' ).boundingBox();
  await page.mouse.move( card.x + 30, card.y + 80 );
  await page.mouse.down();
  await page.mouse.move( card.x + 400, card.y + 80, { steps: 20 } );
  await page.waitForTimeout( 300 );
  await collect( page );
  await page.keyboard.press( 'Escape' );
  await page.mouse.up();
  await button( 'List' ).click();
  await collect( page );
  await button( 'Installation' ).click();
  await page.waitForTimeout( 400 );
  await collect( page );
  for ( const url of [
    '#/',
    '#/section/1',
    '#/dashboard',
    '#/settings/general',
    '#/settings/assistant/ai-chat',
    '#/faq',
    '#/migrate',
    '#/changelogs',
    '#/no-such-screen',
    '?caps=#/',
    '?docs=extreme#/',
  ] ) {
    const other = await open( url );
    await collect( other );
    await other.close();
  }
  Object.entries( all )
    .sort( ( [ , a ], [ , b ] ) => a.ratio - b.ratio )
    .forEach( ( [ key, { ratio, text } ] ) =>
      check(
        ratio >= 4.5,
        `${ ratio.toFixed( 2 ).padStart( 5 ) }  ${ key }  "${ text }"`
      )
    );

  console.log( '\nKeyboard' );
  for ( const url of [ '?docs=sample#/', '#/settings/general' ] ) {
    const keys = await open( url );
    const missing = [];
    let stops = 0;
    for ( ; stops < 200; stops++ ) {
      await keys.keyboard.press( 'Tab' );
      await keys.waitForTimeout( 170 );
      const stop = await keys.evaluate( () => {
        const element = document.activeElement;
        if ( element === document.body ) {
          return null;
        }
        // The ring may be drawn by the control, by its ::after or by the group around it.
        const styles = [
          getComputedStyle( element ),
          getComputedStyle( element, '::after' ),
          getComputedStyle(
            element.closest( '[data-slot=input-group]' ) ?? element
          ),
        ];
        const ring = styles.some(
          ( { boxShadow, outlineStyle, outlineWidth, outlineColor } ) =>
            / [1-9]\d*(\.\d+)?px(,|$)/.test( boxShadow ) &&
            /0px 0px 0px [1-9]/.test( boxShadow )
              ? true
              : outlineStyle !== 'none' &&
                parseFloat( outlineWidth ) > 0 &&
                ! /, 0\)$/.test( outlineColor )
        );
        return {
          name: (
            element.getAttribute( 'aria-label' ) || element.textContent
          ).slice( 0, 40 ),
          ring: ring && getComputedStyle( element ).opacity === '1',
        };
      } );
      if ( ! stop ) {
        break;
      }
      if ( ! stop.ring ) {
        missing.push( stop.name || '(no name)' );
      }
    }
    check(
      missing.length === 0 && stops > 10,
      `${ url }: ${ stops } stops, without a visible focus or a name: ${
        missing.length
      } ${ missing.join( ', ' ) }`
    );
    await keys.close();
  }

  console.log( '\nDragging' );
  for ( const [ url, title, onto, wanted ] of [
    [
      '?docs=sample#/',
      'Invoices',
      { name: 'Webhooks' },
      'Invoices was moved to position 2 of 4 in Developer docs.',
    ],
    // Far below the short column, level with cards of the tall one beside it.
    [
      '?docs=extreme#/',
      'Chapter 1',
      { x: 780, y: 900 },
      'Chapter 1 was moved to position 1 of 1 in A doc without sections.',
    ],
  ] ) {
    const mouse = await open( url );
    const place = ( name ) =>
      mouse.getByRole( 'button', { name, exact: true } ).boundingBox();
    const from = await place( title );
    const to = onto.name ? await place( onto.name ) : onto;
    await mouse.mouse.move( from.x + 30, from.y + 80 );
    await mouse.mouse.down();
    await mouse.mouse.move( to.x, to.y + 40, { steps: 20 } );
    await mouse.waitForTimeout( 200 );
    await mouse.mouse.up();
    const said = await mouse
      .locator( '.sr-only[aria-live=assertive]' )
      .last()
      .textContent();
    check( said === wanted, `mouse: ${ said }` );
    const sent = mouse.requests.filter( ( sentUrl ) =>
      sentUrl.includes( 'wp-json' )
    );
    check( sent.length === 0, `requests to REST: ${ sent.length }` );
    await mouse.close();
  }
  for ( const [ url, key ] of [
    [ '?docs=sample#/', 'ArrowRight' ],
    // The next doc is on the other side.
    [ '?docs=sample&rtl=1#/', 'ArrowLeft' ],
  ] ) {
    const keys = await open( url );
    await keys.getByRole( 'button', { name: 'Drag Invoices' } ).focus();
    for ( const code of [ 'Space', key, 'Space' ] ) {
      await keys.keyboard.press( code );
      await keys.waitForTimeout( 300 );
    }
    const said = await keys
      .locator( '.sr-only[aria-live=assertive]' )
      .last()
      .textContent();
    check(
      said === 'Invoices was moved to position 2 of 4 in Developer docs.',
      `keyboard, ${ key }: ${ said }`
    );
    const focus = await keys.evaluate( () =>
      document.activeElement.getAttribute( 'aria-label' )
    );
    check( focus === 'Drag Invoices', `focus after the drop: ${ focus }` );
    await keys.close();
  }

  console.log( '\nReduced motion' );
  const calm = await open( '?docs=sample#/', { reducedMotion: 'reduce' } );
  const still = await calm
    .getByRole( 'button', { name: 'Invoices', exact: true } )
    .boundingBox();
  await calm.mouse.move( still.x + 30, still.y + 80 );
  await calm.mouse.down();
  await calm.mouse.move( still.x + 90, still.y + 80, { steps: 5 } );
  const lifted = calm.locator( '.bg-lifted' );
  check(
    ( await style( lifted, 'rotate' ) ) === 'none',
    `lifted card, rotate: ${ await style( lifted, 'rotate' ) }`
  );
  await calm.mouse.up();
  const moving = await calm.evaluate( () => document.getAnimations().length );
  check( moving === 0, `animations running right after the drop: ${ moving }` );
  const animation = await style(
    calm.locator( '.wedocs-screen' ),
    'animationName'
  );
  check( animation === 'none', `screen entrance: ${ animation }` );

  await browser.close();
  console.log( failed ? `\n${ failed } off` : '\nall as specified' );
  process.exit( failed ? 1 : 0 );
} )();
