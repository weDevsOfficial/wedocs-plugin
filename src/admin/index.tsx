/**
 * Entry of the weDocs admin app. Mounts on the `#wedocs-app` element of the
 * admin page; the boot data is `window.wedocsBoot`.
 */

import { createRoot } from '@wordpress/element';

import App from '@/app/App';
import { exposeRuntime } from '@/shared/runtime/expose';
import { bootRequest } from '@/shared/utils/request';
import '@/styles/fonts.css';
import '@/styles/fullscreen.css';
import '@/styles/app.css';

// At module scope, not on DOM ready: the Pro script depends on this one and
// runs right after it, and it needs the shared layer before the app mounts.
bootRequest();
exposeRuntime();

// A dialog moves the focus on from its last control to its first one frame
// after the key. A second Tab before that would leave the dialog.
document.addEventListener(
  'keydown',
  ( event ) => {
    if (
      event.key === 'Tab' &&
      event.target instanceof Element &&
      event.target.hasAttribute( 'data-base-ui-focus-guard' )
    ) {
      event.preventDefault();
    }
  },
  true
);

function mount(): void {
  const node = document.getElementById( 'wedocs-app' );

  if ( node ) {
    createRoot( node ).render( <App /> );
  }
}

// Mounting waits for the DOM, so every script printed after this one (Pro's
// included) has registered its routes and filters before the router is built.
if ( document.readyState === 'loading' ) {
  document.addEventListener( 'DOMContentLoaded', mount );
} else {
  mount();
}
