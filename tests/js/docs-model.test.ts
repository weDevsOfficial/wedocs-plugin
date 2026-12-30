/** Which docs show, in what order, where a moved section ends up, and how long ago something was. */

import { placesFor } from '@/features/docs/EntryDialog';
import { findIcons, matching, visibleDocs } from '@/features/docs/model';
import { moveTo } from '@/shared/board/layout';
import { timeSince } from '@/shared/utils/dates';

import { DOCS, applyMove } from './fixtures/docs';

const titles = ( docs: readonly { title: string }[] ) =>
  docs.map( ( { title } ) => title );

test( 'a section is taken out of its doc and put at the index asked for', () => {
  const layout = { 1: [ 10, 11, 12 ], 2: [ 20 ], 3: [] };

  expect( moveTo( layout, 10, 1, 2 ) ).toEqual( {
    1: [ 11, 12, 10 ],
    2: [ 20 ],
    3: [],
  } );
  expect( moveTo( layout, 11, 2, 0 ) ).toEqual( {
    1: [ 10, 12 ],
    2: [ 11, 20 ],
    3: [],
  } );
  expect( moveTo( layout, 11, 3, 0 ) ).toEqual( {
    1: [ 10, 12 ],
    2: [ 20 ],
    3: [ 11 ],
  } );
  expect( layout[ 1 ] ).toEqual( [ 10, 11, 12 ] );
} );

test( 'a search looks at docs, sections and articles', () => {
  // The doc itself matches: it stays whole.
  const byDoc = visibleDocs( DOCS, ' BILLING ', 'any', 'site' );
  expect( titles( byDoc ) ).toEqual( [ 'Billing' ] );
  expect( byDoc[ 0 ]!.sections ).toHaveLength( 4 );

  // An article matches: its section is what is left.
  const byArticle = visibleDocs( DOCS, 'rotate a key', 'any', 'site' );
  expect( titles( byArticle ) ).toEqual( [ 'Developer docs' ] );
  expect( titles( byArticle[ 0 ]!.sections ) ).toEqual( [ 'Authentication' ] );

  expect( visibleDocs( DOCS, 'nothing like it', 'any', 'site' ) ).toEqual( [] );
} );

test( 'the status filter and the sort work on the docs and leave the given list alone', () => {
  const before = titles( DOCS );

  expect( titles( visibleDocs( DOCS, '', 'draft', 'site' ) ) ).toEqual( [
    'Billing',
  ] );
  expect( titles( visibleDocs( DOCS, '', 'any', 'title' ) ) ).toEqual(
    [ ...before ].sort()
  );
  expect( titles( DOCS ) ).toEqual( before );

  const [ first, second ] = DOCS;
  const changed = [
    { ...first!, modified: '2026-01-01T00:00:00Z' },
    { ...second!, modified: '2026-02-01T00:00:00Z' },
  ];
  expect( titles( visibleDocs( changed, '', 'any', 'modified' ) ) ).toEqual( [
    second!.title,
    first!.title,
  ] );
} );

test( 'a move in the fixtures keeps every section once', () => {
  const [ from, to ] = DOCS;
  const id = from!.sections[ 0 ]!.id;
  const moved = applyMove( DOCS, id, to!.id, [
    id,
    ...to!.sections.map( ( section ) => section.id ),
  ] );

  expect( moved[ 0 ]!.sections ).toHaveLength( from!.sections.length - 1 );
  expect( moved[ 1 ]!.sections[ 0 ]!.id ).toBe( id );
} );

test( 'time since is in its largest unit, and a clock ahead of ours is not negative', () => {
  const ago = ( seconds: number ) =>
    timeSince( new Date( Date.now() - seconds * 1000 ).toISOString() );

  expect(
    [ 5, 60 * 13 + 1, 3600 * 17 + 1, 86400 * 3 + 1, -500 ].map( ago )
  ).toEqual( [ '5 sec', '13 min', '17 hr', '3 days', '1 sec' ] );
} );

test( 'a WordPress locale that is not a language tag still formats', () => {
  const boot = window.wedocsBoot!;
  window.wedocsBoot = { ...boot, locale: 'de_DE_formal' };

  expect(
    timeSince( new Date( Date.now() - 3 * 86400_000 ).toISOString() )
  ).toBe( '3 Tg.' );
  window.wedocsBoot = boot;
} );

