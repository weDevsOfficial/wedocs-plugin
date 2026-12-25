/**
 * Sample docs for the preview and the tests: the documentation of an invented
 * product. The names of the editors are invented too, and their pictures are
 * drawn here.
 */

import type { Doc, Section } from '@/features/docs/types';

const MINUTE = 60_000;
const HOUR = 60 * MINUTE;
const DAY = 24 * HOUR;

const picture = ( back: string, skin: string, hair: string ) =>
  `data:image/svg+xml,${ encodeURIComponent(
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 44 44"><rect width="44" height="44" fill="${ back }"/><path d="M6 48c0-12 7-17 16-17s16 5 16 17" fill="${ hair }"/><circle cx="22" cy="19" r="9" fill="${ skin }"/><path d="M12 20c-1-9 4-13 10-13s11 4 10 13c-2-5-5-7-10-7s-8 2-10 7" fill="${ hair }"/></svg>`
  ) }`;

export const EDITORS = {
  mira: {
    name: 'Mira Sample',
    avatarUrl: picture( '#f3d3dc', '#e8b592', '#3a2420' ),
  },
  theo: {
    name: 'Theo Example',
    avatarUrl: picture( '#cfd8e6', '#8d5a3b', '#1d1a1a' ),
  },
  // No picture: the first letter stands in for it.
  june: { name: 'June Placeholder' },
};

let nextId = 100;
const id = () => nextId++;
const edit = ( post: number ) =>
  `https://example.test/wp-admin/post.php?post=${ post }&action=edit`;

export function section(
  title: string,
  articles: readonly string[],
  editor: Section[ 'editor' ],
  age: number,
  status: Section[ 'status' ] = 'publish'
): Section {
  const own = id();

  return {
    id: own,
    title,
    status,
    editUrl: edit( own ),
    editor,
    modified: new Date( Date.now() - age ).toISOString(),
    articles: articles.map( ( name ) => {
      const article = id();
      return { id: article, title: name, editUrl: edit( article ) };
    } ),
  };
}

export function doc(
  title: string,
  status: Doc[ 'status' ],
  sections: readonly Section[],
  age = DAY
): Doc {
  return {
    id: id(),
    title,
    status,
    sections,
    modified: new Date( Date.now() - age ).toISOString(),
  };
}

const { mira, theo, june } = EDITORS;

export const DOCS: readonly Doc[] = [
  doc( 'Getting started', 'publish', [
    section(
      'Installation',
      [
        'Install from the plugin screen',
        'Install with an uploaded file',
        'Check the requirements',
        'Update to a new version',
      ],
      mira,
      45_000
    ),
    section(
      'First steps',
      [ 'Create your first project', 'Invite your team', 'Import your data' ],
      theo,
      48 * MINUTE
    ),
    section(
      'Moving from another tool',
      [ 'Export from a spreadsheet', 'Match your columns' ],
      june,
      13 * HOUR
    ),
    section( 'Keyboard shortcuts', [ 'All shortcuts' ], mira, 2 * DAY ),
  ] ),
  doc( 'Billing', 'draft', [
    section(
      'Plans and prices',
      [ 'Compare the plans', 'Change your plan', 'Education discount' ],
      mira,
      17 * HOUR
    ),
    section(
      'Invoices',
      [
        'Download an invoice',
        'Add a tax number',
        'Send invoices to your accountant',
        'Change the billing address',
        'Why an invoice is overdue',
      ],
      theo,
      DAY
    ),
    section(
      'Refunds',
      [ 'Ask for a refund', 'When the money arrives' ],
      june,
      2 * DAY
    ),
    section(
      'Payment methods',
      [ 'Pay by card', 'Pay by bank transfer' ],
      theo,
      5 * DAY
    ),
  ] ),
  doc( 'Developer docs', 'private', [
    section(
      'Authentication',
      [ 'Create an API key', 'Rotate a key', 'Sign a request' ],
      theo,
      3 * DAY
    ),
    section(
      'Webhooks',
      [
        'Subscribe to an event',
        'Verify the signature',
        'Retry a failed delivery',
      ],
      mira,
      4 * DAY,
      'draft'
    ),
    section(
      'Rate limits',
      [ 'Limits per plan', 'Read the limit headers' ],
      june,
      9 * DAY
    ),
  ] ),
  doc( 'Troubleshooting', 'pending', [
    section(
      'Sign-in problems',
      [ 'Reset your password', 'The code never arrives' ],
      mira,
      6 * HOUR
    ),
    section(
      'Slow pages',
      [ 'Find the slow query', 'Turn on the cache' ],
      theo,
      40 * DAY
    ),
    section( 'Error messages', [ 'What each code means' ], june, 400 * DAY ),
  ] ),
];

/** Long and lopsided content: what a real site has sooner or later. */
export const EXTREME_DOCS: readonly Doc[] = [
  doc(
    'A doc with a very long title that goes on and on, the way a title does when somebody writes the whole question into it',
    'publish',
    [
      section(
        'How to connect the reporting module to an external warehouse when the connection has to pass through a proxy and the certificate was issued by a private authority that the server does not know about yet',
        [
          'An article whose title does not fit on one line of the card either, whatever its width',
        ],
        { name: 'Somebody With A Remarkably Long Display Name' },
        DAY
      ),
      section( 'W'.repeat( 120 ), [], undefined, 3 * DAY ),
    ]
  ),
  doc( 'A doc without sections', 'draft', [] ),
  doc(
    'A big doc',
    'publish',
    Array.from( { length: 40 }, ( _, index ) =>
      section(
        `Chapter ${ index + 1 }`,
        [ 'Introduction', 'Reference' ],
        june,
        ( index + 1 ) * DAY
      )
    )
  ),
];

/**
 * What the data layer will do with a move: the section leaves its doc and `docId` takes the given order.
 * @param docs
 * @param sectionId
 * @param docId
 * @param order
 */
export function applyMove(
  docs: readonly Doc[],
  sectionId: number,
  docId: number,
  order: readonly number[]
): Doc[] {
  const all = new Map(
    docs.flatMap( ( { sections } ) =>
      sections.map( ( item ) => [ item.id, item ] as const )
    )
  );

  return docs.map( ( item ) => ( {
    ...item,
    sections:
      item.id === docId
        ? order.map( ( sectionInOrder ) => all.get( sectionInOrder )! )
        : item.sections.filter( ( other ) => other.id !== sectionId ),
  } ) );
}
