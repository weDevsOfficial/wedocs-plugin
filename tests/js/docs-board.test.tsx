/**
 * The Docs screen: moving a section by keyboard, by the menu and what each
 * tells the caller and a screen reader; empty, long and missing content.
 */

import { dispatch, select } from '@wordpress/data';
import { act } from 'react';
import { MemoryRouter, useLocation } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import { DocsScreen } from '@/features/docs/DocsScreen';
import type { Doc, DocStatus } from '@/features/docs/types';
import { CAPS } from '@/shared/hooks/useCan';
import { meStore } from '@/stores/me';

import { DOCS, EXTREME_DOCS } from './fixtures/docs';
import { render, unmountAll } from './render';

const [ started, billing, developer ] = DOCS as [ Doc, Doc, Doc ];
const [ plans, invoices, refunds, payment ] = billing.sections.map(
  ( { id } ) => id
) as [ number, number, number, number ];

const show = ( docs: readonly Doc[] | undefined, onMove?: jest.Mock ) =>
  render(
    <Providers>
      <MemoryRouter>
        <DocsScreen docs={ docs } onMoveSection={ onMove } />
      </MemoryRouter>
    </Providers>
  );

const wait = ( time = 20 ) =>
  act( async () => {
    await new Promise( ( resolve ) => setTimeout( resolve, time ) );
  } );

const button = ( name: string ) => {
  const found = [ ...document.querySelectorAll( 'button' ) ].find(
    ( item ) =>
      ( item.getAttribute( 'aria-label' ) ?? item.textContent ) === name
  );
  expect( found ).toBeDefined();
  return found!;
};

async function click( element: HTMLElement ): Promise< void > {
  await act( async () => element.click() );
  await wait();
}

// eslint-disable-next-line @wordpress/no-global-active-element -- a key goes to whatever has the focus.
const focused = () => document.activeElement ?? document.body;

async function press( ...codes: string[] ): Promise< void > {
  for ( const code of codes ) {
    await act( async () => {
      focused().dispatchEvent(
        new KeyboardEvent( 'keydown', {
          code,
          bubbles: true,
          cancelable: true,
        } )
      );
    } );
    await wait();
  }
}

const announced = () =>
  document.querySelector( '.sr-only[aria-live="assertive"]' )!.textContent;

// jsdom lays nothing out. This gives the columns and the cards the places they
// have on the board, so dnd-kit can tell what is beside and below what.
let pickedUp: DOMRect;

beforeEach( () => {
  jest
    .spyOn( Element.prototype, 'getBoundingClientRect' )
    .mockImplementation( function ( this: Element ) {
      const column = this.closest( 'section' );
      const columns = [ ...document.querySelectorAll( 'section' ) ];
      const left = columns.indexOf( column as HTMLElement ) * 340;

      if ( this === column ) {
        return new DOMRect( left, 0, 298, 700 );
      }
      if ( column && this.matches( 'section > ul > li' ) ) {
        const index = [ ...this.parentElement!.children ].indexOf( this );
        return new DOMRect( left, 70 + index * 150, 298, 140 );
      }
      return this.closest( '.bg-lifted' ) || this.querySelector( '.bg-lifted' )
        ? pickedUp
        : new DOMRect();
    } );
} );

afterEach( () => jest.restoreAllMocks() );

async function pickUp( title: string ): Promise< void > {
  const handle = button( `Drag ${ title }` );
  pickedUp = handle.closest( 'li' )!.getBoundingClientRect();
  act( () => handle.focus() );
  await press( 'Space' );
}

test( 'an old address shows its doc alone, until the user searches', async () => {
  const columns = () =>
    document.querySelectorAll( '[data-testid^="wedocs-column-"]' ).length;
  const open = ( id: number ) =>
    render(
      <Providers>
        <MemoryRouter initialEntries={ [ `/docs/${ id }` ] }>
          <DocsScreen docs={ DOCS } />
        </MemoryRouter>
      </Providers>
    );

  await open( billing.id );
  const search = document.querySelector< HTMLInputElement >(
    '[data-testid="wedocs-admin-search"]'
  )!;
  expect( columns() ).toBe( 1 );
  expect( search.value ).toBe( billing.title );

  await act( async () => {
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( search, '' );
    search.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  } );
  expect( columns() ).toBe( DOCS.length );
  await unmountAll();

  // One that is gone.
  await open( 999999 );
  expect( columns() ).toBe( DOCS.length );
} );

