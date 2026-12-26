/** The dialog with the title and the address of a doc, a section or an article. */

import { act } from 'react';
import { createMemoryRouter, RouterProvider } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import { EntryDialog } from '@/features/docs/EntryDialog';
import type { Entry } from '@/features/docs/types';

import { DOCS } from './fixtures/docs';
import { render } from './render';

const section = { ...DOCS[ 1 ]!.sections[ 0 ]!, parent: DOCS[ 1 ]!.id };

const find = ( id: string ) =>
  document.querySelector< HTMLElement >( `[data-testid="${ id }"]` );

async function click( id: string ): Promise< void > {
  await act( async () => {
    find( id )!.click();
    await new Promise( ( resolve ) => setTimeout( resolve, 20 ) );
  } );
}

const value = ( id: string ) => ( find( id ) as HTMLInputElement ).value;

async function type( id: string, text: string ): Promise< void > {
  await act( async () => {
    // React listens to the setter of the element itself.
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( find( id ), text );
    find( id )!.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  } );
}

const save = jest.fn();
const close = jest.fn();

async function open( entry: Entry ): Promise< void > {
  const router = createMemoryRouter( [
    {
      path: '/',
      element: (
        <EntryDialog
          open
          type="section"
          entry={ entry }
          parent={ 0 }
          docs={ DOCS }
          onSave={ save }
          onClose={ close }
        />
      ),
    },
  ] );

  await render(
    <Providers>
      <RouterProvider router={ router } />
    </Providers>
  );
}

beforeEach( () => {
  save.mockReset().mockResolvedValue( 1 );
  close.mockReset();
} );

test( 'what stands in for a missing title is not in the field, and is never saved', async () => {
  await open( { ...section, title: '(no title)', isUntitled: true } );
  expect( value( 'wedocs-form-title' ) ).toBe( '' );

  await type( 'wedocs-form-slug', 'billing-plans' );
  await click( 'wedocs-form-save' );
  expect( save.mock.calls ).toEqual( [
    [ section.id, { slug: 'billing-plans' } ],
  ] );
} );

test( 'a title cannot be taken away', async () => {
  await open( section );
  await type( 'wedocs-form-title', ' ' );
  await click( 'wedocs-form-save' );

  expect( save ).not.toHaveBeenCalled();
  expect( find( 'wedocs-form' )!.textContent ).toContain(
    'A title is required.'
  );
} );
