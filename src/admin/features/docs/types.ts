/**
 * What the Docs screen shows. Ids are post ids, so a doc and a section never
 * share one. The data layer fills these from `wedocs/v1`.
 */

export type DocStatus = 'publish' | 'draft' | 'private' | 'pending';

export interface Article {
  readonly id: number;
  readonly title: string;
  readonly editUrl: string;
}

export interface Section {
  readonly id: number;
  readonly title: string;
  readonly status: DocStatus;
  readonly editUrl: string;
  /** Every article of the section, in reading order. */
  readonly articles: readonly Article[];
  /** Who changed it last. Left out when that user is gone. */
  readonly editor?: { readonly name: string; readonly avatarUrl?: string };
  /** The last change, ISO 8601 with a time zone. */
  readonly modified: string;
}

export interface Doc {
  readonly id: number;
  readonly title: string;
  readonly status: DocStatus;
  readonly modified: string;
  /** In reading order. */
  readonly sections: readonly Section[];
}

/**
 * A section was moved: the doc it is in now and the ids of all sections of
 * that doc in their new order. The caller updates `docs` right away; the board
 * shows what `docs` says.
 */
export type MoveSection = (
  sectionId: number,
  docId: number,
  order: readonly number[]
) => void;
