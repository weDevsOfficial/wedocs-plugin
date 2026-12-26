/** Renders with React alone (the plugin has no testing library) and unmounts after each test. */

import { act } from 'react';
import type { ReactElement } from 'react';
import { createRoot } from 'react-dom/client';
import type { Root } from 'react-dom/client';

const roots: Root[] = [];

export function unmountAll(): void {
  act( () => roots.splice( 0 ).forEach( ( root ) => root.unmount() ) );
}

afterEach( () => {
  unmountAll();
  document.body.innerHTML = '';
} );

export async function render( element: ReactElement ): Promise< HTMLElement > {
  const container = document.createElement( 'div' );
  const root = createRoot( container );
  document.body.append( container );
  roots.push( root );

  await act( async () => root.render( element ) );

  return container;
}

// Waits until the container shows `text`: a lazy screen needs a few turns to arrive.
export async function waitForText(
  container: HTMLElement,
  text: string
): Promise< void > {
  for (
    let turn = 0;
    turn < 50 && ! container.textContent?.includes( text );
    turn++
  ) {
    await act( async () => {
      await new Promise( ( resolve ) => setTimeout( resolve, 10 ) );
    } );
  }

  expect( container.textContent ).toContain( text );
}
