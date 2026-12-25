/** The Docs screen without its looks: which docs show, and as what columns. */

import type { BoardColumn } from '@/shared/board/layout';

import type { Doc, DocStatus, Section } from './types';

/** A doc as a column of the board, and its sections as the cards. */
export type DocColumn = Doc & BoardColumn< Section >;

export const toColumns = ( docs: readonly Doc[] ): readonly DocColumn[] =>
  docs.map( ( doc ) => ( { ...doc, cards: doc.sections } ) );

export function articleCount( doc: Doc ): number {
  return doc.sections.reduce(
    ( count, section ) => count + section.articles.length,
    0
  );
}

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