test( 'an article can go into every section, and into the articles of its own doc but not itself or one inside it', () => {
  const entry = ( id: number, parent: number ) => ( {
    id,
    parent,
    title: `T${ id }`,
    status: 'publish' as const,
    editUrl: id === 13 ? null : '/',
  } );
  const section = ( id: number, parent: number, articles: number[][] ) => ( {
    ...entry( id, parent ),
    modified: '',
    articles: articles.map( ( [ article, above ] ) =>
      entry( article!, above! )
    ),
  } );
  const docs = [
    {
      ...entry( 1, 0 ),
      modified: '',
      sections: [
        // 11 has 12 inside it, and that one 14.
        section( 10, 1, [
          [ 11, 10 ],
          [ 12, 11 ],
          [ 14, 12 ],
          [ 13, 10 ],
        ] ),
      ],
    },
    {
      ...entry( 2, 0 ),
      modified: '',
      sections: [ section( 20, 2, [ [ 21, 20 ] ] ) ],
    },
  ];

  expect( placesFor( docs ).map( ( { id } ) => id ) ).toEqual( [ 10, 20 ] );
  expect( placesFor( docs, docs[ 0 ]!.sections[ 0 ]!.articles[ 0 ] ) ).toEqual(
    [
      { id: 10, name: 'T1 / T10', usable: true },
      { id: 13, name: 'T1 / T10 / T13', usable: false },
      { id: 20, name: 'T2 / T20', usable: true },
    ]
  );
} );

test( 'nothing goes below the seventh level, and what is inside it counts', () => {
  const entry = ( id: number, parent: number ) => ( {
    id,
    parent,
    title: `T${ id }`,
    status: 'publish' as const,
    editUrl: '/',
  } );
  const docs = [
    {
      ...entry( 1, 0 ),
      modified: '',
      sections: [
        {
          ...entry( 11, 1 ),
          modified: '',
          // 12 to 17 are on level 2 to 7. 20 has one in it.
          articles: [
            ...[ 12, 13, 14, 15, 16, 17 ].map( ( id ) => entry( id, id - 1 ) ),
            entry( 20, 11 ),
            entry( 21, 20 ),
            entry( 30, 11 ),
          ],
        },
      ],
    },
  ];
  const places = ( id: number ) =>
    placesFor(
      docs,
      docs[ 0 ]!.sections[ 0 ]!.articles.find( ( one ) => one.id === id )
    ).map( ( place ) => place.id );

  expect( places( 30 ) ).toEqual( [ 11, 12, 13, 14, 15, 16, 20, 21 ] );
  expect( places( 20 ) ).toEqual( [ 11, 12, 13, 14, 15, 30 ] );
  // Its own place stays, and the others are higher up.
  expect( places( 17 ) ).toEqual( [ 11, 12, 13, 14, 15, 16, 20, 21, 30 ] );
} );

test( 'an icon is found by its name, with a space or a hyphen, and by its words', () => {
  const icon = ( name: string, words: string ) => ( {
    name,
    words,
    shapes: [],
  } );
  const icons = [
    icon( 'credit-card', 'money payment billing price' ),
    icon( 'wallet', 'money payment billing price' ),
    icon( 'rocket', 'start guide begin' ),
  ];
  const found = ( search: string ) =>
    findIcons( icons, 'lucide', search ).map( ( { name } ) => name );

  expect( found( ' ' ) ).toHaveLength( 3 );
  expect( found( 'Credit card' ) ).toEqual( [ 'credit-card' ] );
  expect( found( 'credit-card' ) ).toEqual( [ 'credit-card' ] );
  expect( found( ' MONEY ' ) ).toEqual( [ 'credit-card', 'wallet' ] );
  expect( found( 'money wall' ) ).toEqual( [ 'wallet' ] );
  expect( found( 'money rocket' ) ).toEqual( [] );
} );

test( 'a search in one doc keeps a section whole by its title, and else only the articles that match', () => {
  const billing = DOCS[ 1 ]!;
  const [ first ] = billing.sections;
  const article = billing.sections.flatMap(
    ( { articles } ) => articles
  )[ 0 ]!;

  expect( matching( billing, ' ' ).sections ).toHaveLength(
    billing.sections.length
  );
  expect(
    matching( billing, first!.title.toUpperCase() ).sections[ 0 ]
  ).toEqual( first );

  const found = matching( billing, article.title ).sections;
  expect(
    found.every(
      ( { articles, title } ) =>
        title.includes( article.title ) ||
        articles.every( ( one ) => one.title.includes( article.title ) )
    )
  ).toBe( true );
  expect( found.length ).toBeGreaterThan( 0 );
  expect( matching( billing, 'no such word' ).sections ).toEqual( [] );
} );
