/** The words of a search in a text: one rule for every search of the site. */

import { markIn, parts } from '@/../frontend/mark';

const hits = ( text: string, query: string ) =>
  parts( text, query )
    .filter( ( { isHit } ) => isHit )
    .map( ( { text: piece } ) => piece );

test( 'it finds each word in any case, also inside another word, and changes no letter', () => {
  expect( hits( 'Before you begin, BE sure', 'be' ) ).toEqual( [
    'Be',
    'be',
    'BE',
  ] );
  expect( hits( 'Install the plugin', 'plugin install' ) ).toEqual( [
    'Install',
    'plugin',
  ] );
  expect( hits( 'a (b) c++ [x]', 'c++ (b) [x' ) ).toEqual( [
    '(b)',
    'c++',
    '[x',
  ] );
  expect( hits( '请安装插件', '安' ) ).toEqual( [ '安' ] );
  expect( hits( 'a b c', 'a' ) ).toEqual( [] );
  expect(
    parts( 'Before you begin', 'be' )
      .map( ( { text } ) => text )
      .join( '' )
  ).toBe( 'Before you begin' );
} );

test( 'on the page it only touches text: a title stays text, and twice marks once', () => {
  const list = document.createElement( 'div' );
  list.innerHTML = '<a href="#be">Be &lt;img src=x onerror=be&gt;</a>';
  markIn( list, 'be img' );
  markIn( list, 'be img' );

  expect( list.querySelectorAll( 'mark.wedocs-mark' ) ).toHaveLength( 3 );
  expect( list.querySelector( 'img' ) ).toBeNull();
  expect( list.querySelector( 'mark mark' ) ).toBeNull();
  expect( list.querySelector( 'a' )!.getAttribute( 'href' ) ).toBe( '#be' );
  expect( list.textContent ).toBe( 'Be <img src=x onerror=be>' );
} );
