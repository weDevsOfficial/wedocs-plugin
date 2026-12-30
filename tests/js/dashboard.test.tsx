/** The dashboard: the card that is chosen decides the graph, and there is always something to do next. */

import { MemoryRouter } from 'react-router-dom';
import { act } from 'react';

import { Providers } from '@/app/Providers';
import { DashboardScreen } from '@/features/dashboard/DashboardScreen';
import type { Stats } from '@/stores/analytics';

import { render } from './render';

const count = ( now: number ) => ( { now, before: now } );
const STATS = {
  period: { days: 30, since: '2026-12-01', compared: true },
  counts: {
    view: count( 9 ),
    vote_yes: count( 2 ),
    vote_no: count( 1 ),
    search: count( 5 ),
    search_none: count( 3 ),
  },
  daily: [ 1, 2 ].map( ( day ) => ( {
    day: `2026-12-0${ day }`,
    views: day,
    yes: 1,
    no: 0,
    searches: day,
    missed: 1,
  } ) ),
  totals: {
    docs: 2,
    sections: 1,
    articles: 4,
    published: 2,
    drafts: 0,
    unpublished: 1,
    views: 50,
    positive: 2,
    negative: 1,
    helpful_rate: 66,
    contributors: 1,
  },
  popular: [],
  most_helpful: [],
  needs_work: [],
  not_found: [ { term: 'a & b', searches: 3, last: '2026-12-02T10:00:00Z' } ],
  recent: [],
} as unknown as Stats;

const find = ( id: string ) =>
  document.querySelector< HTMLElement >(
    `[data-testid="wedocs-dashboard-${ id }"]`
  );
const settle = () =>
  act( async () => {
    await new Promise( ( resolve ) => setTimeout( resolve, 60 ) );
  } );

async function open( stats: Stats ): Promise< void > {
  await render(
    <Providers>
      <MemoryRouter>
        <DashboardScreen
          stats={ stats }
          range={ 30 }
          onRange={ jest.fn() }
          onRetry={ jest.fn() }
        />
      </MemoryRouter>
    </Providers>
  );
  await settle();
}

test( 'a click on a number shows its days', async () => {
  await open( STATS );
  expect( find( 'views-chart' ) ).not.toBeNull();
  expect( find( 'card-views' )!.ariaPressed ?? 'true' ).toBe( 'true' );

  for ( const [ card, chart ] of [
    [ 'searches', 'searches-chart' ],
    [ 'not-found', 'missed-chart' ],
    [ 'helpful', 'votes-chart' ],
  ] as const ) {
    await act( async () => find( `card-${ card }` )!.click() );
    await settle();
    expect( find( chart ) ).not.toBeNull();
    expect( find( 'views-chart' ) ).toBeNull();
    expect( find( `card-${ card }` )!.getAttribute( 'aria-pressed' ) ).toBe(
      'true'
    );
  }
} );

test( 'a search that found nothing becomes a new doc with that title', async () => {
  await open( STATS );
  expect( find( 'next-missed' )!.textContent ).toContain( 'a & b' );
  expect(
    find( 'next-missed' )!.querySelector( 'a' )!.getAttribute( 'href' )
  ).toMatch( /post-new\.php\?post_type=docs&post_title=a%20%26%20b$/ );
  expect( find( 'next-drafts' ) ).not.toBeNull();
} );

test( 'a new site gets its first steps, and a site without work is told so', async () => {
  const quiet = {
    ...STATS,
    not_found: [],
    totals: { ...STATS.totals, unpublished: 0 },
  };
  await open( quiet );
  expect( find( 'next-done' ) ).not.toBeNull();

  await open( {
    ...quiet,
    totals: { ...quiet.totals, views: 0, articles: 0 },
  } );
  expect( find( 'next-write' ) ).not.toBeNull();
  expect( find( 'next-page' ) ).not.toBeNull();
  expect( find( 'next-look' ) ).not.toBeNull();
} );
