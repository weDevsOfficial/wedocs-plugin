/** weDocs Pro without an active license: administrators are led to it, nobody else sees a word. */

import { createElement } from 'react';
import { MemoryRouter } from 'react-router-dom';

import { buildRoutes } from '@/app/router';
import { Notices } from '@/features/notices/Notices';
import { ProLocked } from '@/features/pro-preview/ProLocked';
import { useNav } from '@/shared/nav';

import { render } from './render';

const boot = window.wedocsBoot!;
const lock = ( proLock: string ) => {
  window.wedocsBoot = { ...boot, isPro: false, proLock } as typeof boot;
};

afterEach( () => {
  window.wedocsBoot = boot;
} );

const Ids = () =>
  useNav()
    .flatMap( ( { items } ) => items.map( ( { id } ) => id ) )
    .join( ' ' );

async function idsOf( proLock: string ) {
  lock( proLock );
  return ( await render( createElement( Ids ) ) ).textContent!.split( ' ' );
}

test( 'the menu: previews for who can enter the key, nothing for the others, and never Premium', async () => {
  expect( await idsOf( '' ) ).toEqual(
    expect.arrayContaining( [ 'glossaries', 'premium' ] )
  );
  expect( await idsOf( 'missing' ) ).toContain( 'glossaries' );
  expect( await idsOf( 'missing' ) ).not.toContain( 'premium' );

  for ( const id of [ 'glossaries', 'changelogs', 'permissions', 'premium' ] ) {
    expect( await idsOf( 'hidden' ) ).not.toContain( id );
  }

  lock( 'hidden' );
  const pathsOf = ( routes: ReturnType< typeof buildRoutes > ): string[] =>
    routes.flatMap( ( { path, children } ) => [
      ...( path ? [ path ] : [] ),
      ...pathsOf( children ?? [] ),
    ] );
  const paths = pathsOf( buildRoutes() ).map(
    ( path ) => `/${ path.replace( /^\//, '' ) }`
  );
  expect( paths ).toContain( '/faq' );
  expect( paths ).not.toContain( '/glossaries' );
} );

test( 'the bar says why, leads to the license, and is not on its screen', async () => {
  const bar = async ( proLock: string, at = '/' ) => {
    lock( proLock );
    window.wedocsBoot = {
      ...window.wedocsBoot!,
      upgrade: { status: '', need_upgrade: false },
    };

    return render(
      <MemoryRouter initialEntries={ [ at ] }>
        <Notices />
      </MemoryRouter>
    );
  };

  const missing = await bar( 'missing' );
  expect( missing.textContent ).toContain( 'waits for its license' );
  expect( missing.querySelector( 'a' )!.getAttribute( 'href' ) ).toBe(
    '/license'
  );
  expect( ( await bar( 'inactive' ) ).textContent ).toContain(
    'not active any more'
  );
  expect( ( await bar( 'missing', '/license' ) ).textContent ).toBe( '' );
  expect( ( await bar( 'hidden' ) ).textContent ).toBe( '' );
  expect( ( await bar( '' ) ).textContent ).toBe( '' );
} );

test( 'a locked screen asks for the license and not for a purchase', async () => {
  lock( 'missing' );
  const screen = await render(
    <MemoryRouter>
      <ProLocked label="Changelogs" />
    </MemoryRouter>
  );

  expect( screen.textContent ).toContain(
    'Changelogs needs an active license'
  );
  expect( screen.textContent ).not.toContain( 'Upgrade' );
} );
