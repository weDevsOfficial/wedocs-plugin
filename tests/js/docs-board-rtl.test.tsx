/**
 * The board read from right to left, wider than the window: a card that is
 * dragged reaches the columns at both ends. jsdom lays nothing out and scrolls
 * nothing, so both are written down here as a browser does them.
 */

import { isRTL } from '@wordpress/i18n';
import { act } from 'react';
import { MemoryRouter } from 'react-router-dom';

import { Providers } from '@/app/Providers';
import { DocsScreen } from '@/features/docs/DocsScreen';

import { DOCS } from './fixtures/docs';
import { render } from './render';

jest.mock( '@wordpress/i18n', () => ( {
  ...jest.requireActual( '@wordpress/i18n' ),
  isRTL: jest.fn(),
} ) );

const WINDOW = 500;
const COLUMN = 298;
const STEP = 340;
// Three columns, of which one and a half fit.
const HIDDEN = 2 * STEP + COLUMN - WINDOW;

const wait = ( time = 20 ) =>
  act( async () => {
    await new Promise( ( resolve ) => setTimeout( resolve, time ) );
  } );

const columns = () => [ ...document.querySelectorAll( 'section' ) ];
const board = () => columns()[ 0 ]!.parentElement!.parentElement!;
const cardOf = ( column: number, place: number ) =>
  columns()[ column ]!.querySelectorAll( 'li' )[ place ]!;
const announced = () =>
  document.querySelector( '.sr-only[aria-live="assertive"]' )!.textContent;

let picture: DOMRect;

function leftOf( column: number ): number {
  const start = isRTL() ? WINDOW - COLUMN - column * STEP : column * STEP;

  return start - board().scrollLeft;
}

beforeEach( async () => {
  window.localStorage.setItem( 'wedocs-view-docs', 'board' );
  jest
    .spyOn( Element.prototype, 'getBoundingClientRect' )
    .mockImplementation( function ( this: Element ) {
      const column = this.closest( 'section' );
      const left = column ? leftOf( columns().indexOf( column ) ) : 0;

      if ( this === column ) {
        return new DOMRect( left, 0, COLUMN, 700 );
      }
      if ( column && this.matches( 'section > ul > li' ) ) {
        const place = [ ...this.parentElement!.children ].indexOf( this );
        return new DOMRect( left, 70 + place * 150, COLUMN, 140 );
      }
      if ( columns().length && this === board() ) {
        return new DOMRect( 0, 0, WINDOW, 700 );
      }
      return this.closest( '.bg-lifted' ) || this.querySelector( '.bg-lifted' )
        ? picture
        : new DOMRect();
    } );
} );

afterEach( () => jest.restoreAllMocks() );

async function show( isRtl: boolean ): Promise< void > {
  ( isRTL as jest.Mock ).mockReturnValue( isRtl );
  await render(
    <Providers>
      <MemoryRouter>
        <DocsScreen docs={ DOCS } onMoveSection={ jest.fn() } />
      </MemoryRouter>
    </Providers>
  );

  const box = board();
  let scrolled = 0;

  box.style.overflow = 'auto';
  Object.defineProperties( box, {
    clientWidth: { value: WINDOW },
    clientHeight: { value: 700 },
    scrollWidth: { value: WINDOW + HIDDEN },
    scrollHeight: { value: 700 },
    scrollLeft: {
      get: () => scrolled,
      set: ( to: number ) => {
        const [ least, most ] = isRtl ? [ -HIDDEN, 0 ] : [ 0, HIDDEN ];
        scrolled = Math.max( least, Math.min( most, to ) );
        box.dispatchEvent( new Event( 'scroll' ) );
      },
    },
    scrollBy: {
      value: ( by: number | ScrollToOptions ) =>
        ( box.scrollLeft += typeof by === 'number' ? by : by.left ?? 0 ),
    },
    scrollTo: {
      value: ( { left = 0 }: ScrollToOptions ) => ( box.scrollLeft = left ),
    },
  } );
}

const mouse = ( type: string, target: EventTarget, x: number ) =>
  act( async () => {
    target.dispatchEvent(
      new MouseEvent( type, {
        bubbles: true,
        cancelable: true,
        button: 0,
        clientX: x,
        clientY: 100,
      } )
    );
  } );

test.each( [
  [ 'right to left', true, -HIDDEN, 0 ],
  [ 'left to right', false, 0, HIDDEN ],
] )(
  '%s, a card held at an edge scrolls the board to that end',
  async ( _, isRtl, leftEnd, rightEnd ) => {
    await show( isRtl );
    const card = cardOf( 0, 0 );
    picture = card.getBoundingClientRect();
    await mouse( 'mousedown', card.querySelector( 'h3' )!, 250 );
    await mouse( 'mousemove', document, 240 );
    await wait( 60 );
    expect( board().scrollLeft ).toBe( 0 );

    const [ first, then ] = isRtl
      ? [
          [ 5, leftEnd ],
          [ 495, rightEnd ],
        ]
      : [
          [ 495, rightEnd ],
          [ 5, leftEnd ],
        ];
    await mouse( 'mousemove', document, first![ 0 ]! );
    await wait( 900 );
    expect( board().scrollLeft ).toBe( first![ 1 ] );

    await mouse( 'mousemove', document, then![ 0 ]! );
    await wait( 900 );
    expect( board().scrollLeft ).toBe( then![ 1 ] );
    await mouse( 'mouseup', document, then![ 0 ]! );
  }
);

test( 'right to left, the arrow keys bring the next column under the card', async () => {
  await show( true );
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
    await wait();
  };
  const handle = cardOf( 0, 0 ).querySelector< HTMLElement >(
    '[data-testid^="wedocs-card-drag-"]'
  )!;

  picture = cardOf( 0, 0 ).getBoundingClientRect();
  act( () => handle.focus() );
  await press( 'Space' );

  await press( 'ArrowLeft' );
  expect( announced() ).toContain( `in ${ DOCS[ 1 ]!.title }.` );
  expect( board().scrollLeft ).toBe( -STEP );
  await press( 'ArrowLeft' );
  expect( announced() ).toContain( `in ${ DOCS[ 2 ]!.title }.` );
  expect( board().scrollLeft ).toBe( -HIDDEN );
  await press( 'ArrowRight' );
  await press( 'ArrowRight' );
  expect( announced() ).toContain( `in ${ DOCS[ 0 ]!.title }.` );
} );
