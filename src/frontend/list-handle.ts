/**
 * The handle between the list of docs and the article, on the doc page and in
 * a block layout. templates/list-handle.php prints it where the settings say so,
 * and sets the saved width before the page is drawn.
 */
const KEY = 'wedocs-doc-list-width';
const STEP = 20;

const saved = () => {
  try {
    return parseInt( window.localStorage.getItem( KEY ) ?? '', 10 ) || 0;
  } catch {
    return 0;
  }
};

const save = ( width: number ) => {
  try {
    if ( width ) {
      window.localStorage.setItem( KEY, String( width ) );
    } else {
      window.localStorage.removeItem( KEY );
    }
  } catch {
    // Storage is full or switched off: the width is for this page only.
  }
};

export const startListHandle = () => {
  const handle = document.querySelector< HTMLElement >( '.wedocs-list-handle' );
  const list = handle?.parentElement;
  const page = handle?.closest< HTMLElement >(
    '.wedocs-docpage, .wp-block-column'
  );

  if ( ! handle || ! list || ! page ) {
    return;
  }

  const now = () => Math.round( list.getBoundingClientRect().width );
  // A pointer that goes to the right makes the list narrower where it is on the right.
  const side = () =>
    window.getComputedStyle( list ).direction === 'rtl' ? -1 : 1;
  // 0 for the width of the layout.
  const set = ( width: number ) => {
    if ( width ) {
      page.style.setProperty(
        '--doc-list',
        `clamp(200px, ${ width }px, 40%)`
      );
    } else {
      page.style.removeProperty( '--doc-list' );
    }

    handle.setAttribute( 'aria-valuenow', String( now() ) );
  };

  handle.setAttribute( 'aria-valuemin', '200' );
  handle.setAttribute( 'aria-valuemax', '640' );
  handle.setAttribute( 'aria-valuenow', String( now() ) );

  // As the list gets wider, a link comes below the place that was pressed. The browser would drag that, and end this drag.
  handle.addEventListener( 'mousedown', ( event ) => event.preventDefault() );

  handle.addEventListener( 'pointerdown', ( down ) => {
    if ( down.button !== 0 ) {
      return;
    }

    const width = now();
    const direction = side();
    const move = ( event: PointerEvent ) =>
      set( Math.max( 1, width + ( event.clientX - down.clientX ) * direction ) );

    handle.setPointerCapture( down.pointerId );
    handle.addEventListener( 'pointermove', move );
    handle.addEventListener(
      'lostpointercapture',
      () => {
        handle.removeEventListener( 'pointermove', move );

        // A click alone chooses nothing.
        if ( now() !== width ) {
          save( now() );
        }
      },
      { once: true }
    );
  } );

  handle.addEventListener( 'dblclick', () => {
    set( 0 );
    save( 0 );
  } );

  handle.addEventListener( 'keydown', ( event ) => {
    const step = { ArrowLeft: -STEP, ArrowRight: STEP }[ event.key ];

    if ( step ) {
      event.preventDefault();
      set( now() + step * side() );
      save( now() );
    }
  } );

  // A page that was drawn before the click, or that comes back, can have an older width.
  window.addEventListener( 'pagereveal', () => set( saved() ) );
};
