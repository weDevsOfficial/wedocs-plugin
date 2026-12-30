// The boot data PHP prints on the admin page, from the same fixture the
// standalone preview uses.
window.wedocsBoot = require( './fixtures/boot.json' );

// jsdom has no matchMedia. plugin-ui asks it for the phone breakpoint.
window.matchMedia = ( query ) => ( {
  matches: false,
  media: query,
  addEventListener() {},
  removeEventListener() {},
} );

// Tells React that `act()` is in use, so state updates outside it are reported.
globalThis.IS_REACT_ACT_ENVIRONMENT = true;

// react-router needs these and jsdom leaves them out.
const { TextDecoder, TextEncoder } = require( 'util' );
Object.assign( globalThis, { TextDecoder, TextEncoder } );

// plugin-ui adds style elements when it loads, written with CSS nesting that
// jsdom cannot parse. jsdom reports each one; styles do not matter here.
/* eslint-disable no-console -- wrapping console.error is the point. */
const consoleError = console.error;
console.error = ( ...args ) => {
  if ( ! String( args[ 0 ] ).includes( 'Could not parse CSS stylesheet' ) ) {
    consoleError( ...args );
  }
};
/* eslint-enable no-console */

// jsdom lays nothing out, so no size ever changes.
window.ResizeObserver = class {
  observe() {}
  unobserve() {}
  disconnect() {}
};

// jsdom does not scroll.
window.Element.prototype.scrollIntoView = () => {};

// jsdom has no PointerEvent. A checkbox of plugin-ui makes one with a click.
window.PointerEvent ??= window.MouseEvent;
