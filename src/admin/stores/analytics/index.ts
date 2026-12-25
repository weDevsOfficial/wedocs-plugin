/** `wedocs/analytics`: the numbers of the dashboard. Importing this module registers the store. */

import { createReduxStore, register } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';

import type { DocStatus } from '@/shared/components/StatusDot';
import { request, restPath } from '@/shared/utils/request';

export interface DocLink {
  readonly id: number;
  readonly title: string;
  /** Null when the user may not edit it. */
  readonly edit: string | null;
  readonly link: string;
}

export interface Stats {
  readonly totals: Readonly<
    Record<
      | 'docs'
      | 'articles'
      | 'published'
      | 'drafts'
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
    readonly percentage: number;
  } )[];
  readonly recent: readonly ( DocLink & {
    readonly status: DocStatus;
    readonly views: number;
    /** ISO 8601 with a time zone. */
    readonly changed: string;
  } )[];
  /** An add-on adds its own with the PHP filter `wedocs_dashboard_stats`. */
  readonly [ added: string ]: unknown;
}

interface SetStats {
  readonly type: 'SET_STATS';
  readonly stats: Stats;
}

// Stored titles can hold `&amp;`.
const plain = < Row extends DocLink >( rows: readonly Row[] ): Row[] =>
  rows.map( ( row ) => ( { ...row, title: decodeEntities( row.title ) } ) );

export const analyticsStore = createReduxStore( 'wedocs/analytics', {
  reducer( state: { readonly stats?: Stats } = {}, action: SetStats ) {
    return action.type === 'SET_STATS' ? { stats: action.stats } : state;
  },
  actions: {
    /** Rejects with an `ApiError`; the numbers on screen stay. */
    load() {
      return async ( {
        dispatch,
      }: {
        dispatch: ( action: SetStats ) => void;
      } ): Promise< void > => {
        const stats = await request< Stats >( restPath( '/analytics' ) );

        dispatch( {
          type: 'SET_STATS',
          stats: {
            ...stats,
            popular: plain( stats.popular ),
            most_helpful: plain( stats.most_helpful ),
            recent: plain( stats.recent ),
          },
        } );
      };
    },
  },
  selectors: {
    getStats: ( state: { readonly stats?: Stats } ) => state.stats,
  },
} );

register( analyticsStore );
