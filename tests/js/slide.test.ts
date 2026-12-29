/** What is moved with its menu slides from its old place to the new one. */

import { slide } from '@/shared/board/slide';

let reduced = false;
const slid = jest.fn();

// jsdom draws nothing: a row is 10 high, and stands where it is in the document.
const top = ( element: Element ) =>
  10 * [ ...document.querySelectorAll( '[data-slide]' ) ].indexOf( element );

beforeEach( () => {
  reduced = false;
  slid.mockReset();
  window.matchMedia = () => ( { matches: reduced } ) as MediaQueryList;
  window.requestAnimationFrame = ( draw ) => {
    draw( 0 );
    return 0;
  };
  Element.prototype.getBoundingClientRect = function () {
    return { left: 0, top: top( this ) } as DOMRect;
  };
  Element.prototype.animate = function ( this: HTMLElement, frames ) {
    slid( this.dataset.slide, ( frames as Keyframe[] )[ 0 ]!.transform );
    return {} as Animation;
  };
  document.body.innerHTML =
    '<ul><li data-slide="a"></li><li data-slide="b"><i data-slide="in-b"></i></li><li data-slide="c"></li></ul>';
} );

const move = () => {
  const list = document.querySelector( 'ul' )!;
  list.append( list.querySelector( '[data-slide="a"]' )! );
};

test( 'only what has another place slides, and what is inside goes along with it', () => {
  slide( move );

  expect( slid.mock.calls ).toEqual( [
    [ 'b', 'translate(0px, 10px)' ],
    [ 'c', 'translate(0px, 10px)' ],
    [ 'a', 'translate(0px, -30px)' ],
  ] );
} );

test( 'what stands in two lists slides in both', () => {
  document.body.innerHTML =
    '<ul><li data-slide="a"></li><li data-slide="b"></li></ul><ul><li data-slide="a"></li><li data-slide="b"></li></ul>';

  slide( () =>
    document
      .querySelectorAll( 'ul' )
      .forEach( ( list ) => list.append( list.firstElementChild! ) )
  );

  expect( slid ).toHaveBeenCalledTimes( 4 );
} );

test( 'who asked for less motion sees the new order at once', () => {
  reduced = true;
  slide( move );

  expect( document.querySelector( 'ul' )!.lastElementChild ).toHaveProperty(
    'dataset.slide',
    'a'
  );
  expect( slid ).not.toHaveBeenCalled();
} );
