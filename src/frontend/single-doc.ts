/**
 * The single doc page stays drawn by PHP and keeps its scripts. This brings its
 * stylesheet, and finishes the drawer that holds the list of docs on a phone:
 * the browser opens and closes it, and here it keeps the focus.
 */
import './styles/single-doc.css';

const drawer = document.getElementById( 'wedocs-docpage-menu' );

drawer?.addEventListener( 'keydown', ( event ) => {
  if ( event.key !== 'Tab' || ! drawer.matches( ':popover-open' ) ) {
    return;
  }

  const stops = [
    ...drawer.querySelectorAll< HTMLElement >( 'a, button, input' ),
  ].filter( ( stop ) => stop.checkVisibility() );
  const edge = event.shiftKey ? stops[ 0 ] : stops[ stops.length - 1 ];

  if ( event.target === edge ) {
    event.preventDefault();
    ( event.shiftKey ? stops[ stops.length - 1 ] : stops[ 0 ] )?.focus();
  }
} );

drawer?.addEventListener( 'toggle', ( event ) => {
  if ( ( event as ToggleEvent ).newState === 'open' ) {
    drawer.querySelector( 'button' )?.focus();
  }
} );

// The search dialog lies under an open drawer. Before its own script gets the click.
drawer?.querySelector( '.wedocs-single-search-input' )?.addEventListener(
  'click',
  () => {
    if ( drawer.matches( ':popover-open' ) ) {
      drawer.hidePopover();
    }
  },
  true
);
