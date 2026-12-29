/** The numbers of the docs: what readers did in the chosen days, and what the docs need. */

import {
  Card,
  Skeleton,
  ToggleGroup,
  ToggleGroupItem,
} from '@wedevs/plugin-ui';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ChartNoAxesColumn } from 'lucide-react';
import { Suspense, lazy } from 'react';
import type { ComponentType, JSX } from 'react';

import { DashboardSample } from '@/features/pro-preview/DashboardSample';
import { EmptyState } from '@/shared/components/EmptyState';
import { HEADER_PILL } from '@/shared/components/HeaderMenu';
import { LinkButton } from '@/shared/components/LinkButton';
import { LoadError } from '@/shared/components/LoadError';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { FILTERS } from '@/shared/filters';
import { showsPro, useBoot } from '@/shared/hooks/useBoot';
import { day } from '@/shared/utils/dates';
import { count } from '@/shared/utils/numbers';
import { RANGES } from '@/stores/analytics';
import type { Range, Stats } from '@/stores/analytics';

import { DocCards, StatCards } from './cards';
import { ChangedLast, PeriodLists } from './lists';
import { NextSteps } from './NextSteps';

const Charts = lazy(
  () => import( /* webpackChunkName: "dashboard-charts" */ './Charts' )
);

/** What an add-on puts under the lists, through the `wedocs.dashboard.sections` filter. */
export interface DashboardSection {
  readonly id: string;
  readonly element: ComponentType< { readonly stats: Stats } >;
}

interface DashboardScreenProps {
  /** Left out while they load. */
  readonly stats?: Stats;
  /** The chosen days. `stats` can still be about others. */
  readonly range: Range;
  readonly onRange: ( range: Range ) => void;
  /** Why they could not be loaded. Shown while there are no numbers to show. */
  readonly error?: string;
  readonly onRetry: () => void;
}

function RangeSwitch( {
  range,
  onRange,
}: Pick< DashboardScreenProps, 'range' | 'onRange' > ): JSX.Element {
  return (
    <ToggleGroup
      aria-label={ __( 'Days to look at', 'wedocs' ) }
      value={ [ String( range ) ] }
      // Pressing the open one again would leave none.
      onValueChange={ ( [ next ] ) =>
        next && onRange( Number( next ) as Range )
      }
      spacing={ 1 }
      className={ `${ HEADER_PILL } shrink-0 px-1 hover:bg-card` }
      data-testid="wedocs-dashboard-range"
    >
      { RANGES.map( ( days ) => (
        <ToggleGroupItem
          key={ days }
          value={ String( days ) }
          className="h-7.5 rounded-sm px-3 text-sm text-muted-foreground aria-pressed:bg-accent aria-pressed:text-accent-foreground"
          data-testid={ `wedocs-dashboard-range-${ days }` }
        >
          { sprintf(
            /* translators: %s: number of days. */
            _n( '%s day', '%s days', days, 'wedocs' ),
            count( days )
          ) }
        </ToggleGroupItem>
      ) ) }
    </ToggleGroup>
  );
}

function ChartsLoading(): JSX.Element {
  return (
    <div className="grid gap-6 lg:grid-cols-2">
      { [ 1, 2 ].map( ( card ) => (
        <Card key={ card } className="gap-5 p-5 shadow-card ring-0">
          <Skeleton className="h-5 w-40" />
          <Skeleton className="h-60 w-full" />
        </Card>
      ) ) }
    </div>
  );
}

function Loading(): JSX.Element {
  return (
    <div
      role="status"
      aria-label={ __( 'Loading', 'wedocs' ) }
      data-testid="wedocs-dashboard-loading"
      className="flex flex-col gap-4"
    >
      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        { [ 1, 2, 3, 4 ].map( ( card ) => (
          <Card key={ card } className="gap-4 p-4 shadow-card ring-0">
            <Skeleton className="h-5 w-24" />
            <Skeleton className="h-8 w-16" />
            <Skeleton className="h-4 w-full" />
          </Card>
        ) ) }
      </div>
      <ChartsLoading />
    </div>
  );
}

