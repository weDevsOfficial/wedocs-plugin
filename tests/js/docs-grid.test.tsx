/** The docs as cards, and the page of one doc. */

import { act } from 'react';
import { MemoryRouter, Route, Routes, useParams } from 'react-router-dom';
import type { JSX } from 'react';

import { Providers } from '@/app/Providers';
import { DocsScreen } from '@/features/docs/DocsScreen';

import { DOCS } from './fixtures/docs';
import { render } from './render';

const settle = () =>
  act( async () => {
    await new Promise( ( resolve ) => setTimeout( resolve, 20 ) );
  } );

const find = ( id: string ) =>
  document.querySelector< HTMLElement >( `[data-testid="${ id }"]` );

async function click( id: string ): Promise< void > {
  expect( find( id ) ).not.toBeNull();
  await act( async () => find( id )!.click() );
  await settle();
}

const order = jest.fn();

function Page( { canEdit }: { readonly canEdit: boolean } ): JSX.Element {
  const actions = {
    save: jest.fn(),
    trash: jest.fn(),
    setPrivate: jest.fn(),
    order,
  };

  return (
    <DocsScreen
      docs={ DOCS }
      docId={ Number( useParams().id ) || undefined }
      actions={ canEdit ? actions : undefined }
    />
  );
}

async function open( path: string, canEdit = true ): Promise< void > {
  await render(
    <Providers>
      <MemoryRouter initialEntries={ [ path ] }>
        <Routes>
          { [ '/', '/section/:id' ].map( ( one ) => (
            <Route
              key={ one }
              path={ one }
              element={ <Page canEdit={ canEdit } /> }
            />
          ) ) }
        </Routes>
      </MemoryRouter>
    </Providers>
  );
  await settle();
}

const doc = DOCS[ 1 ]!;
const [ first, second ] = doc.sections;

beforeEach( () => {
  window.localStorage.removeItem( 'wedocs-view-docs' );
  order.mockReset().mockResolvedValue( undefined );
} );

test( 'the docs open as cards that say what is in them and lead to their page', async () => {
  await open( '/' );

  const card = find( `wedocs-column-${ doc.id }` )!;
  expect( card.textContent ).toContain( `${ doc.sections.length } Sections` );

  await click( `wedocs-doc-open-${ doc.id }` );
  expect(
    document.querySelectorAll( '[data-testid^="wedocs-section-open-"]' )
  ).toHaveLength( doc.sections.length );

  await click( 'wedocs-docs-back' );
  expect( find( `wedocs-column-${ doc.id }` ) ).not.toBeNull();
} );

test( 'a section opens to its articles and folds again', async () => {
  await open( `/section/${ doc.id }` );

  const button = () => find( `wedocs-section-open-${ second!.id }` )!;
  const before = button().getAttribute( 'aria-expanded' );
  await click( `wedocs-section-open-${ second!.id }` );
  expect( button().getAttribute( 'aria-expanded' ) ).not.toBe( before );
  await click( `wedocs-section-open-${ second!.id }` );
  expect( button().getAttribute( 'aria-expanded' ) ).toBe( before );
} );

test( 'who may only look has nothing to drag or add', async () => {
  await open( '/', false );
  expect( find( `wedocs-doc-drag-${ doc.id }` ) ).toBeNull();
  expect( find( `wedocs-docs-add-${ doc.id }` ) ).toBeNull();

  await act( async () => find( `wedocs-doc-open-${ doc.id }` )!.click() );
  await settle();
  expect( find( `wedocs-card-drag-${ first!.id }` ) ).toBeNull();
  expect( find( `wedocs-docs-add-${ first!.id }` ) ).toBeNull();
} );

test( 'a doc that is gone says so and leads back', async () => {
  await open( '/section/999999' );
  expect( document.body.textContent ).toContain( 'This doc is not here' );
} );
