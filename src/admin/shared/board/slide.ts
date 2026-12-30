/** The way a card or a row goes when it is moved with its menu: it slides, as after a drag. */

const SLIDE = 'wedocs-slide';

// The time and the curve of a drop in dnd-kit.
const TIMING = { id: SLIDE, duration: 250, easing: 'ease' } as const;

/** Where each is. What stands in two lists has one name: they are told apart by which comes first. */
function places(): Map< string, readonly [ HTMLElement, DOMRect ] > {
  const all = new Map< string, readonly [ HTMLElement, DOMRect ] >();

  document
    .querySelectorAll< HTMLElement >( '[data-slide]' )
    .forEach( ( element ) => {
      let name = element.dataset.slide!;

      while ( all.has( name ) ) {
        name += ' again';
      }

      all.set( name, [ element, element.getBoundingClientRect() ] );
    } );

  return all;
}

/**
 * Makes a change that shows at once, and lets every element with a `data-slide`
 * go from where it was to where it is now. `data-slide` is a name that the
 * element keeps where it goes.
 * @param change
 */
export function slide( change: () => void ): void {
  // eslint-disable-next-line @wordpress/no-unused-vars-before-return -- the places before the change can only be read before it.
  const before = places();

  change();

  if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
    return;
  }

  // React has drawn the change by then, and the browser has not.
  requestAnimationFrame( () => {
    // The one before may be on its way still. `before` has where it was.
    document
      .getAnimations?.()
      .filter( ( { id } ) => id === SLIDE )
      .forEach( ( animation ) => animation.cancel() );

    const shifts = new Map< Element, { x: number; y: number } >();

    for ( const [ name, [ element, now ] ] of places() ) {
      const was = before.get( name )?.[ 1 ];

      if ( was ) {
        shifts.set( element, {
          x: was.left - now.left,
          y: was.top - now.top,
        } );
      }
    }

    for ( const [ element, shift ] of shifts ) {
      // What it stands in brings it along.
      const outer = element.parentElement?.closest( '[data-slide]' );
      const { x: outerX = 0, y: outerY = 0 } =
        ( outer && shifts.get( outer ) ) ?? {};
      const x = shift.x - outerX;
      const y = shift.y - outerY;

      if ( Math.abs( x ) >= 1 || Math.abs( y ) >= 1 ) {
        element.animate(
          [
            { transform: `translate(${ x }px, ${ y }px)` },
            { transform: 'none' },
          ],
          TIMING
        );
      }
    }
  } );
}
