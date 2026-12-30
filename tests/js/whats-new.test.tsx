/** What changed in weDocs: a list of another service, asked for only when somebody wants it. */

import { act } from 'react';

import { Providers } from '@/app/Providers';
import { WhatsNew } from '@/shared/components/WhatsNew';

import { render, unmountAll } from './render';

const find = ( id: string ) =>
  document.querySelector< HTMLElement >( `[data-testid="${ id }"]` );

const show = () =>
  render(
    <Providers>
      <WhatsNew className="" />
    </Providers>
  );

test( 'nothing is loaded before it is opened, and the dot is gone after', async () => {
  window.localStorage.clear();
  await show();
  expect( document.querySelector( 'iframe' ) ).toBeNull();
  expect( find( 'wedocs-admin-news-dot' ) ).not.toBeNull();

  await act( async () => {
    find( 'wedocs-admin-news' )!.click();
    await new Promise( ( resolve ) => setTimeout( resolve, 20 ) );
  } );
  const frame = document.querySelector( 'iframe' )!;
  expect( frame.src ).toContain( 'headway-widget.net' );
  expect( frame.getAttribute( 'referrerpolicy' ) ).toBe( 'no-referrer' );
  expect( find( 'wedocs-admin-news-dot' ) ).toBeNull();

  // The next visit, and the one after an update.
  unmountAll();
  await show();
  expect( find( 'wedocs-admin-news-dot' ) ).toBeNull();
  unmountAll();
  window.localStorage.setItem( 'wedocs-whats-new', '1.0.0' );
  await show();
  expect( find( 'wedocs-admin-news-dot' ) ).not.toBeNull();
} );
