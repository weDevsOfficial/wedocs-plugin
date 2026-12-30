/** The Docs screen without its looks: which docs show, and as what columns. */

import type { BoardColumn } from '@/shared/board/layout';

import type { Doc, DocStatus, EntryIconData, Section } from './types';

/** A doc as a column of the board, and its sections as the cards. */
export type DocColumn = Doc & BoardColumn< Section >;

const columns = new WeakMap< Doc, DocColumn >();

function toColumn( doc: Doc ): DocColumn {
  const column = columns.get( doc ) ?? { ...doc, cards: doc.sections };
  columns.set( doc, column );

  return column;
}

/**
 * A doc that did not change keeps its column, so a move draws two of them again and not all.
 * @param docs
 */
export const toColumns = ( docs: readonly Doc[] ): readonly DocColumn[] =>
  docs.map( toColumn );

/**
 * Whether the server kept back what is in a doc: it is shown only to who may edit the doc.
 * @param doc
 */
export const isKeptBack = ( doc: Doc ): boolean =>
  doc.editUrl === null && ! doc.sections.length;

export function articleCount( doc: Doc ): number {
  return doc.sections.reduce(
    ( count, section ) => count + section.articles.length,
    0
  );
}

/** How many levels there can be inside a doc, its sections the first. As in `Models\\Doc`. */
export const MAX_LEVELS = 7;
/** Without weDocs Pro. What is deeper can still be seen and edited. */
export const FREE_LEVELS = 3;

export type StatusFilter = 'any' | DocStatus;
export type DocSort = 'site' | 'title' | 'modified';

const COMPARE: Readonly<
  Record< Exclude< DocSort, 'site' >, ( a: Doc, b: Doc ) => number >
> = {
  title: ( a, b ) => a.title.localeCompare( b.title ),
  // ISO dates in one time zone sort as text, and a missing one goes last.
  modified: ( a, b ) => b.modified.localeCompare( a.modified ),
};

/**
 * The docs to show. A search keeps a doc whole when its own title matches,
 * and otherwise only its sections that match by title or by an article title.
 * @param docs
 * @param search
 * @param status
 * @param sort
 */
export function visibleDocs(
  docs: readonly Doc[],
  search: string,
  status: StatusFilter,
  sort: DocSort
): readonly Doc[] {
  const words = search.trim().toLocaleLowerCase();
  const matches = ( { title }: { readonly title: string } ) =>
    title.toLocaleLowerCase().includes( words );
  const matchesSection = ( section: Section ) =>
    matches( section ) || section.articles.some( matches );

  const shown = docs
    .filter( ( doc ) => status === 'any' || doc.status === status )
    .map( ( doc ) =>
      matches( doc )
        ? doc
        : { ...doc, sections: doc.sections.filter( matchesSection ) }
    )
    .filter( ( doc ) => matches( doc ) || doc.sections.length > 0 );

  return sort === 'site' ? shown : shown.sort( COMPARE[ sort ] );
}

/**
 * A doc with what a search finds in it: a section whole when its own title
 * matches, and otherwise only its articles that do.
 * @param doc
 * @param search
 */
export function matching( doc: Doc, search: string ): Doc {
  const words = search.trim().toLocaleLowerCase();
  const matches = ( { title }: { readonly title: string } ) =>
    title.toLocaleLowerCase().includes( words );

  return {
    ...doc,
    sections: doc.sections
      .map( ( section ) =>
        matches( section )
          ? section
          : { ...section, articles: section.articles.filter( matches ) }
      )
      .filter(
        ( section ) => matches( section ) || section.articles.length > 0
      ),
  };
}

export type IconSet = 'lucide' | 'hugeicons';

// What stands before the name of an icon of Hugeicons, as in Frontend\Icons.
const HUGEICONS = 'hugeicons:';

/**
 * Who draws an icon.
 * @param name
 */
export const setOf = ( name: string ): IconSet =>
  name.startsWith( HUGEICONS ) ? 'hugeicons' : 'lucide';

/**
 * The icons of a set that have every word of a search in their name or their words.
 * @param icons
 * @param set
 * @param search
 */
export function findIcons(
  icons: readonly EntryIconData[],
  set: IconSet,
  search: string
): readonly EntryIconData[] {
  // A name is written with hyphens, and people type a space.
  const wanted = search.toLowerCase().split( /[\s-]+/ );

  return icons.filter(
    ( { name, words } ) =>
      setOf( name ) === set &&
      wanted.every( ( word ) =>
        `${ name.replace( HUGEICONS, '' ) } ${ words }`.includes( word )
      )
  );
}

/**
 * The order of every doc once some of them, the ones of a page, got a new
 * order: they keep their places among all. The server counts from the first
 * id it gets, so it needs them all.
 * @param all  Every id in the order so far.
 * @param some The ids of a page in their new order.
 */
export function orderAmongAll(
  all: readonly number[],
  some: readonly number[]
): number[] {
  const next = [ ...some ];

  return all.map( ( id ) => ( some.includes( id ) ? next.shift()! : id ) );
}