test( 'an open section is in the address, and closing it goes back to the list', async () => {
  let address = '';
  const Address = () => {
    address = useLocation().pathname;
    return null;
  };
  const open = ( path: string ) =>
    render(
      <Providers>
        <MemoryRouter initialEntries={ [ path ] }>
          <DocsScreen docs={ DOCS } />
          <Address />
        </MemoryRouter>
      </Providers>
    );
  const panel = () => document.querySelector( '[data-testid="wedocs-panel"]' );
  const close = () =>
    act( async () =>
      document
        .querySelector< HTMLElement >( '[data-testid="wedocs-panel-close"]' )!
        .click()
    );

  await open( `/docs/${ invoices }` );
  expect( panel()?.textContent ).toContain( 'Invoices' );
  await close();
  expect( address ).toBe( '/docs' );
  await unmountAll();

  await open( '/docs' );
  expect( panel() ).toBeNull();
  await act( async () => button( 'Invoices' ).click() );
  expect( address ).toBe( `/docs/${ invoices }` );
  expect( panel() ).not.toBeNull();
  await close();
  expect( address ).toBe( '/docs' );
} );

test( 'the keyboard moves a section within its doc and says so', async () => {
  const onMove = jest.fn();
  await show( DOCS, onMove );

  await pickUp( 'Invoices' );
  expect( announced() ).toBe(
    'Picked up Invoices. Position 2 of 4 in Billing.'
  );

  await press( 'ArrowDown' );
  expect( announced() ).toBe( 'Invoices is over position 3 of 4 in Billing.' );
  expect( onMove ).not.toHaveBeenCalled();

  await press( 'Space' );
  expect( announced() ).toBe(
    'Invoices was moved to position 3 of 4 in Billing.'
  );
  expect( onMove.mock.calls ).toEqual( [
    [ invoices, billing.id, [ plans, refunds, invoices, payment ] ],
  ] );
} );

const landings = () =>
  [ ...document.querySelectorAll( '[data-testid="wedocs-dashed-place"]' ) ].map(
    ( place ) => place.querySelector( ':scope > span' )?.textContent ?? ''
  );

test( 'the place where a section would land in its own doc says so', async () => {
  await show( DOCS, jest.fn() );

  await pickUp( 'Invoices' );
  expect( landings() ).toEqual( [ 'Drop here' ] );
  await press( 'ArrowDown' );
  expect( landings() ).toEqual( [ 'Drop here' ] );
  await press( 'Escape' );
  expect( landings() ).toEqual( [] );
} );

test( 'the keyboard moves a section into another doc, with its old place marked on the way', async () => {
  const onMove = jest.fn();
  await show( DOCS, onMove );

  await pickUp( 'Invoices' );
  await press( 'ArrowRight' );
  expect( announced() ).toBe(
    'Invoices is over position 2 of 4 in Developer docs.'
  );
  // Dashed: the old place in Billing and the target in Developer docs.
  const dashed = [
    ...document.querySelectorAll( '[data-testid="wedocs-dashed-place"]' ),
  ].map( ( place ) =>
    place.closest( 'section' )!.getAttribute( 'aria-label' )
  );
  expect( dashed ).toEqual( [ 'Billing', 'Developer docs' ] );
  expect( landings() ).toEqual( [ '', 'Drop here' ] );

  await press( 'Space' );
  const [ first, ...rest ] = developer.sections.map( ( { id } ) => id );
  expect( onMove.mock.calls ).toEqual( [
    [ invoices, developer.id, [ first, invoices, ...rest ] ],
  ] );
} );

test( 'a doc without sections takes one', async () => {
  const onMove = jest.fn();
  const empty = { ...developer, sections: [] };
  await show( [ billing, empty ], onMove );

  await pickUp( 'Refunds' );
  await press( 'ArrowRight' );
  expect( announced() ).toBe(
    'Refunds is over position 1 of 1 in Developer docs.'
  );
  await press( 'Space' );
  expect( onMove.mock.calls ).toEqual( [ [ refunds, empty.id, [ refunds ] ] ] );
} );

test( 'Escape puts the section back and nothing is reported', async () => {
  const onMove = jest.fn();
  await show( DOCS, onMove );

  await pickUp( 'Invoices' );
  await press( 'ArrowRight', 'Escape' );

  expect( announced() ).toBe(
    'Move cancelled. Invoices is back in its place.'
  );
  expect( document.querySelector( 'svg.stroke-primary' ) ).toBeNull();
  expect( onMove ).not.toHaveBeenCalled();
} );

