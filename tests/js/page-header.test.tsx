/** The header every screen shares draws the parts a screen passes and no others. */

import { act } from 'react';

import { HeaderMenu } from '@/shared/components/HeaderMenu';
import { PageHeader } from '@/shared/components/PageHeader';

import { render } from './render';

test( 'a header with only a title has no field, no button and no pill row', async () => {
  const header = await render( <PageHeader title="Dashboard" /> );

  expect( header.querySelector( 'h1' )!.textContent ).toBe( 'Dashboard' );
  expect( header.querySelector( 'input, button, a, p' ) ).toBeNull();
  expect( header.querySelector( 'header' )!.children ).toHaveLength( 1 );
} );

test( 'the parts a screen passes are there, and the search has a name', async () => {
  const onChange = jest.fn();
  const header = await render(
    <PageHeader
      title="Docs"
      search={ { label: 'Search docs', value: '', onChange } }
      actions={ <button>New doc</button> }
    >
      <HeaderMenu
        label="Sort"
        options={ [
          [ 'site', 'Order on the site' ],
          [ 'title', 'Title' ],
        ] }
        value="title"
        onChange={ () => {} }
      />
    </PageHeader>
  );
  const input = header.querySelector( 'input' )!;

  expect( input.getAttribute( 'aria-label' ) ).toBe( 'Search docs' );
  // A choice other than the default is written on the pill.
  expect(
    [ ...header.querySelectorAll( 'button' ) ].map( ( b ) => b.textContent )
  ).toEqual( [ 'New doc', 'Sort:Title' ] );

  act( () => {
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( input, 'key' );
    input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  } );
  expect( onChange ).toHaveBeenCalledWith( 'key' );
} );
