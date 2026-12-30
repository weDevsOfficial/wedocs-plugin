/** Where a held row can be dropped: in its own list, and a little around it. */

import { passed } from '@/shared/board/drag';

const box = ( top: number ) => ( {
  left: 100,
  right: 500,
  top,
  bottom: top + 40,
  width: 400,
  height: 40,
} );

// Three rows, and the first is in the hand.
const rects = new Map( [
  [ 1, box( 200 ) ],
  [ 2, box( 240 ) ],
  [ 3, box( 280 ) ],
] );

const hits = ( x: number, y: number, hasPointer = true ) =>
  passed( {
    active: { id: 1 },
    collisionRect: box( y - 20 ),
    droppableContainers: [ ...rects.keys() ].map( ( id ) => ( { id } ) ),
    droppableRects: rects,
    pointerCoordinates: hasPointer ? { x, y } : null,
  } as unknown as Parameters< typeof passed >[ 0 ] ).map( ( { id } ) => id );

test( 'in the list, and a little past its end, a row has a place', () => {
  expect( hits( 120, 270 )[ 0 ] ).toBe( 2 );
  expect( hits( 120, 350 )[ 0 ] ).toBe( 3 );
} );

test( 'away from its list, on any side, a row has none', () => {
  expect( hits( 120, 100 ) ).toEqual( [] );
  expect( hits( 120, 400 ) ).toEqual( [] );
  expect( hits( 20, 270 ) ).toEqual( [] );
  expect( hits( 600, 270 ) ).toEqual( [] );
} );

test( 'the keyboard has no pointer, and always has a place', () => {
  expect( hits( 0, 400, false )[ 0 ] ).toBe( 3 );
} );
