/** `wedocs/analytics`: the numbers of the dashboard. Importing this module registers the store. */

import { createReduxStore, register } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';

import type { DocStatus } from '@/shared/components/StatusDot';
import { request, restPath } from '@/shared/utils/request';
import type { ApiError } from '@/shared/utils/request';

export interface DocLink {
  readonly id: number;
  readonly title: string;
  /** Null when the user may not edit it. */
  readonly edit: string | null;
  readonly link: string;
}

/** The days a reader of the numbers can look at, today included. */
export const RANGES = [ 7, 30, 90 ] as const;

export type Range = ( typeof RANGES )[ number ];

export interface Day {
  /** `2026-12-25`, a day of the site's time zone. */
  readonly day: string;
  readonly views: number;
  readonly yes: number;
  readonly no: number;
  readonly searches: number;
  /** Searches without a result. */
  readonly missed: number;
}

export interface Count {
  readonly now: number;
  /** In as many days before. Null when those were not all counted. */
  readonly before: number | null;
}

export interface Stats {
  readonly period: {
    readonly days: Range;
    /** The first day that was counted. Empty when nothing can be counted. */
    readonly since: string;
    readonly compared: boolean;
  };
  readonly counts: Readonly<
    Record< 'view' | 'vote_yes' | 'vote_no' | 'search' | 'search_none', Count >
  >;
  /** The days that were counted. */
  readonly daily: readonly Day[];
  /** Of all time, also from before the days were counted. */
  readonly totals: Readonly<
    Record<
      | 'docs'
      | 'sections'
      | 'articles'
      | 'published'
      /** Docs that are not published. */
      | 'drafts'
      /** The same, with sections and articles. */
      | 'unpublished'
      | 'views'
      | 'positive'
      | 'negative'
      | 'helpful_rate'
      | 'contributors',
      number
    >
  >;
  readonly popular: readonly ( DocLink & { readonly views: number } )[];
  readonly most_helpful: readonly ( DocLink & {
    readonly positive: number;
    readonly negative: number;
    readonly percentage: number;
  } )[];
  readonly needs_work: readonly ( DocLink & {
    readonly positive: number;
    /** 0 for a doc that is here because it was not changed for long. */
    readonly negative: number;
    /** ISO 8601 with a time zone. */
    readonly changed: string;
  } )[];
  readonly not_found: readonly {
    readonly term: string;
    readonly searches: number;
    /** ISO 8601 with a time zone. */
    readonly last: string;
  }[];
  readonly recent: readonly ( DocLink & {
    readonly status: DocStatus;
    readonly views: number;
    /** ISO 8601 with a time zone. */
    readonly changed: string;
  } )[];
  /** An add-on adds its own with the PHP filter `wedocs_dashboard_stats`. */
  readonly [ added: string ]: unknown;
}

interface State {
  /** Left out until the first load has answered. */
  readonly stats?: Stats;
  /** Why there are no numbers of the days that were asked for last. */
  readonly error?: string;
}

type Action =
  | { readonly type: 'LOADING' }
  | { readonly type: 'FAILED'; readonly error: string }
  | { readonly type: 'SET_STATS'; readonly stats: Stats };

// Stored titles can hold `&amp;`.
const plain = < Row extends DocLink >( rows: readonly Row[] ): Row[] =>
  rows.map( ( row ) => ( { ...row, title: decodeEntities( row.title ) } ) );

// The request that was sent last: an answer to an earlier one comes too late.
let latest = 0;

export const analyticsStore = createReduxStore( 'wedocs/analytics', {
  reducer( state: State = {}, action: Action ): State {
    switch ( action.type ) {
      case 'LOADING':
        return { stats: state.stats };
      case 'FAILED':
        return { ...state, error: action.error };
      case 'SET_STATS':
        return { stats: action.stats };
      default:
        return state;
    }
  },
  actions: {
    /**
     * When it fails, the numbers on screen stay.
     * @param days
     */
    load( days: Range ) {
      return async ( {
        dispatch,
      }: {
        dispatch: ( action: Action ) => void;
      } ): Promise< void > => {
        const turn = ++latest;
        dispatch( { type: 'LOADING' } );
        const stats = await request< Stats >(
          restPath( '/analytics', { days } )
        ).catch( ( { message }: ApiError ) => {
          if ( turn === latest ) {
            dispatch( { type: 'FAILED', error: message } );
          }
        } );

        if ( ! stats || turn !== latest ) {
          return;
        }

        dispatch( {
          type: 'SET_STATS',
          stats: {
            ...stats,
            popular: plain( stats.popular ),
            most_helpful: plain( stats.most_helpful ),
            needs_work: plain( stats.needs_work ),
            not_found: stats.not_found.map( ( row ) => ( {
              ...row,
              term: decodeEntities( row.term ),
            } ) ),
            recent: plain( stats.recent ),
          },
        } );
      };
    },
  },
  selectors: {
    getStats: ( state: State ) => state.stats,
    getError: ( state: State ) => state.error,
  },
} );

register( analyticsStore );
