/** A settings panel: what each kind of option shows, what a save sends, and what a refused one leaves on screen. */

import { act } from 'react';

import { Providers } from '@/app/Providers';
import { SettingsForm } from '@/features/settings/SettingsForm';
import { request } from '@/shared/utils/request';

import { render, waitForText } from './render';

jest.mock( '@/shared/utils/request', () => ( {
  request: jest.fn(),
  restPath: ( path: string ) => path,
} ) );

const send = request as jest.Mock;

const field = ( key: string, type: string, more = {} ) => ( {
  key,
  type,
  label: `Label ${ key }`,
  description: 'Help',
  schema: {},
  choices: [],
  readonly: false,
  ...more,
} );

const answer = {
  groups: [
    {
      id: 'general',
      fields: [
        field( 'general.print', 'switch' ),
        field( 'general.email_to', 'text' ),
        field( 'general.docs_home', 'page' ),
      ],
    },
    {
      id: 'ai',
      fields: [
        field( 'ai.model', 'select', {
          choices: [ { value: 'a', label: 'Model A' } ],
        } ),
        field( 'ai.size', 'number' ),
        field( 'ai.on', 'switch' ),
        field( 'ai.key', 'secret' ),
        field( 'ai.locked', 'text', { readonly: true } ),
      ],
    },
  ],
  values: {
    'general.print': 'on',
    'general.email_to': '',
    'general.docs_home': 7,
    'ai.model': 'own-model',
    'ai.size': 1024,
    'ai.on': false,
    'ai.locked': 'x',
  },
  secrets: { 'ai.key': true },
};

const writes = () =>
  send.mock.calls
    .filter( ( [ , options ] ) => options )
    .map( ( [ , { data } ] ) => data.values );

async function open( group: string ): Promise< HTMLElement > {
  const app = await render(
    <Providers>
      <SettingsForm group={ group } />
    </Providers>
  );
  await waitForText( app, 'Save changes' );
  return app;
}

const control = ( app: HTMLElement, key: string ) => {
  const label = [ ...app.querySelectorAll( 'label' ) ].find(
    ( { textContent } ) => textContent === `Label ${ key }`
  )!;
  return app.querySelector< HTMLInputElement >( `[id="${ label.htmlFor }"]` )!;
};

async function typeIn( input: HTMLInputElement, text: string ) {
  await act( async () => {
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( input, text );
    input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  } );
}

async function click( app: HTMLElement, name: string ) {
  const button = [ ...app.querySelectorAll( 'button' ) ].find(
    ( { textContent } ) => textContent === name
  )!;
  await act( async () => button.click() );
}

beforeEach( () => {
  send
    .mockReset()
    .mockImplementation( async ( path ) =>
      path.includes( 'pages' )
        ? [ { id: 7, title: { rendered: 'Docs &amp; help' } } ]
        : answer
    );
} );

test( 'a save sends only what was changed', async () => {
  const app = await open( 'general' );
  expect(
    app.querySelector< HTMLButtonElement >( '[type="submit"]' )?.disabled
  ).toBe( true );
  await waitForText( app, 'Docs & help' );

  await act( async () => control( app, 'general.print' ).click() );
  await click( app, 'Save changes' );

  expect( writes() ).toEqual( [ { 'general.print': 'off' } ] );
} );

test( 'a change taken back is no change', async () => {
  const app = await open( 'general' );

  await typeIn( control( app, 'general.email_to' ), 'x' );
  expect( app.textContent ).toContain( 'Discard' );
  await typeIn( control( app, 'general.email_to' ), '' );
  expect( app.textContent ).not.toContain( 'Discard' );
} );

test( 'a refused value stays on screen with its reason', async () => {
  const app = await open( 'general' );
  send.mockRejectedValueOnce( {
    message: 'Enter a valid email address.',
    data: { params: { 'general.email_to': 'Enter a valid email address.' } },
  } );

  await typeIn( control( app, 'general.email_to' ), 'nobody' );
  await click( app, 'Save changes' );

  const input = control( app, 'general.email_to' );
  expect( input.value ).toBe( 'nobody' );
  expect( input.getAttribute( 'aria-invalid' ) ).toBe( 'true' );
  // eslint-disable-next-line @wordpress/no-global-active-element -- the focus is what is checked.
  expect( document.activeElement ).toBe( input );
  expect( app.textContent ).toContain( 'Enter a valid email address.' );
  await click( app, 'Discard' );
} );

test( 'a stored key is never shown, is replaced by typing and removed only on request', async () => {
  const app = await open( 'ai' );
  const key = control( app, 'ai.key' );
  expect( key.type ).toBe( 'password' );
  expect( key.value ).toBe( '' );
  expect( key.placeholder ).toContain( 'A key is saved' );

  await typeIn( key, 'new-key' );
  await click( app, 'Save changes' );
  expect( writes().pop() ).toEqual( { 'ai.key': 'new-key' } );
  expect( control( app, 'ai.key' ).value ).toBe( '' );

  await typeIn( control( app, 'ai.key' ), 'typed' );
  await typeIn( control( app, 'ai.key' ), '' );
  expect( app.textContent ).not.toContain( 'Discard' );

  await click( app, 'Remove the saved key' );
  await click( app, 'Save changes' );
  expect( writes().pop() ).toEqual( { 'ai.key': null } );
} );

test( 'numbers and true or false keep their type, an unlisted choice stays, a locked field is disabled', async () => {
  const app = await open( 'ai' );
  expect( control( app, 'ai.model' ).textContent ).toContain( 'own-model' );
  expect( control( app, 'ai.locked' ).disabled ).toBe( true );

  await typeIn( control( app, 'ai.size' ), '2048' );
  await act( async () => control( app, 'ai.on' ).click() );
  await click( app, 'Save changes' );

  expect( writes() ).toEqual( [ { 'ai.size': 2048, 'ai.on': true } ] );
} );
