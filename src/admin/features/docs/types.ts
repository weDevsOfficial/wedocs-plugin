/**
 * What the Docs screen shows. Ids are post ids, so a doc and a section never
 * share one. The data layer fills these from `wedocs/v1`.
 */

import type { DocStatus } from '@/shared/components/StatusDot';

export type { DocStatus };

/** What a doc, a section and an article have in common. */
export interface Entry {
  readonly id: number;
  readonly title: string;
  /** The title is only what stands in for one. */
  readonly isUntitled?: boolean;
  readonly status: DocStatus;
  /** Null when the user may not edit it. */
  readonly editUrl: string | null;
  /** The one above it, 0 for a doc. */
  readonly parent?: number;
  readonly slug?: string;
  /** Its page on the site. */
  readonly link?: string;
  /** Number of approved comments. */
  readonly comments?: number;
  /** Name of its icon, empty for none. Not shown for an article. */
  readonly icon?: string;
}

export interface Article extends Entry {
  /** The last change, as that of a section. */
  readonly modified?: string;
}

export interface Section extends Entry {
  /** Every article of the section, in reading order. */
  readonly articles: readonly Article[];
  /** Who changed it last. Left out when that user is gone. */
  readonly editor?: { readonly name: string; readonly avatarUrl?: string };
  /** The last change, ISO 8601 with a time zone. Empty when the site has no date for it. */
  readonly modified: string;
}

export interface Doc extends Entry {
  readonly modified: string;
  /** Only Dokan vendors see it. */
  readonly isVendor?: boolean;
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

export type EntryType = 'doc' | 'section' | 'article';

/** What a form or a menu changes. The rest of the entry stays. */
export interface EntryValues {
  readonly title?: string;
  readonly slug?: string;
  readonly status?: DocStatus;
  readonly parent?: number;
  readonly isVendor?: boolean;
  /** Empty to remove it. */
  readonly icon?: string;
}

/** An SVG tag with its attributes. */
export type Shape = readonly [ string, Readonly< Record< string, string > > ];

/** An icon a doc or a section can have. */
export interface EntryIconData {
  readonly name: string;
  /** More words that find it. */
  readonly words: string;
  readonly shapes: readonly Shape[];
}

/** What the screen can do with a doc, a section or an article. All reject with an `ApiError`. */
export interface EntryActions {
  /**
   * Without an ID it is a new one. Resolves with its ID.
   */
  readonly save: (
    id: number | undefined,
    values: EntryValues
  ) => Promise< number >;
  /** To Trash, with everything below it. */
  readonly trash: ( id: number ) => Promise< void >;
  /** Private or public, with everything below it. */
  readonly setPrivate: ( id: number, isPrivate: boolean ) => Promise< void >;
  readonly order: ( ids: readonly number[] ) => Promise< void >;
}
