/** The icon of a doc or a section: who is offered one, and the dialog that finds, saves and removes it. */

import { act } from 'react';
import { createMemoryRouter, RouterProvider } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import { DocsScreen } from '@/features/docs/DocsScreen';
import type { Doc } from '@/features/docs/types';
import { request } from '@/shared/utils/request';

import { DOCS } from './fixtures/docs';
import { render } from './render';

jest.mock( '@/shared/utils/request', () => ( {
  ...jest.requireActual( '@/shared/utils/request' ),
  request: jest.fn(),
} ) );

const ICONS = [
  {
    name: 'rocket',
    words: 'start guide',
    shapes: [
      [ 'path', { d: 'M1 1' } ],
      [ 'script', {} ],
    ],
  },
  {
    name: 'credit-card',
    words: 'money payment',
    shapes: [ [ 'circle', { r: '3' } ] ],
  },
  {
    name: 'hugeicons:rocket',
    words: 'start guide',
    shapes: [ [ 'path', { d: 'M9 9' } ] ],
  },
];

const billing = { ...DOCS[ 1 ]!, editUrl: 'https://example.test/' };
const [ plans, invoices ] = billing.sections;

const find = ( id: string ) =>
  document.querySelector< HTMLElement >( `[data-testid="${ id }"]` );

const settle = () =>
  act( async () => {
    await new Promise( ( resolve ) => setTimeout( resolve, 20 ) );
  } );

async function click( id: string ): Promise< void > {
  expect( find( id ) ).not.toBeNull();
  await act( async () => find( id )!.click() );
  await settle();
}

async function type( text: string ): Promise< void > {
  const field = find( 'wedocs-form-search' ) as HTMLInputElement;
  await act( async () => {
    // React listens to the setter of the element itself.
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( field, text );
    field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  } );
}

const iconsShown = () =>
  [ ...document.querySelectorAll( '[data-testid^="wedocs-icon-"]' ) ].map(
    ( icon ) => icon.getAttribute( 'aria-label' )
  );

const save = jest.fn();

// The router makes one for each step, and jsdom has none.
beforeAll( () => {
  globalThis.Request = class {
    constructor(
      readonly url: string,
      { signal }: RequestInit
    ) {
      Object.assign( this, { signal, method: 'GET' } );
    }
  } as unknown as typeof Request;
} );

async function show( doc: Doc ): Promise< void > {
  const actions = {
    save,
    trash: jest.fn(),
    setPrivate: jest.fn(),
    order: jest.fn(),
  };
  const router = createMemoryRouter( [
    { path: '*', element: <DocsScreen docs={ [ doc ] } actions={ actions } /> },
  ] );

  await render(
    <Providers>
      <RouterProvider router={ router } />
    </Providers>
  );
  await settle();
}

beforeEach( () => {
  window.localStorage.setItem( 'wedocs-view-docs', 'board' );
  save.mockReset().mockResolvedValue( 1 );
} );

test( 'the icons are asked for when the dialog opens, and again after an error', async () => {
  ( request as jest.Mock ).mockRejectedValueOnce( { message: 'Down' } );
  await show( billing );
  expect( request ).not.toHaveBeenCalled();

  await click( `wedocs-card-menu-${ invoices!.id }` );
  await click( 'wedocs-action-icon' );
  expect( find( 'wedocs-form' )!.textContent ).toContain( 'Down' );

  ( request as jest.Mock ).mockResolvedValueOnce( ICONS );
  await click( 'wedocs-retry' );
  expect( iconsShown() ).toEqual( [ 'rocket', 'credit-card' ] );
} );

test( 'an icon is found and saved; a refusal keeps the dialog with what was chosen', async () => {
  await show( billing );
  await click( `wedocs-doc-menu-${ billing.id }` );
  await click( 'wedocs-action-icon' );
  expect( find( 'wedocs-form-remove' ) ).toBeNull();
  expect( find( 'wedocs-form-save' ) ).toHaveProperty( 'disabled', true );

  await type( 'nothing like it' );
  expect( iconsShown() ).toEqual( [] );
  await click( 'wedocs-form-search-clear' );
  expect( iconsShown() ).toHaveLength( 2 );
  await type( 'money' );
  expect( iconsShown() ).toEqual( [ 'credit-card' ] );
  await type( '' );
  act( () => find( 'wedocs-icon-credit-card' )!.focus() );
  await click( 'wedocs-icon-credit-card' );
  // The Tab key still reaches the icons when the one it was on is not found.
  await type( 'start' );
  expect( find( 'wedocs-icon-rocket' )!.tabIndex ).toBe( 0 );

  save.mockRejectedValueOnce( { message: 'Not allowed' } );
  await click( 'wedocs-form-save' );
  expect( find( 'wedocs-form' )!.textContent ).toContain( 'Not allowed' );
  await click( 'wedocs-form-save' );
  expect( save.mock.calls ).toEqual( [
    [ billing.id, { icon: 'credit-card' } ],
    [ billing.id, { icon: 'credit-card' } ],
  ] );
  expect( find( 'wedocs-form' ) ).toBeNull();
} );