test( 'dropping a section where it was reports nothing', async () => {
  const onMove = jest.fn();
  await show( DOCS, onMove );

  await pickUp( 'Invoices' );
  await press( 'Space' );

  expect( onMove ).not.toHaveBeenCalled();
} );

const menuItem = ( name: string ) =>
  [ ...document.querySelectorAll< HTMLElement >( '[role="menuitem"]' ) ].find(
    ( item ) => item.textContent === name
  )!;

test( 'the menu moves a section up, down and into another doc', async () => {
  const onMove = jest.fn();
  await show( DOCS, onMove );

  await click( button( 'Actions for Invoices' ) );
  await click( menuItem( 'Move up' ) );
  expect( onMove ).toHaveBeenLastCalledWith( invoices, billing.id, [
    invoices,
    plans,
    refunds,
    payment,
  ] );
  expect( announced() ).toBe(
    'Invoices was moved to position 1 of 4 in Billing.'
  );

  await click( button( 'Actions for Invoices' ) );
  await click( menuItem( 'Move to' ) );
  await click( menuItem( 'Getting started' ) );
  expect( onMove ).toHaveBeenLastCalledWith( invoices, started.id, [
    ...started.sections.map( ( { id } ) => id ),
    invoices,
  ] );
  expect( announced() ).toBe(
    'Invoices was moved to position 5 of 5 in Getting started.'
  );
} );

test( 'the first section cannot go up', async () => {
  await show( DOCS, jest.fn() );
  await click( button( 'Actions for Plans and prices' ) );
  expect( menuItem( 'Move up' ).getAttribute( 'aria-disabled' ) ).toBe(
    'true'
  );
  expect( menuItem( 'Move down' ).getAttribute( 'aria-disabled' ) ).not.toBe(
    'true'
  );
} );

test( 'without a way to save a move, none is offered', async () => {
  const app = await show( DOCS );

  expect( app.querySelector( '[aria-label^="Drag "]' ) ).toBeNull();
  await click( button( 'Actions for Invoices' ) );
  expect( menuItem( 'Edit' ) ).toBeDefined();
  expect( menuItem( 'Move down' ) ).toBeUndefined();
} );

test( 'a doc without sections is a column that says so', async () => {
  const app = await show( EXTREME_DOCS, jest.fn() );
  const column = app.querySelector(
    'section[aria-label="A doc without sections"]'
  )!;

  expect( column.textContent ).toContain( 'No sections yet' );
  expect( column.querySelector( 'li' ) ).toBeNull();
  // The biggest column has all of its cards.
  expect(
    app.querySelectorAll( 'section:last-of-type li' ).length
  ).toBeGreaterThanOrEqual( 40 );
} );

test( 'a long title is cut to two lines and there in full, and a section without an editor has no name', async () => {
  const [ long, plain ] = EXTREME_DOCS[ 0 ]!.sections;
  expect( long!.title.length ).toBeGreaterThanOrEqual( 200 );

  await show( EXTREME_DOCS, jest.fn() );
  const title = button( long!.title );
  expect( title.getAttribute( 'title' ) ).toBe( long!.title );
  expect( title.querySelector( '.line-clamp-2' ) ).not.toBeNull();
  expect(
    button( plain!.title )
      .closest( 'li' )!
      .querySelector( '[data-slot="avatar"]' )
  ).toBeNull();
} );

test( 'a card opens the side panel with every article of the section', async () => {
  await show( DOCS, jest.fn() );
  await click( button( 'Invoices' ) );

  const panel = document.querySelector( '[role="dialog"]' )!;
  expect( panel.querySelector( 'h2' )!.textContent ).toBe( 'Invoices' );
  expect( panel.querySelectorAll( 'li' ) ).toHaveLength( 5 );
  expect( panel.querySelector( 'dl' )!.textContent ).toContain( 'Published' );
  await click( button( 'Close' ) );
} );

