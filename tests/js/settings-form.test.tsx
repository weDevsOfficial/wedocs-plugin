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

const rich = {
  id: 'rich',
  fields: [
    field( 'rich.palette', 'select', {
      section: 'Colours',
      choices: [
        { value: 'a', label: 'Palette A' },
        { value: 'custom', label: 'Own' },
      ],
      sets: { a: { 'rich.color': '#aaaaaa' } },
    } ),
    field( 'rich.color', 'color', {
      section: 'Colours',
      show_if: { 'rich.palette': [ 'custom' ] },
    } ),
    field( 'rich.labels', 'colors', { section: 'Lists' } ),
    field( 'rich.icon', 'image', { section: 'Lists' } ),
    field( 'rich.roles', 'choices', {
      section: 'Lists',
      choices: [
        { value: 'administrator', label: 'Administrator' },
        { value: 'editor', label: 'Editor' },
      ],
      fixed: [ 'administrator' ],
    } ),
    field( 'rich.tabs', 'order', {
      section: 'Lists',
      choices: [
        { value: 'x', label: 'Tab X' },
        { value: 'y', label: 'Tab Y' },
      ],
    } ),
    field( 'rich.pages', 'posts', { section: 'Lists', source: 'pages' } ),
  ],
};

const answer = {
  groups: [
    rich,
    {
      id: 'locked',
      fields: [ field( 'permission.roles', 'choices', { readonly: true } ) ],
    },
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
    'rich.palette': 'custom',
    'rich.color': '#112233',
    'rich.labels': { 'Q&amp;A': '#445566' },
    'rich.icon': 'https://example.test/i.png',
    'rich.roles': [ 'administrator' ],
    'rich.tabs': [ 'x', 'y' ],
    'rich.pages': [ { id: 3, title: 'Terms &amp; more' } ],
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
    .filter( ( [ , options ] ) => options?.data )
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

const button = ( app: HTMLElement, name: string ) =>
  app.querySelector< HTMLButtonElement >( `[aria-label="${ name }"]` )!;

test( 'colours, an image, roles, an order and pages are changed and sent as they are stored', async () => {
  const app = await open( 'rich' );
  expect(
    [ ...app.querySelectorAll( 'h3' ) ].map(
      ( { textContent } ) => textContent
    )
  ).toEqual( [ 'Colours', 'Lists' ] );

  await typeIn( control( app, 'rich.color' ), '#abcdef80' );
  await typeIn(
    app.querySelector( '[aria-label="Pick a colour: Q&A"]' )!,
    '#00ff00'
  );
  await click( app, 'Remove' );
  await act( async () => {
    app.querySelector< HTMLElement >( '[id$="-editor"]' )!.click();
  } );
  await act( async () => button( app, 'Move Tab Y up' ).click() );
  await act( async () => button( app, 'Take out Terms & more' ).click() );
  await click( app, 'Save changes' );

  expect( writes() ).toEqual( [
    {
      'rich.color': '#abcdef80',
      'rich.labels': { 'Q&amp;A': '#00ff00' },
      'rich.icon': '',
      'rich.roles': [ 'administrator', 'editor' ],
      'rich.tabs': [ 'y', 'x' ],
      'rich.pages': [],
    },
  ] );
} );

test( 'the picker keeps how see-through a colour is, but not a colour nobody can see', async () => {
  const app = await open( 'rich' );
  const swatch = button( app, 'Pick a colour: Label rich.color' );
  const pick = ( color: string ) =>
    typeIn( swatch as unknown as HTMLInputElement, color );

  await typeIn( control( app, 'rich.color' ), '#abcdef80' );
  await pick( '#000001' );
  expect( control( app, 'rich.color' ).value ).toBe( '#00000180' );

  await typeIn( control( app, 'rich.color' ), '#abcdef00' );
  await pick( '#000002' );
  expect( control( app, 'rich.color' ).value ).toBe( '#000002' );
  await click( app, 'Discard' );
} );

test( 'a list that is back as it was is no change, and a fixed choice stays', async () => {
  const app = await open( 'rich' );
  const box = ( role: string ) =>
    app.querySelector< HTMLInputElement >( `[id$="-${ role }"]` )!;

  expect( box( 'administrator' ).disabled ).toBe( true );
  await act( async () => box( 'editor' ).click() );
  expect( app.textContent ).toContain( 'Discard' );
  await act( async () => box( 'editor' ).click() );
  expect( app.textContent ).not.toContain( 'Discard' );

  await act( async () => button( app, 'Move Tab X down' ).click() );
  await act( async () => button( app, 'Move Tab X up' ).click() );
  expect( app.textContent ).not.toContain( 'Discard' );
} );

test( 'a choice hides the fields it does not need and brings their values', async () => {
  const app = await open( 'rich' );
  expect( app.textContent ).toContain( 'Label rich.color' );

  // The list of a select opens in a portal that jsdom cannot lay out.
  await act( async () => {
    const hidden = control( app, 'rich.palette' )
      .closest( 'div' )!
      .querySelector< HTMLInputElement >( 'input' )!;
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( hidden, 'a' );
    hidden.dispatchEvent( new Event( 'change', { bubbles: true } ) );
  } );

  expect( app.textContent ).not.toContain( 'Label rich.color' );
  await click( app, 'Save changes' );
  expect( writes() ).toEqual( [
    { 'rich.palette': 'a', 'rich.color': '#aaaaaa' },
  ] );
} );

test( 'a search offers what the site has and adds the one picked', async () => {
  const app = await open( 'rich' );
  const search = app.querySelector< HTMLInputElement >(
    '[aria-label="Search and add: Label rich.pages"]'
  )!;

  await act( async () => search.focus() );
  await typeIn( search, 'docs' );
  await act( async () =>
    search.dispatchEvent(
      new KeyboardEvent( 'keydown', { key: 'ArrowDown', bubbles: true } )
    )
  );
  await waitForText( document.body, 'Docs & help' );
  expect( send.mock.calls.pop()[ 0 ] ).toBe(
    '/wp/v2/pages?search=docs&per_page=20&orderby=relevance&status=publish&_fields=id%2Ctitle'
  );

  await act( async () =>
    document.querySelector< HTMLElement >( '[role="option"]' )!.click()
  );
  await click( app, 'Save changes' );

  expect( writes() ).toEqual( [
    {
      'rich.pages': [
        { id: 3, title: 'Terms &amp; more' },
        { id: 7, title: 'Docs &amp; help' },
      ],
    },
  ] );
} );

test( 'the page field finds any page of the site and keeps the name of the chosen one', async () => {
  const pages = Array.from( { length: 150 }, ( _, index ) => ( {
    id: index + 1,
    title: { rendered: `Page no. ${ index + 1 }` },
  } ) );
  const app = await open( 'general' );
  const others = send.getMockImplementation()!;
  send.mockImplementation( async ( path: string, ...more ) => {
    if ( ! path.startsWith( '/wp/v2/pages?' ) ) {
      return others( path, ...more );
    }

    const query = new URLSearchParams( path.split( '?' )[ 1 ] );
    return pages
      .filter( ( { id, title } ) =>
        query.has( 'include' )
          ? String( id ) === query.get( 'include' )
          : title.rendered.includes( query.get( 'search' )! )
      )
      .slice( 0, 20 );
  } );

  const trigger = app.querySelector< HTMLElement >(
    '[data-slot="smart-select-trigger"]'
  )!;
  const labels = () =>
    [ ...document.querySelectorAll( '[role="option"]' ) ].map(
      ( { textContent } ) => textContent
    );
  const input = () =>
    document.querySelector< HTMLInputElement >(
      '[data-slot="command-input"]'
    )!;

  // A screen reader hears the label and what is chosen.
  expect(
    trigger
      .getAttribute( 'aria-labelledby' )!
      .split( ' ' )
      .map( ( id ) => document.getElementById( id )!.textContent )
  ).toEqual( [ 'Label general.docs_home', 'Docs & help' ] );

  await act( async () => trigger.click() );
  await waitForText( document.body, 'Page no. 20' );
  expect( labels() ).toHaveLength( 20 );

  await typeIn( input(), 'nowhere' );
  await waitForText( document.body, 'No pages found.' );
  expect( labels() ).toEqual( [] );
  expect( trigger.textContent ).toBe( 'Docs & help' );

  await typeIn( input(), 'no. 142' );
  await waitForText( document.body, 'Page no. 142' );
  await act( async () =>
    document.querySelector< HTMLElement >( '[role="option"]' )!.click()
  );
  expect( trigger.textContent ).toBe( 'Page no. 142' );

  // Opened again it starts from the beginning, not from the last search.
  await act( async () => trigger.click() );
  await waitForText( document.body, 'Page no. 20' );
  expect( trigger.textContent ).toBe( 'Page no. 142' );

  await click( app, 'Save changes' );
  expect( writes() ).toEqual( [ { 'general.docs_home': 142 } ] );
} );

test( 'a panel the user may not see says so and has no form', async () => {
  const app = await render(
    <Providers>
      <SettingsForm group="locked" />
    </Providers>
  );
  await waitForText( app, 'For administrators only' );
  expect( app.querySelector( 'form' ) ).toBeNull();
} );

test( 'a value outside its limits is named at its field', async () => {
  const app = await open( 'ai' );
  send.mockRejectedValueOnce( {
    message: 'Invalid parameter(s): values',
    data: { params: { values: 'values[ai.size] must be less than 5120' } },
  } );

  await typeIn( control( app, 'ai.size' ), '9999' );
  await click( app, 'Save changes' );

  expect( control( app, 'ai.size' ).getAttribute( 'aria-invalid' ) ).toBe(
    'true'
  );
  expect( app.textContent ).toContain( 'Label ai.size must be less than 5120' );
  await click( app, 'Discard' );
} );
