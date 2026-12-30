/** `useCan` and the gate built on it, against the `wedocs/me` store. */

import { dispatch, select } from '@wordpress/data';
import { act } from 'react';

import { CapabilityGate } from '@/shared/components/CapabilityGate';
import { CAPS, useCan } from '@/shared/hooks/useCan';
import { meStore } from '@/stores/me';

import { render } from './render';

function Answer( { caps }: { caps: string | readonly string[] } ) {
  return <>{ useCan( caps ) ? 'yes' : 'no' }</>;
}

const answer = async ( caps: string | readonly string[] ) =>
  ( await render( <Answer caps={ caps } /> ) ).textContent;

// The boot fixture's user holds all three; every test starts from a user with two.
beforeEach( () => {
  dispatch( meStore ).setMe( {
    id: 1,
    name: 'Editor',
    caps: [ CAPS.MANAGE_DOCS, CAPS.MANAGE_SETTINGS ],
  } );
} );

test( 'the store starts from the user in the boot data', () => {
  expect( window.wedocsBoot!.user.caps ).toContain( CAPS.MANAGE_MIGRATION );
  expect( select( meStore ).getMe().name ).toBe( 'Editor' );
} );

test( 'a capability the user holds is allowed, one they lack is not', async () => {
  expect( await answer( CAPS.MANAGE_DOCS ) ).toBe( 'yes' );
  expect( await answer( CAPS.MANAGE_MIGRATION ) ).toBe( 'no' );
} );

test( 'a list needs every capability in it, and an empty list always passes', async () => {
  expect( await answer( [ CAPS.MANAGE_DOCS, CAPS.MANAGE_SETTINGS ] ) ).toBe(
    'yes'
  );
  expect( await answer( [ CAPS.MANAGE_DOCS, CAPS.MANAGE_MIGRATION ] ) ).toBe(
    'no'
  );
  expect( await answer( [] ) ).toBe( 'yes' );
} );

test( 'the answer follows the store when the user changes', async () => {
  const container = await render( <Answer caps={ CAPS.MANAGE_MIGRATION } /> );
  expect( container.textContent ).toBe( 'no' );

  await act( async () => {
    dispatch( meStore ).setMe( {
      id: 1,
      name: 'Admin',
      caps: [ CAPS.MANAGE_MIGRATION ],
    } );
  } );

  expect( container.textContent ).toBe( 'yes' );
} );

test( 'the gate shows its children with the capability and "no access" without it', async () => {
  const open = await render(
    <CapabilityGate caps={ [ CAPS.MANAGE_DOCS ] }>the screen</CapabilityGate>
  );
  const shut = await render(
    <CapabilityGate caps={ [ CAPS.MANAGE_MIGRATION ] }>
      the screen
    </CapabilityGate>
  );

  expect( open.textContent ).toBe( 'the screen' );
  expect( shut.textContent ).toContain( 'You do not have access to this page' );
  expect( shut.textContent ).not.toContain( 'the screen' );
  expect( shut.querySelector( '[role="alert"]' ) ).not.toBeNull();
} );