test( 'an article in the panel says how many are in it at any depth, and folds with them', async () => {
  // The doc and its section are the first two of the seven levels.
  const section = billing.sections[ 0 ]!;
  const articles = [ 3, 4, 5, 6, 7 ].map( ( level ) => ( {
    id: 9000 + level,
    title: `Level ${ level }`,
    status: 'publish' as const,
    editUrl: '#',
    parent: level === 3 ? section.id : 8999 + level,
  } ) );
  await show(
    [ { ...billing, sections: [ { ...section, articles } ] } ],
    jest.fn()
  );
  await click( button( section.title ) );

  const panel = document.querySelector( '[role="dialog"]' )!;
  const fold = ( level: number ) =>
    panel.querySelector< HTMLElement >(
      `[data-testid="wedocs-docs-fold-${ 9000 + level }"]`
    );
  expect(
    [ 3, 4, 5, 6, 7 ].map( ( level ) => fold( level )?.textContent )
  ).toEqual( [ '4', '3', '2', '1', undefined ] );

  await click( fold( 4 )! );
  expect( panel.querySelectorAll( 'li' ) ).toHaveLength( 2 );
  await click( fold( 4 )! );
  expect( panel.querySelectorAll( 'li' ) ).toHaveLength( 5 );
} );

test( 'without weDocs Pro an article of a section can hold one, and those deeper cannot', async () => {
  const section = billing.sections[ 0 ]!;
  const articles = [ 3, 4 ].map( ( level ) => ( {
    id: 9000 + level,
    title: `Level ${ level }`,
    status: 'publish' as const,
    editUrl: '#',
    parent: level === 3 ? section.id : 9003,
  } ) );
  const create = {
    save: jest.fn(),
    trash: jest.fn(),
    setPrivate: jest.fn(),
    order: jest.fn(),
  };
  await render(
    <Providers>
      <MemoryRouter>
        <DocsScreen
          docs={ [ { ...billing, sections: [ { ...section, articles } ] } ] }
          actions={ create }
        />
      </MemoryRouter>
    </Providers>
  );
  await click( button( section.title ) );
  const entry = ( id: string ) =>
    document.querySelector( `[data-testid="wedocs-action-${ id }"]` );

  await click( button( 'Actions for Level 3' ) );
  expect( entry( 'add' ) ).not.toBeNull();
  expect( entry( 'add-pro' ) ).toBeNull();
  await click( button( 'Actions for Level 3' ) );
  await wait( 300 );

  await click( button( 'Actions for Level 4' ) );
  expect( entry( 'add' ) ).toBeNull();
  expect( entry( 'add-pro' ) ).not.toBeNull();
} );

test( 'the list shows the same docs, and its menu moves too', async () => {
  const onMove = jest.fn();
  const app = await show( DOCS, onMove );
  await click( button( 'List' ) );

  expect( app.querySelector( 'section[aria-label="Billing"]' ) ).toBeNull();
  expect( app.querySelectorAll( 'details' ) ).toHaveLength( DOCS.length );

  await click( button( 'Actions for Invoices' ) );
  await click( menuItem( 'Move down' ) );
  expect( onMove ).toHaveBeenCalledWith( invoices, billing.id, [
    plans,
    refunds,
    invoices,
    payment,
  ] );
} );

test( 'while they load there is a skeleton, and with no docs no control that has nothing to work on', async () => {
  const loading = await show( undefined );
  expect(
    loading.querySelector( '[role="status"][aria-label="Loading"]' )
  ).not.toBeNull();
  expect( loading.querySelector( 'input, button' ) ).toBeNull();

  const empty = await show( [] );
  expect( empty.textContent ).toContain( 'No docs yet' );
  expect( empty.querySelector( 'input, button' ) ).toBeNull();
} );

test( 'Publish is offered only to who may publish; who edits can still switch to a draft', async () => {
  const me = select( meStore ).getMe();
  const actions = {
    save: jest.fn(),
    trash: jest.fn(),
    setPrivate: jest.fn(),
    order: jest.fn(),
  };
  const offered = async ( status: DocStatus ) => {
    const doc = { ...billing, status, editUrl: 'https://example.test/' };

    unmountAll();
    await render(
      <Providers>
        <MemoryRouter>
          <DocsScreen docs={ [ doc ] } actions={ actions } />
        </MemoryRouter>
      </Providers>
    );
    await click( button( 'Actions for Billing' ) );

    return document.querySelector( '[data-testid="wedocs-action-publish"]' )
      ?.textContent;
  };

  expect( await offered( 'draft' ) ).toBe( 'Publish' );

  await act( async () => {
    void dispatch( meStore ).setMe( {
      ...me,
      caps: me.caps.filter( ( cap ) => cap !== CAPS.PUBLISH_DOCS ),
    } );
  } );

  expect( await offered( 'draft' ) ).toBeUndefined();
  expect( await offered( 'publish' ) ).toBe( 'Switch to draft' );

  await act( async () => void dispatch( meStore ).setMe( me ) );
} );