function Numbers( { stats }: { readonly stats: Stats } ): JSX.Element {
  const added = applyFilters(
    FILTERS.DASHBOARD_SECTIONS,
    []
  ) as DashboardSection[];
  const boot = useBoot();
  const { since } = stats.period;

  return (
    <div className="flex flex-col gap-6">
      { since ? null : (
        <p
          data-testid="wedocs-dashboard-since"
          className="text-[13px] text-muted-foreground"
        >
          { __(
            'Views, votes and searches are not counted per day: weDocs could not create its database tables. Ask your host whether the database user may create tables.',
            'wedocs'
          ) }
        </p>
      ) }
      <NextSteps stats={ stats } />
      <StatCards stats={ stats } />
      <DocCards totals={ stats.totals } />
      <Suspense fallback={ <ChartsLoading /> }>
        <Charts stats={ stats } />
      </Suspense>
      <PeriodLists stats={ stats } />
      <ChangedLast docs={ stats.recent } />
      { added.map( ( { id, element: Section } ) => (
        <Section key={ id } stats={ stats } />
      ) ) }
      { showsPro( boot ) ? <DashboardSample /> : null }
      { since ? (
        <p
          data-testid="wedocs-dashboard-since"
          className="text-[13px] text-muted-foreground"
        >
          { sprintf(
            /* translators: %s: a date. */
            __(
              'Views, votes and searches are counted per day since %s. weDocs has no numbers per day from before.',
              'wedocs'
            ),
            // Noon, so that no time zone makes it another day.
            day( `${ since }T12:00:00` )
          ) }
        </p>
      ) : null }
      <p className="text-[13px] text-muted-foreground">
        { __(
          'Not counted: crawlers, views and searches of people who can edit docs, and searches of the whole site. Of a search, weDocs keeps the words and never who typed them. Email addresses and long numbers are not kept.',
          'wedocs'
        ) }
      </p>
    </div>
  );
}

export function DashboardScreen( {
  stats,
  range,
  onRange,
  error,
  onRetry,
}: DashboardScreenProps ): JSX.Element {
  const outdated = stats?.period.days !== range;
  let body = <Loading />;

  if ( error && outdated ) {
    body = (
      <Card className="shadow-card ring-0" data-testid="wedocs-dashboard-error">
        <LoadError
          title={ __( 'The numbers could not be loaded', 'wedocs' ) }
          message={ error }
          onRetry={ onRetry }
        />
      </Card>
    );
  } else if ( stats?.totals.docs ) {
    // The numbers of other days stay, faded, until the ones asked for are here.
    body = (
      <div
        aria-busy={ outdated }
        data-testid="wedocs-dashboard-numbers"
        className={ outdated ? 'opacity-60' : undefined }
      >
        <Numbers stats={ stats } />
      </div>
    );
  } else if ( stats ) {
    body = (
      <Card className="shadow-card ring-0" data-testid="wedocs-dashboard-empty">
        <EmptyState
          icon={ ChartNoAxesColumn }
          title={ __( 'Nothing to report yet', 'wedocs' ) }
          description={ __(
            'Numbers show here once your site has docs.',
            'wedocs'
          ) }
          action={
            <LinkButton data-testid="wedocs-dashboard-to-docs" to="/docs">
              { __( 'Go to Docs', 'wedocs' ) }
            </LinkButton>
          }
        />
      </Card>
    );
  }

  return (
    <>
      <PageHeader
        title={ __( 'Dashboard', 'wedocs' ) }
        description={ __( 'How your documentation is doing.', 'wedocs' ) }
      >
        <RangeSwitch range={ range } onRange={ onRange } />
      </PageHeader>
      <PageBody>{ body }</PageBody>
    </>
  );
}
