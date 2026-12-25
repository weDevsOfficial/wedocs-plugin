/** The Docs screen without its looks: where a section is, where it goes, and which docs show. */

import { __ } from '@wordpress/i18n';

import type { Doc, DocStatus, Section } from './types';

/** Doc id => the ids of its sections, in order. */
export type Layout = Readonly< Record< number, readonly number[] > >;

export const STATUS_LABELS: Readonly< Record< DocStatus, string > > = {
  publish: __( 'Published', 'wedocs' ),
  draft: __( 'Draft', 'wedocs' ),
  private: __( 'Private', 'wedocs' ),
  pending: __( 'Pending review', 'wedocs' ),
  future: __( 'Scheduled', 'wedocs' ),
};

export function articleCount( doc: Doc ): number {
  return doc.sections.reduce(
    ( count, section ) => count + section.articles.length,
    0
  );
}

export function layoutOf( docs: readonly Doc[] ): Layout {
  return Object.fromEntries(
    docs.map( ( doc ) => [ doc.id, doc.sections.map( ( { id } ) => id ) ] )
  );
}

/**
 * The doc that holds this section, or the doc itself when `id` is one.
 * @param layout
 * @param id
 */
export function docIdOf( layout: Layout, id: number ): number | undefined {
  if ( id in layout ) {
    return id;
  }

  const entry = Object.entries( layout ).find( ( [ , ids ] ) =>
    ids.includes( id )
  );

  return entry && Number( entry[ 0 ] );
}

/**
 * The layout with the section taken out of its place and put at `index` of `docId`.
 * @param layout
 * @param sectionId
 * @param docId
 * @param index
 */
export function moveTo(
  layout: Layout,
  sectionId: number,
  docId: number,
  index: number
): Layout {
  const next = Object.fromEntries(
    Object.entries( layout ).map( ( [ id, ids ] ) => [
      id,
      ids.filter( ( other ) => other !== sectionId ),
    ] )
  );
  next[ docId ]?.splice( index, 0, sectionId );

  return next;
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