// More docs than a page holds: the first page has 20, the second the rest.
const MANY = Array.from( { length: 25 }, ( _, index ): Doc => {
  const id = 9000 + index * 10;

  return {
    ...billing,
    id,
    title: `Manual ${ index + 1 }`,
    sections: [
      { ...billing.sections[ 0 ]!, id: id + 1, title: `Part ${ index + 1 }` },
    ],
  };
} );

const docsShown = ( app: HTMLElement ) =>
  [ ...app.querySelectorAll( '[data-testid^="wedocs-column-"] h2' ) ].map(
    ( { textContent } ) => textContent
  );

test.each( [ 'Board', 'List' ] )(
  '%s: a search looks through every page',
  async ( view ) => {
    const app = await show( MANY, jest.fn() );
    await click( button( view ) );
    expect( docsShown( app ) ).toHaveLength( 20 );
    expect( docsShown( app ) ).not.toContain( 'Manual 24' );

    const search = app.querySelector< HTMLInputElement >(
      'input[type="search"]'
    )!;
    await act( async () => {
      // React listens to the setter of the element itself.
      Object.getOwnPropertyDescriptor(
        HTMLInputElement.prototype,
        'value'
      )!.set!.call( search, 'part 24' );
      search.dispatchEvent( new Event( 'input', { bubbles: true } ) );
    } );
    await wait();

    expect( docsShown( app ) ).toEqual( [ 'Manual 24' ] );
  }
);

test( 'a section moves to a doc on another page', async () => {
  const onMove = jest.fn();
  const app = await show( MANY, onMove );
  expect( docsShown( app ) ).not.toContain( 'Manual 25' );

  await click( button( 'Actions for Part 1' ) );
  await click( menuItem( 'Move to…' ) );
  expect( button( 'Move' ).disabled ).toBe( true );

  // A menu of 24 docs would not fit the screen: they are searched.
  await click(
    document.querySelector< HTMLElement >(
      '[data-testid="wedocs-form-column"]'
    )!
  );
  const search = document.querySelector< HTMLInputElement >(
    '[data-slot="command-input"]'
  )!;
  await act( async () => {
    Object.getOwnPropertyDescriptor(
      HTMLInputElement.prototype,
      'value'
    )!.set!.call( search, 'Manual 25' );
    search.dispatchEvent( new Event( 'input', { bubbles: true } ) );
  } );
  await click( document.querySelector< HTMLElement >( '[role="option"]' )! );
  await click( button( 'Move' ) );

  const [ from, to ] = [ MANY[ 0 ]!, MANY[ 24 ]! ];
  expect( onMove.mock.calls ).toEqual( [
    [
      from.sections[ 0 ]!.id,
      to.id,
      [ to.sections[ 0 ]!.id, from.sections[ 0 ]!.id ],
    ],
  ] );
  expect( announced() ).toBe(
    'Part 1 was moved to position 2 of 2 in Manual 25.'
  );
} );

test( 'the filter says how many docs each status has', async () => {
  const [ first, second, third ] = DOCS as [ Doc, Doc, Doc ];
  await show( [
    { ...first, status: 'publish' },
    { ...second, status: 'publish' },
    { ...third, status: 'draft' },
  ] );
  const find = ( id: string ) =>
    document.querySelector< HTMLElement >( `[data-testid="${ id }"]` )!;
  await click( find( 'wedocs-docs-filter' ) );

  expect(
    [ 'any', 'publish', 'draft', 'private' ].map(
      ( status ) =>
        find( `wedocs-docs-filter-${ status }` ).textContent!.match(
          /\d+/
        )![ 0 ]
    )
  ).toEqual( [ '3', '2', '1', '0' ] );
} );

test( 'a doc whose content was kept back is not called empty', async () => {
  // Whoever may edit other docs is offered buttons in those.
  const actions = {
    save: jest.fn(),
    trash: jest.fn(),
    setPrivate: jest.fn(),
    order: jest.fn(),
  };
  await render(
    <Providers>
      <MemoryRouter>
        <DocsScreen
          docs={ [ { ...billing, editUrl: null, sections: [] } ] }
          actions={ actions }
        />
      </MemoryRouter>
    </Providers>
  );

  for ( const view of [ 'Cards', 'List', 'Board' ] ) {
    await click( button( view ) );
    const text = document.body.textContent;
    expect( text ).toContain( 'Nothing for you to edit here' );
    expect( text ).not.toContain( 'No sections yet' );
    expect( text ).not.toMatch( /\b0 (article|section)/i );
  }
} );
