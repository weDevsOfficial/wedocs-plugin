/** The docs as cards, and the page of one doc. */

import { act } from 'react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import type { JSX } from 'react';

import { Providers } from '@/app/Providers';
import { DocsScreen } from '@/features/docs/DocsScreen';
import { useDocAddress } from '@/features/docs/useDocAddress';
import { orderAmongAll } from '@/features/docs/model';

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
const trash = jest.fn( async () => {} );
let docs = DOCS;

function Page( { canEdit }: { readonly canEdit: boolean } ): JSX.Element {
  const actions = {
    save: jest.fn(),
    trash,
    setPrivate: jest.fn(),
    order,
  };

  return (
    <DocsScreen
      docs={ docs }
      docId={ useDocAddress( docs ).docId }
      actions={ canEdit ? actions : undefined }
    />
  );
}

async function open( path: string, canEdit = true ): Promise< void > {
  await render(
    <Providers>
      <MemoryRouter initialEntries={ [ path ] }>
        <Routes>
          { [ '/docs', '/docs/:id' ].map( ( one ) => (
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
  docs = DOCS;
  window.localStorage.removeItem( 'wedocs-view-docs' );
  order.mockReset().mockResolvedValue( undefined );
} );

test( 'the docs open as cards that say what is in them and lead to their page', async () => {
  await open( '/docs' );

  const card = find( `wedocs-column-${ doc.id }` )!;
  expect( card.textContent ).toContain( `${ doc.sections.length } Sections` );

  await click( `wedocs-doc-open-${ doc.id }` );
  expect(
    document.querySelectorAll( '[data-testid^="wedocs-section-open-"]' )
  ).toHaveLength( doc.sections.length );

  await click( 'wedocs-docs-back' );
  expect( find( `wedocs-column-${ doc.id }` ) ).not.toBeNull();
} );

test( 'the sections and articles of a card lead to its page too', async () => {
  await open( '/docs' );
  const contents = find( `wedocs-doc-contents-${ doc.id }` )!;
  expect( contents.textContent ).toMatch( /Sections?.*Articles?/ );

  await click( `wedocs-doc-contents-${ doc.id }` );
  expect( find( `wedocs-doc-contents-${ doc.id }` ) ).toBeNull();
  expect( document.body.textContent ).toContain( first!.title );
} );

test( 'a section opens to its articles and folds again', async () => {
  await open( `/docs/${ doc.id }` );

  const button = () => find( `wedocs-section-open-${ second!.id }` )!;
  const before = button().getAttribute( 'aria-expanded' );
  await click( `wedocs-section-open-${ second!.id }` );
  expect( button().getAttribute( 'aria-expanded' ) ).not.toBe( before );
  await click( `wedocs-section-open-${ second!.id }` );
  expect( button().getAttribute( 'aria-expanded' ) ).toBe( before );
} );

test( 'a row says how many articles are in it at any depth, and stands in for its level', async () => {
  // Doc and section are the first two of the seven levels.
  const chain = [ 3, 4, 5, 6, 7 ].map( ( level ) => ( {
    id: 9000 + level,
    title: `Level ${ level }`,
    status: level === 7 ? ( 'draft' as const ) : ( 'publish' as const ),
    editUrl: '#',
    parent: level === 3 ? first!.id : 9000 + level - 1,
    modified: '2026-12-02T10:00:00+00:00',
  } ) );
  docs = [ { ...doc, sections: [ { ...first!, articles: chain } ] } ];
  await open( `/docs/${ doc.id }` );

  const inside = ( level: number ) =>
    find( `wedocs-docs-fold-${ 9000 + level }` )?.textContent;
  expect( [ 3, 4, 5, 6, 7 ].map( inside ) ).toEqual( [
    '4',
    '3',
    '2',
    '1',
    undefined,
  ] );

  const last = find( 'wedocs-docs-article-9007' )!;
  expect( last.textContent ).toContain( 'Draft' );
  expect( last.textContent ).toContain( 'Updated on Dec 2, 2026' );
  // Four lists around it, one inside the other.
  expect(
    find( 'wedocs-docs-article-9003' )!
      .closest( 'li' )!
      .querySelectorAll( 'ul' )
  ).toHaveLength( 4 );

  // It folds with all that is in it.
  await click( 'wedocs-docs-fold-9004' );
  expect( find( 'wedocs-docs-article-9004' ) ).not.toBeNull();
  expect( find( 'wedocs-docs-article-9005' ) ).toBeNull();
  await click( 'wedocs-docs-fold-9004' );
  expect( find( 'wedocs-docs-article-9007' ) ).not.toBeNull();

  // Without weDocs Pro an article of the section can hold one, and those below it cannot.
  await click( 'wedocs-doc-menu-9003' );
  expect( find( 'wedocs-action-add' ) ).not.toBeNull();
  expect( find( 'wedocs-action-add-pro' ) ).toBeNull();
  await act( async () => find( 'wedocs-action-quick-edit' )!.click() );
  await settle();
  await click( 'wedocs-form-cancel' );
  await click( 'wedocs-doc-menu-9004' );
  expect( find( 'wedocs-action-add' ) ).toBeNull();
  expect( find( 'wedocs-action-add-pro' ) ).not.toBeNull();
} );

test( 'who may only look has nothing to drag or add', async () => {
  await open( '/docs', false );
  expect( find( `wedocs-doc-drag-${ doc.id }` ) ).toBeNull();
  expect( find( `wedocs-docs-add-${ doc.id }` ) ).toBeNull();

  await act( async () => find( `wedocs-doc-open-${ doc.id }` )!.click() );
  await settle();
  expect( find( `wedocs-card-drag-${ first!.id }` ) ).toBeNull();
  expect( find( `wedocs-docs-add-${ first!.id }` ) ).toBeNull();
} );

test( 'the docs of one page keep their places among all docs when they are sorted', () => {
  // Page 2 of a site with six docs, three to a page: 4 and 6 change places.
  expect( orderAmongAll( [ 1, 2, 3, 4, 5, 6 ], [ 6, 5, 4 ] ) ).toEqual( [
    1, 2, 3, 6, 5, 4,
  ] );
  // Not side by side among all: a filter was on.
  expect( orderAmongAll( [ 1, 2, 3, 4, 5 ], [ 5, 1 ] ) ).toEqual( [
    5, 2, 3, 4, 1,
  ] );
} );

test( 'no article moves while a search hides others', async () => {
  await open( `/docs/${ doc.id }` );
  const handles = () =>
    document.querySelectorAll( '[data-testid^="wedocs-docs-article-drag-"]' )
      .length;
  const before = handles();
  expect( before ).toBeGreaterThan( 0 );

  const search = find( 'wedocs-admin-search' ) as HTMLInputElement;
  await act( async () => {
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( search, 'a' );
    search.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  } );
  await settle();

  expect( handles() ).toBe( 0 );
} );

test( 'a doc that is gone says so and leads back', async () => {
  await open( '/docs/999999' );
  expect( document.body.textContent ).toContain( 'This doc is not here' );
} );

test( 'the page of a doc closes when the doc goes to Trash', async () => {
  docs = DOCS.map( ( one ) => ( { ...one, editUrl: '/edit' } ) );
  await open( `/docs/${ doc.id }` );
  await click( `wedocs-doc-menu-${ doc.id }` );
  await click( 'wedocs-action-trash' );
  await click( 'wedocs-confirm-yes' );

  expect( trash ).toHaveBeenCalledWith( doc.id );
  expect( find( `wedocs-column-${ doc.id }` ) ).not.toBeNull();
} );

test( 'a card moved on page 2 is saved with the order of every doc', async () => {
  const ids = Array.from( { length: 25 }, ( _, place ) => 1000 + place );
  docs = ids.map( ( id ) => ( { ...DOCS[ 1 ]!, id, editUrl: '/edit' } ) );
  order.mockReset().mockResolvedValue( undefined );
  jest
    .spyOn( Element.prototype, 'getBoundingClientRect' )
    .mockImplementation( function ( this: Element ) {
      const card = this.closest( '[data-testid^="wedocs-column-"]' );
      const place = card
        ? [
            ...document.querySelectorAll( '[data-testid^="wedocs-column-"]' ),
          ].indexOf( card )
        : 0;

      return new DOMRect( place * 300, 0, 280, 200 );
    } );
  await open( '/docs' );
  await click( 'wedocs-pager-2' );

  const press = async ( code: string ) => {
    await act( async () => {
      // eslint-disable-next-line @wordpress/no-global-active-element -- a key goes to whatever has the focus.
      ( document.activeElement ?? document.body ).dispatchEvent(
        new KeyboardEvent( 'keydown', {
          code,
          bubbles: true,
          cancelable: true,
        } )
      );
    } );
    await settle();
  };

  act( () => find( `wedocs-doc-drag-${ ids[ 20 ] }` )!.focus() );
  await press( 'Space' );
  await press( 'ArrowRight' );
  await press( 'Space' );
  jest.restoreAllMocks();

  expect( order ).toHaveBeenCalledWith( [
    ...ids.slice( 0, 20 ),
    ids[ 21 ],
    ids[ 20 ],
    ...ids.slice( 22 ),
  ] );
} );

test( 'the address of a section is the page of its doc with that section open, and no panel', async () => {
  const seen = jest.fn();
  Element.prototype.scrollIntoView = seen;
  await open( `/docs/${ second!.id }` );

  const isOpen = ( id: number ) =>
    find( `wedocs-section-open-${ id }` )!.getAttribute( 'aria-expanded' );
  expect( isOpen( second!.id ) ).toBe( 'true' );
  expect( isOpen( first!.id ) ).toBe( 'false' );
  expect( seen ).toHaveBeenCalled();
  expect( find( 'wedocs-panel' ) ).toBeNull();
} );
