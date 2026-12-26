/**
 * Lights the entry of the open screen in the menu of WordPress, which knows
 * only the page it was loaded with.
 */

import { useEffect } from 'react';
import { useLocation } from 'react-router-dom';

import { isNavItemActive, useNav } from '@/shared/nav';

export function useMenuEntry(): void {
  const { pathname } = useLocation();
  const path = useNav()
    .flatMap( ( { items } ) => items )
    .find( ( item ) => isNavItemActive( item, pathname ) )?.path;

  useEffect( () => {
    document
      .querySelectorAll< HTMLAnchorElement >(
        '#toplevel_page_wedocs .wp-submenu a'
      )
      .forEach( ( link ) => {
        const isOpen = path !== undefined && link.hash === `#${ path }`;

        link.classList.toggle( 'current', isOpen );
        link.parentElement?.classList.toggle( 'current', isOpen );
        link.toggleAttribute( 'aria-current', isOpen );
        if ( isOpen ) {
          link.setAttribute( 'aria-current', 'page' );
        }
      } );
  }, [ path ] );
}
