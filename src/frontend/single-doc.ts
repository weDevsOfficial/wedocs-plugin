/**
 * The single doc page stays drawn by PHP and keeps its scripts. This brings its
 * stylesheet, and finishes what the browser does by itself: the drawer that
 * holds the list of docs on a phone, the field that leads to the other docs,
 * the arrows of the sections and the help form.
 */
import { startListHandle } from './list-handle';
import './styles/single-doc.css';
import './styles/doc-drawer-phone.css';

const drawer = document.querySelector< HTMLElement >(
  '.wedocs-docpage > .wedocs-sidebar'
);

drawer?.addEventListener( 'keydown', ( event ) => {
  if ( event.key !== 'Tab' || ! drawer.matches( ':popover-open' ) ) {
    return;
  }

  const stops = [
    ...drawer.querySelectorAll< HTMLElement >(
      'a, button, input, summary, .wedocs-caret'
    ),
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

const picker = drawer?.querySelector< HTMLDetailsElement >(
  '.wedocs-docpage__picker'
);

document.addEventListener( 'click', ( event ) => {
  if ( picker?.open && ! picker.contains( event.target as Node ) ) {
    picker.open = false;
  }
} );

picker?.addEventListener( 'keydown', ( event ) => {
  if ( event.key === 'Escape' && picker.open ) {
    // Not the drawer around it, too.
    event.preventDefault();
    picker.open = false;
    picker.querySelector( 'summary' )?.focus();
  }
} );

// The arrows are for a pointer only; the click has its script in assets/js/frontend.js.
drawer
  ?.querySelectorAll< HTMLElement >( '.wedocs-caret' )
  .forEach( ( caret ) => {
    const item = caret.closest( 'li' );
    const tell = () =>
      caret.setAttribute(
        'aria-expanded',
        String( ! item?.classList.contains( 'wd-state-closed' ) )
      );

    caret.tabIndex = 0;
    caret.setAttribute( 'role', 'button' );
    caret.setAttribute(
      'aria-label',
      caret.parentElement?.textContent?.trim() ?? ''
    );
    caret.addEventListener( 'keydown', ( event ) => {
      if ( event.key === 'Enter' || event.key === ' ' ) {
        event.preventDefault();
        caret.click();
      }
    } );

    if ( item ) {
      new MutationObserver( tell ).observe( item, {
        attributeFilter: [ 'class' ],
      } );
    }

    tell();
  } );

const list = drawer?.querySelector( 'ul.doc-nav-list' );

const showCurrent = () => {
  const current = list?.querySelector( '.current_page_item > a' );

  if ( list && current ) {
    const below =
      current.getBoundingClientRect().bottom -
      Math.min( list.getBoundingClientRect().bottom, window.innerHeight );

    if ( below > 0 ) {
      list.scrollTop += below + list.clientHeight / 2;
    }
  }
};

// In a long list the open article can be out of sight. jQuery opens its section, in a timeout of its own.
window.addEventListener( 'load', () => setTimeout( showCurrent ) );

// The list of docs goes along to the next doc as it is: how far it is scrolled, and what is open.
const LIST = 'wedocs-doc-list';
const idOf = ( item?: Element | null ) =>
  // match(), as a regular expression right after `=>` breaks the minifier of Autoptimize, and with it the page.
  ( item?.className ?? '' ).match( /page-item-\d+/ )?.[ 0 ];

window.addEventListener( 'pageswap', () => {
  if ( ! list ) {
    return;
  }

  try {
    window.sessionStorage.setItem(
      LIST,
      JSON.stringify( {
        first: idOf( list.firstElementChild ),
        top: list.scrollTop,
        open: [ ...list.querySelectorAll( '.wd-state-open' ) ].map( idOf ),
      } )
    );
  } catch {
    // Storage is full or switched off: the list starts from the top.
  }
} );

const restoreList = () => {
  try {
    const last = JSON.parse( window.sessionStorage.getItem( LIST ) ?? '{}' );

    // Another doc has another list.
    if (
      ! list ||
      ! last.first ||
      last.first !== idOf( list.firstElementChild )
    ) {
      return;
    }

    last.open.forEach(
      ( id: string ) =>
        list
          .querySelector( `.${ id }.wd-state-closed` )
          ?.classList.replace( 'wd-state-closed', 'wd-state-open' )
    );
    list.scrollTop = last.top;
    showCurrent();
  } catch {
    // The same.
  }
};

// A page that was drawn before the click gets the list as it is at the click.
window.addEventListener( 'pagereveal', restoreList );

if ( ! ( 'prerendering' in document && document.prerendering ) ) {
  restoreList();
}

startListHandle();

const helpLink = document.getElementById( 'wedocs-stuck-modal' );
const helpForm = document.getElementById( 'wedocs-contact-modal' );

helpLink?.addEventListener( 'click', () =>
  // Once assets/js/frontend.js has shown the window.
  setTimeout(
    () =>
      (
        helpForm?.querySelector< HTMLElement >( 'input:not( :disabled )' ) ??
        document.getElementById( 'wedocs-modal-close' )
      )?.focus()
  )
);

document.addEventListener( 'keydown', ( event ) => {
  if ( event.key === 'Escape' && helpForm?.checkVisibility() ) {
    document.getElementById( 'wedocs-modal-close' )?.click();
    helpLink?.focus();
  }
} );
