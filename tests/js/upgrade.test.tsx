/** Every click on something of weDocs Pro opens the same window, while weDocs Pro is not there. */

import { act } from 'react';
import { MemoryRouter } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import { DashboardSample } from '@/features/pro-preview/DashboardSample';
import { lockedFields } from '@/features/pro-preview/locked-fields';
import { ProLocked } from '@/features/pro-preview/ProLocked';
import { UpgradeProvider } from '@/shared/components/Upgrade';
import { UpgradeSlides } from '@/shared/components/UpgradeSlides';

import { render } from './render';

const find = ( id: string ) =>
  document.querySelector< HTMLElement >( `[data-testid="${ id }"]` );

const click = ( id: string ) =>
  act( async () => {
    find( id )!.click();
    await new Promise( ( resolve ) => setTimeout( resolve, 20 ) );
  } );

test.each( [
  [ 'the button of a locked screen', 'wedocs-pro-upgrade', 'Changelogs' ],
  [ 'the picture below it', 'wedocs-pro-sample-open', 'Changelogs' ],
  [
    'the button on the dashboard',
    'wedocs-dashboard-premium',
    'Votes, contributors and tags',
  ],
  [
    'the picture on the dashboard',
    'wedocs-dashboard-pro-open',
    'Votes, contributors and tags',
  ],
  [
    'a locked option',
    'wedocs-setting-general.docs_url_structure-upgrade',
    'Docs URL Structure',
  ],
] )( '%s says what was clicked', async ( _, id, label ) => {
  await render(
    <Providers>
      <MemoryRouter>
        <UpgradeProvider>
          <ProLocked label="Changelogs">
            <p>Picture</p>
          </ProLocked>
          <DashboardSample />
          { lockedFields( 'general.docs_home' ) }
        </UpgradeProvider>
      </MemoryRouter>
    </Providers>
  );
  expect( find( 'wedocs-upgrade' ) ).toBeNull();

  await click( id );
  expect( find( 'wedocs-upgrade' )!.textContent ).toContain(
    `${ label } is part of weDocs Pro`
  );
  expect( find( 'wedocs-upgrade-buy' )!.getAttribute( 'href' ) ).toContain(
    'wedocs.co/pricing'
  );
} );

test( 'the pictures go on by themselves until one is chosen', async () => {
  jest.useFakeTimers();
  await render( <UpgradeSlides /> );
  const shown = () =>
    [
      ...document.querySelectorAll( '[data-testid^="wedocs-upgrade-slide-"]' ),
    ].findIndex( ( dot ) => dot.getAttribute( 'aria-current' ) === 'true' );
  const pass = ( ms: number ) =>
    act( async () => jest.advanceTimersByTime( ms ) );

  expect( shown() ).toBe( 0 );
  await pass( 3600 );
  expect( shown() ).toBe( 1 );

  await act( async () => find( 'wedocs-upgrade-slide-4' )!.click() );
  await pass( 9000 );
  expect( shown() ).toBe( 3 );
  jest.useRealTimers();
} );
