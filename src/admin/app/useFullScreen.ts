/**
 * Full screen: while the app is mounted, <body> carries one class that hides
 * the WordPress side menu (`styles/fullscreen.css`). Removing the call to this
 * hook brings the side menu back.
 */

import { useLayoutEffect } from 'react';

export const FULL_SCREEN_CLASS = 'wedocs-fullscreen';

export function useFullScreen(): void {
  useLayoutEffect( () => {
    document.body.classList.add( FULL_SCREEN_CLASS );

    return () => document.body.classList.remove( FULL_SCREEN_CLASS );
  }, [] );
}
