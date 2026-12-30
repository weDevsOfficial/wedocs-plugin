/** A settings panel: what each kind of option shows, what a save sends, and what a refused one leaves on screen. */

import { dispatch } from '@wordpress/data';
import { act } from 'react';
import { MemoryRouter } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import { SettingsForm } from '@/features/settings/SettingsForm';
import { request } from '@/shared/utils/request';
import { settingsStore } from '@/stores/settings';

import { render, waitForText } from './render';

jest.mock( '@/shared/utils/request', () => ( {
  request: jest.fn(),
  restPath: ( path: string, query?: Record< string, string > ) =>
    query ? `${ path }?${ new URLSearchParams( query ) }` : path,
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

const placement = {
  id: 'placement',
  fields: [
    field( 'place.chat', 'switch' ),
    field( 'place.order', 'order', {
      choices: [
        { value: 'chat', label: 'Chat' },
        { value: 'explore', label: 'Explore' },
        { value: 'message', label: 'Message' },
      ],
      choices_if: { chat: { 'place.chat': [ 'on' ] } },
    } ),
  ],
};

const provider = ( id: string, source?: string ) =>
  field( `ai.providers.${ id }.api_key`, 'secret', {
    show_if: { 'ai.default_provider': [ id ] },
    link: `https://${ id }.test/keys`,
    source,
  } );

const providers = {
  id: 'providers',
  fields: [
    field( 'ai.default_provider', 'providers', {
      choices: [
        { value: 'openai', label: 'OpenAI' },
        { value: 'google', label: 'Google Gemini' },
      ],
    } ),
    provider( 'openai', 'openai' ),
    provider( 'google' ),
  ],
};

const many = {
  id: 'many',
  fields: [
    field( 'many.roles', 'choices', {
      choices: Array.from( { length: 12 }, ( _, index ) => ( {
        value: `r${ index }`,
        label: `Role ${ index }`,
      } ) ),
      fixed: [ 'r0' ],
    } ),
  ],
};

const theme = {
  id: 'theme',
  fields: [
    field( 'theme.engine', 'select', {
      section: 'Lists',
      choices: [
        { value: 'legacy', label: 'Classic' },
        { value: 'block', label: 'Block' },
      ],
      advice: {
        legacy: {
          title: 'A block theme',
          text: 'Try it',
          label: 'Use Block',
          set: 'block',
        },
        block: { label: 'Open templates', open: 'https://example.test/editor' },
      },
    } ),
  ],
};

const looks = {
  id: 'looks',
  fields: [
    field( 'templates.scheme', 'template', {
      choices: [
        { value: 'light', label: 'Light' },
        { value: 'dark', label: 'Dark' },
      ],
    } ),
    field( 'templates.home', 'template', {
      choices: [
        { value: 'cards', label: 'Cards' },
        { value: 'tiles', label: 'Tiles' },
      ],
      light_only: [ 'cards' ],
    } ),
  ],
};

const answer = {
  groups: [
    theme,
    looks,
    many,
    rich,
    placement,
    providers,
    {
      id: 'needy',
      fields: [
        field( 'needy.summary', 'switch', {
          needs: { text: 'No provider.', label: 'Set one', to: '/settings/ai' },
        } ),
        field( 'needy.ready', 'switch', { needs: null } ),
      ],
    },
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
        field( 'general.columns', 'number', {
          schema: { minimum: 2, maximum: 4 },
        } ),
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
    'needy.summary': 'off',
    'needy.ready': 'on',
    'templates.scheme': 'light',
    'templates.home': 'cards',
    'many.roles': [ 'r0', 'r1' ],
    'rich.palette': 'custom',
    'theme.engine': 'legacy',
    'rich.color': '#112233',
    'rich.labels': { 'Q&amp;A': '#445566' },
    'rich.icon': 'https://example.test/i.png',
    'rich.roles': [ 'administrator' ],
    'rich.tabs': [ 'x', 'y' ],
    'rich.pages': [ { id: 3, title: 'Terms &amp; more' } ],
    'place.chat': 'off',
    'place.order': [ 'explore', 'chat', 'message' ],
    'general.print': 'on',
    'general.email_to': '',
    'general.docs_home': 7,
    'general.columns': 3,
    'ai.default_provider': 'openai',
    'ai.model': 'own-model',
    'ai.size': 1024,
    'ai.on': false,
    'ai.locked': 'x',
  },
  secrets: {
    'ai.key': true,
    'ai.providers.openai.api_key': true,
    'ai.providers.google.api_key': false,
  },
};

const writes = () =>
  send.mock.calls
    .filter( ( [ , options ] ) => options?.data )
    .map( ( [ , { data } ] ) => data.values );

async function open( group: string ): Promise< HTMLElement > {
  const app = await render(
    <Providers>
      <MemoryRouter>
        <SettingsForm group={ group } title={ `Panel ${ group }` } />
      </MemoryRouter>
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

test( 'a switch that needs something first is off and locked, and says where to go', async () => {
  const app = await open( 'needy' );
  const missing = control( app, 'needy.summary' );
  const ready = control( app, 'needy.ready' );

  expect( missing.checked ).toBe( false );
  expect( missing.disabled ).toBe( true );
  expect( app.querySelector( 'a[href="/settings/ai"]' )?.textContent ).toBe(
    'Set one'
  );
  expect( ready.checked ).toBe( true );
  expect( ready.disabled ).toBe( false );

  await act( async () => missing.click() );
  expect( app.textContent ).not.toContain( 'Discard' );
} );

test( 'a change taken back is no change', async () => {
  const app = await open( 'general' );

  await typeIn( control( app, 'general.email_to' ), 'x' );
  expect( app.textContent ).toContain( 'Discard' );
  await typeIn( control( app, 'general.email_to' ), '' );
  expect( app.textContent ).not.toContain( 'Discard' );
} );

test( 'a save says so when other panels still have changes', async () => {
  const app = await open( 'general' );
  await act( async () => control( app, 'general.print' ).click() );
  await act( async () => {
    void dispatch( settingsStore ).change( 'many.roles', [ 'r0', 'r5' ] );
  } );
  await click( app, 'Save changes' );
  await waitForText(
    document.body,
    '“Panel general” is saved. Other panels still have unsaved changes.'
  );

  await act( async () => {
    void dispatch( settingsStore ).change( 'many.roles', undefined );
  } );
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

  // It is being put right.
  await typeIn( input, 'nobody@' );
  expect( input.getAttribute( 'aria-invalid' ) ).toBeNull();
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
  await act( async () =>
    app
      .querySelector( '[data-slot="badge"] [role="button"]' )!
      .dispatchEvent( new Event( 'pointerdown', { bubbles: true } ) )
  );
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

test( 'a choice that does not suit the site comes with a better one, which only a save keeps', async () => {
  const app = await open( 'theme' );
  expect( app.textContent ).toContain( 'A block theme. Try it' );

  await click( app, 'Use Block' );
  expect( app.textContent ).not.toContain( 'A block theme' );
  expect(
    app.querySelector( '[data-testid="wedocs-advice-theme.engine-link"]' )!
  ).toHaveProperty( 'href', 'https://example.test/editor' );
  expect( writes() ).toEqual( [] );

  await click( app, 'Save changes' );
  expect( writes() ).toEqual( [ { 'theme.engine': 'block' } ] );
} );

test( 'a search offers what the site has, and a click adds one or takes it out', async () => {
  const app = await open( 'rich' );
  const picker = app.querySelector< HTMLElement >(
    '[data-testid="wedocs-setting-rich.pages-search"]'
  )!;
  const input = () =>
    document.querySelector< HTMLInputElement >(
      '[data-slot="command-input"]'
    )!;
  const pick = ( name: string ) =>
    act( async () =>
      [ ...document.querySelectorAll< HTMLElement >( '[role="option"]' ) ]
        .find( ( { textContent } ) => textContent === name )!
        .click()
    );

  await act( async () => picker.click() );
  await waitForText( document.body, 'Docs & help' );
  await typeIn( input(), 'docs' );
  await act( async () => {
    await new Promise( ( done ) => setTimeout( done, 300 ) );
  } );
  expect( send.mock.calls.pop()[ 0 ] ).toBe(
    '/wp/v2/pages?search=docs&per_page=20&orderby=relevance&status=publish&_fields=id%2Ctitle'
  );

  await pick( 'Docs & help' );
  // What is picked keeps its name although the search does not find it.
  expect( picker.getAttribute( 'aria-label' ) ).toBe(
    'Search and add: Label rich.pages, Terms & more, Docs & help'
  );
  expect( picker.textContent ).toBe( 'Terms & moreDocs & help' );

  // Enter on a search without an answer takes nothing out.
  send.mockResolvedValueOnce( [] );
  await typeIn( input(), 'zzz' );
  await waitForText( document.body, 'Nothing found.' );
  await act( async () =>
    input().dispatchEvent(
      new KeyboardEvent( 'keydown', {
        key: 'Enter',
        bubbles: true,
        cancelable: true,
      } )
    )
  );
  expect( picker.textContent ).toBe( 'Terms & moreDocs & help' );

  await typeIn( input(), '' );
  await pick( 'Terms & more' );
  await click( app, 'Save changes' );

  expect( writes() ).toEqual( [
    { 'rich.pages': [ { id: 7, title: 'Docs &amp; help' } ] },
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

test( 'an order lists only what is switched on, and keeps the place of the rest', async () => {
  const app = await open( 'placement' );
  const rows = () =>
    [ ...app.querySelectorAll( 'li' ) ].map(
      ( { textContent } ) => textContent
    );
  const press = async ( name: string ) => {
    const arrow = app.querySelector< HTMLElement >(
      `[data-testid="wedocs-setting-place.order-${ name }"]`
    )!;
    await act( async () => arrow.click() );
  };

  expect( rows() ).toEqual( [ 'Explore', 'Message' ] );
  await press( 'message-up' );
  expect( rows() ).toEqual( [ 'Message', 'Explore' ] );

  await act( async () => control( app, 'place.chat' ).click() );
  expect( rows() ).toEqual( [ 'Message', 'Chat', 'Explore' ] );

  await click( app, 'Save changes' );
  expect( writes() ).toEqual( [
    { 'place.order': [ 'message', 'chat', 'explore' ], 'place.chat': 'on' },
  ] );
} );

test( 'a long list of roles is a search, and taking out all keeps the fixed one', async () => {
  const app = await open( 'many' );
  const roles = app.querySelector< HTMLElement >(
    '[data-testid="wedocs-setting-many.roles-search"]'
  )!;
  expect( roles.textContent ).toBe( 'Role 0Role 1' );

  await act( async () => roles.click() );
  await act( async () =>
    [ ...document.querySelectorAll< HTMLElement >( '[role="option"]' ) ]
      .find( ( { textContent } ) => textContent === 'Clear' )!
      .click()
  );
  expect( roles.textContent ).toBe( 'Role 0' );

  await click( app, 'Save changes' );
  expect( writes() ).toEqual( [ { 'many.roles': [ 'r0' ] } ] );
} );

test( 'only the key of the chosen provider shows, and its card says whether it has one', async () => {
  const app = await open( 'providers' );
  const card = ( id: string ) =>
    app.querySelector< HTMLInputElement >(
      `[data-testid="wedocs-setting-ai.default_provider-${ id }"]`
    )!;
  const status = ( id: string ) =>
    app.querySelector(
      `[data-testid="wedocs-setting-ai.default_provider-${ id }-status"]`
    )!.textContent;
  const openAi = 'Label ai.providers.openai.api_key';
  const google = 'Label ai.providers.google.api_key';

  expect( [ status( 'openai' ), status( 'google' ) ] ).toEqual( [
    'Key saved',
    'Not set up',
  ] );
  expect( app.textContent ).toContain( openAi );
  expect( app.textContent ).not.toContain( google );

  await act( async () => card( 'google' ).click() );
  expect( app.textContent ).not.toContain( openAi );
  expect(
    app.querySelector( 'a[href="https://google.test/keys"]' )
  ).not.toBeNull();
  // Nothing to test yet.
  expect( app.textContent ).not.toContain( 'Test the key' );

  await typeIn( control( app, 'ai.providers.google.api_key' ), 'new' );
  expect( status( 'google' ) ).toBe( 'Not saved yet' );
  await click( app, 'Save changes' );

  // The key of the other one is not touched.
  expect( writes() ).toEqual( [
    {
      'ai.default_provider': 'google',
      'ai.providers.google.api_key': 'new',
    },
  ] );
} );

test.each( [
  [ true, 'The key works. The list has 2 models.' ],
  [ false, 'The provider did not accept the key, or did not answer.' ],
] )(
  'testing a saved key asks the provider itself (%s)',
  async ( dynamic, text ) => {
    const app = await open( 'providers' );
    send.mockResolvedValue( {
      models: [
        { id: 'a', name: 'A' },
        { id: 'b', name: 'B' },
      ],
      dynamic,
    } );

    await click( app, 'Test the key and get its models' );
    await waitForText( app, text );
    expect( send.mock.calls.pop()[ 0 ] ).toBe(
      '/ai/models/openai?refresh=true'
    );

    // The one typed is not the one that is saved.
    await typeIn( control( app, 'ai.providers.openai.api_key' ), 'new' );
    expect( app.textContent ).not.toContain( text );
    expect( app.textContent ).toContain( 'Save the new key first.' );
    await click( app, 'Discard' );
  }
);

test( 'the options of Pro are locked in a panel of weDocs only while Pro is not there', async () => {
  const locked =
    '[data-testid="wedocs-setting-general.docs_url_structure-locked"]';

  expect( ( await open( 'general' ) ).querySelector( locked ) ).not.toBeNull();

  const boot = window.wedocsBoot!;
  window.wedocsBoot = { ...boot, isPro: true };
  expect( ( await open( 'general' ) ).querySelector( locked ) ).toBeNull();
  window.wedocsBoot = boot;
} );

test( 'with the dark look chosen, a template without one says so', async () => {
  const app = await open( 'looks' );
  const template = ( name: string ) =>
    app.querySelector(
      `label:has( [data-testid="wedocs-setting-templates.home-${ name }"] )`
    )!.textContent;

  expect( template( 'cards' ) ).toBe( 'Cards' );
  await act( async () =>
    app
      .querySelector< HTMLElement >(
        '[data-testid="wedocs-setting-templates.scheme-dark"]'
      )!
      .click()
  );
  expect( template( 'cards' ) ).toBe( 'CardsLight only' );
  expect( template( 'tiles' ) ).toBe( 'Tiles' );
  await click( app, 'Discard' );
} );

test( 'a panel the user may not see says so and has no form', async () => {
  const app = await render(
    <Providers>
      <MemoryRouter>
        <SettingsForm group="locked" title="Locked" />
      </MemoryRouter>
    </Providers>
  );
  await waitForText( app, 'For administrators only' );
  expect( app.querySelector( 'form' ) ).toBeNull();
} );

test( 'a number outside its limits is told which ones fit', async () => {
  const app = await open( 'general' );
  send.mockRejectedValueOnce( {
    message: 'Invalid parameter(s): values',
    data: {
      params: { values: 'values[general.columns] is not of type integer.' },
    },
  } );

  await typeIn( control( app, 'general.columns' ), '' );
  await click( app, 'Save changes' );
  expect( app.textContent ).toContain( 'Enter a whole number from 2 to 4.' );
  await click( app, 'Discard' );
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
