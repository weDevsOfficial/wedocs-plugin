import { createRoot } from '@wordpress/element';
import type { ComponentType } from 'react';

import type { HelpProps } from './Help';
import type { SearchProps } from './Search';

// Draw a dialog in an element of its own at the end of the page.
async function open< Props extends object >(
  load: () => Promise< {
    default: ComponentType< Props & { onClose: () => void } >;
  } >,
  props: Props
): Promise< void > {
  const { default: Dialog } = await load();

  // Asked for twice, while the file was loading.
  if ( document.querySelector( '[data-wedocs-dialog]' ) ) {
    return;
  }

  const host = document.createElement( 'div' );
  host.className = 'wedocs-frontend';
  host.dataset.wedocsDialog = '';
  document.body.append( host );

  const root = createRoot( host );
  const onClose = () => {
    root.unmount();
    host.remove();
  };

  root.render( <Dialog { ...props } onClose={ onClose } /> );
}

// Open the search of the docs.
export const openSearch = ( props: SearchProps = {} ) =>
  open( () => import( /* webpackChunkName: "search" */ './Search' ), props );

// Open the form that mails the owner of the docs about a doc.
export const openHelp = ( props: HelpProps ) =>
  open( () => import( /* webpackChunkName: "help" */ './Help' ), props );