test( 'an icon can come from the other set, which is open again for the next doc', async () => {
  await show( { ...billing, sections: [ { ...plans!, icon: 'rocket' } ] } );
  await click( `wedocs-doc-menu-${ billing.id }` );
  await click( 'wedocs-action-icon' );
  expect( iconsShown() ).toEqual( [ 'rocket', 'credit-card' ] );

  await click( 'wedocs-form-set-hugeicons' );
  expect( iconsShown() ).toEqual( [ 'rocket' ] );
  expect( find( 'wedocs-icon-rocket' ) ).toBeNull();
  // The name of the set finds nothing: every icon here would match.
  await type( 'hugeicons' );
  expect( iconsShown() ).toEqual( [] );
  await type( 'start' );
  await click( 'wedocs-icon-hugeicons:rocket' );
  await click( 'wedocs-form-save' );
  expect( save.mock.calls ).toEqual( [
    [ billing.id, { icon: 'hugeicons:rocket' } ],
  ] );

  const pressed = ( set: string ) =>
    find( `wedocs-form-set-${ set }` )!.getAttribute( 'aria-pressed' );

  await click( `wedocs-doc-menu-${ billing.id }` );
  await click( 'wedocs-action-icon' );
  expect( pressed( 'hugeicons' ) ).toBe( 'true' );
  await click( 'wedocs-form-cancel' );

  // One that has an icon opens with the set of that one.
  await click( `wedocs-card-menu-${ plans!.id }` );
  await click( 'wedocs-action-icon' );
  expect( pressed( 'lucide' ) ).toBe( 'true' );
  window.localStorage.removeItem( 'wedocs-icon-set' );
} );

test( 'a chosen icon is drawn from known tags only, and is marked and removed in the dialog', async () => {
  await show( {
    ...billing,
    sections: [ { ...plans!, icon: 'rocket' } ],
  } );
  const card = find( `wedocs-card-${ plans!.id }` )!;
  expect( card.querySelector( 'path[d="M1 1"]' ) ).not.toBeNull();
  expect( card.querySelector( 'script' ) ).toBeNull();

  await click( `wedocs-card-menu-${ plans!.id }` );
  await click( 'wedocs-action-icon' );
  expect( find( 'wedocs-icon-rocket' )!.getAttribute( 'aria-pressed' ) ).toBe(
    'true'
  );
  await click( 'wedocs-form-remove' );
  expect( save.mock.calls ).toEqual( [ [ plans!.id, { icon: '' } ] ] );
} );

test( 'no icon is offered for what the user may not edit, nor for an article', async () => {
  await show( {
    ...billing,
    editUrl: null,
    sections: [ { ...plans!, editUrl: null }, invoices! ],
  } );

  for ( const menu of [
    `wedocs-doc-menu-${ billing.id }`,
    `wedocs-card-menu-${ plans!.id }`,
  ] ) {
    await click( menu );
    expect( find( 'wedocs-action-quick-edit' ) ).not.toBeNull();
    expect( find( 'wedocs-action-icon' ) ).toBeNull();
    await click( menu );
  }

  await act( async () =>
    document
      .querySelector< HTMLElement >(
        `[data-testid="wedocs-card-${ invoices!.id }"] button[title]`
      )!
      .click()
  );
  await settle();
  expect( find( 'wedocs-panel-icon' ) ).not.toBeNull();
  await click( `wedocs-doc-menu-${ invoices!.articles[ 0 ]!.id }` );
  expect( find( 'wedocs-action-quick-edit' ) ).not.toBeNull();
  expect( find( 'wedocs-action-icon' ) ).toBeNull();
} );
