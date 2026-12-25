/** The numbers of the docs: four cards, what readers open and like most, and what changed last. */

import { Card, Skeleton } from '@wedevs/plugin-ui';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  BookOpen,
  ChartNoAxesColumn,
  ExternalLink,
  Eye,
  FileText,
  ThumbsUp,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentType, JSX, ReactNode } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LastChange } from '@/shared/components/LastChange';
import { LinkButton } from '@/shared/components/LinkButton';
import { LoadError } from '@/shared/components/LoadError';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { STATUS_LABELS, StatusDot } from '@/shared/components/StatusDot';
import { FILTERS } from '@/shared/filters';
import { count, percent } from '@/shared/utils/numbers';
import type { DocLink, Stats } from '@/stores/analytics';

/** What an add-on puts under the lists, through the `wedocs.dashboard.sections` filter. */
export interface DashboardSection {
  readonly id: string;
  readonly element: ComponentType< { readonly stats: Stats } >;
}

interface DashboardScreenProps {
  /** Left out while they load. */
  readonly stats?: Stats;
  /** Why they could not be loaded. Shown while there are no numbers to show. */
  readonly error?: string;
  readonly onRetry: () => void;
}

function StatCard( {
  icon: Icon,
  label,
  value,
  help,
}: {
  readonly icon: LucideIcon;
  readonly label: string;
  readonly value: string;
  readonly help: string;
} ): JSX.Element {
  return (
    <Card className="gap-0 p-4 shadow-card ring-0 sm:p-5">
      <dt className="flex items-center gap-2.5 text-[15px] font-medium">
        <Icon aria-hidden="true" className="size-5 shrink-0 text-primary" />
        { label }
      </dt>
      <dd className="mt-3">
        <span className="block text-2xl leading-10 font-semibold text-success sm:text-3xl sm:leading-10">
          { value }
        </span>
        <span className="mt-1 block text-[13px] text-muted-foreground">
          { help }
        </span>
      </dd>
    </Card>
  );
}

function List( {
  title,
  empty,
  children,
}: {
  readonly title: string;
  /** What to say when there is no row. */
  readonly empty: string;
  readonly children: readonly ReactNode[];
} ): JSX.Element {
  return (
    <Card className="gap-0 p-5 shadow-card ring-0">
      <h2 className="text-base font-semibold">{ title }</h2>
      { children.length ? (
        <ul className="mt-3 divide-y divide-border">{ children }</ul>
      ) : (
        <p className="mt-3 text-muted-foreground">{ empty }</p>
      ) }
    </Card>
  );
}

function DocTitle( { doc }: { readonly doc: DocLink } ): JSX.Element {
  const title = doc.title || __( '(no title)', 'wedocs' );

  return (
    <a
      // Null: text without a link.
      href={ doc.edit ?? undefined }
      title={ title }
      className="min-w-0 flex-1 truncate rounded-sm text-[15px] font-medium outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-ring"
    >
      { title }
    </a>
  );
}

/**
 * A doc with its number, and a bar to compare it with the others.
 * @param root0
 * @param root0.doc
 * @param root0.value
 * @param root0.share From 0 to 100.
 */
function Ranked( {
  doc,
  value,
  share,
}: {
  readonly doc: DocLink;
  readonly value: string;
  readonly share: number;
} ): JSX.Element {
  return (
    <li className="py-3 last:pb-0">
      <div className="flex items-center gap-3">
        <DocTitle doc={ doc } />
        <span className="shrink-0 font-semibold text-success">{ value }</span>
      </div>
      <div
        aria-hidden="true"
        className="mt-2 h-1.5 overflow-hidden rounded-full bg-muted"
      >
        <div
          className="h-full rounded-full bg-primary"
          style={ { width: `${ share }%` } }
        />
      </div>
    </li>
  );
}

function Loading(): JSX.Element {
  return (
    <div
      role="status"
      aria-label={ __( 'Loading', 'wedocs' ) }
      className="grid grid-cols-2 gap-4 lg:grid-cols-4"
    >
      { [ 1, 2, 3, 4 ].map( ( card ) => (
        <Card key={ card } className="gap-4 p-4 shadow-card ring-0">
          <Skeleton className="h-5 w-24" />
          <Skeleton className="h-8 w-16" />
          <Skeleton className="h-4 w-full" />
        </Card>
      ) ) }
      { [ 1, 2 ].map( ( card ) => (
        <Card key={ card } className="gap-5 p-5 shadow-card ring-0 col-span-2">
          <Skeleton className="h-5 w-40" />
          <Skeleton className="h-4 w-full" />
          <Skeleton className="h-4 w-full" />
          <Skeleton className="h-4 w-full" />
        </Card>
      ) ) }
    </div>
  );
}

function Numbers( { stats }: { readonly stats: Stats } ): JSX.Element {
  const { totals, popular, most_helpful: helpful, recent } = stats;
  const mostViews = Math.max( ...popular.map( ( { views } ) => views ) );
  const votes = totals.positive + totals.negative;
  const added = applyFilters(
    FILTERS.DASHBOARD_SECTIONS,
    []
  ) as DashboardSection[];

  return (
    <div className="flex flex-col gap-4">
      <dl className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard
          icon={ BookOpen }
          label={ __( 'Docs', 'wedocs' ) }
          value={ count( totals.docs ) }
          help={
            totals.drafts
              ? sprintf(
                  /* translators: 1: number of published docs, 2: number of docs that are not published. */
                  __( '%1$s published, %2$s not published', 'wedocs' ),
                  count( totals.published ),
                  count( totals.drafts )
                )
              : __( 'All published', 'wedocs' )
          }
        />
        <StatCard
          icon={ FileText }
          label={ __( 'Articles', 'wedocs' ) }
          value={ count( totals.articles ) }
          help={ sprintf(
            /* translators: %s: number of people who wrote docs. */
            _n(
              'By %s contributor',
              'By %s contributors',
              totals.contributors,
              'wedocs'
            ),
            count( totals.contributors )
          ) }
        />
        <StatCard
          icon={ Eye }
          label={ __( 'Views', 'wedocs' ) }
          value={ count( totals.views ) }
          help={ __( 'Across all docs', 'wedocs' ) }
        />
        <StatCard
          icon={ ThumbsUp }
          label={ __( 'Found helpful', 'wedocs' ) }
          value={ percent( totals.helpful_rate ) }
          help={
            votes
              ? sprintf(
                  /* translators: 1: number of readers who voted yes, 2: number of readers who voted no. */
                  __( '%1$s yes, %2$s no', 'wedocs' ),
                  count( totals.positive ),
                  count( totals.negative )
                )
              : __( 'No votes yet', 'wedocs' )
          }
        />
      </dl>
      <div className="grid items-start gap-4 lg:grid-cols-2">
        <List
          title={ __( 'Most viewed', 'wedocs' ) }
          empty={ __(
            'No views yet. They show here once visitors read your docs.',
            'wedocs'
          ) }
        >
          { popular.map( ( doc ) => (
            <Ranked
              key={ doc.id }
              doc={ doc }
              value={ count( doc.views ) }
              share={ ( doc.views / mostViews ) * 100 }
            />
          ) ) }
        </List>
        <List
          title={ __( 'Most helpful', 'wedocs' ) }
          empty={ __(
            'No votes yet. Readers vote at the end of an article.',
            'wedocs'
          ) }
        >
          { helpful.map( ( doc ) => (
            <Ranked
              key={ doc.id }
              doc={ doc }
              value={ percent( doc.percentage ) }
              share={ doc.percentage }
            />
          ) ) }
        </List>
      </div>
      <List
        title={ __( 'Changed last', 'wedocs' ) }
        empty={ __( 'No docs yet', 'wedocs' ) }
      >
        { recent.map( ( doc ) => (
          <li
            key={ doc.id }
            className="flex min-h-13 items-center gap-3 last:-mb-3"
          >
            <DocTitle doc={ doc } />
            <span className="flex shrink-0 items-center gap-2 text-[13px] sm:w-32">
              <StatusDot status={ doc.status } />
              { /* The dot says it to screen readers. */ }
              <span aria-hidden="true" className="hidden sm:inline">
                { STATUS_LABELS[ doc.status ] }
              </span>
            </span>
            <span className="hidden w-28 shrink-0 text-[13px] sm:block">
              { sprintf(
                /* translators: %s: number of views. */
                _n( '%s view', '%s views', doc.views, 'wedocs' ),
                count( doc.views )
              ) }
            </span>
            <span className="shrink-0 text-[13px] text-muted-foreground sm:w-24">
              <LastChange date={ doc.changed } />
            </span>
            <LinkButton
              href={ doc.link }
              external
              variant="ghost"
              size="icon-sm"
              aria-label={ sprintf(
                /* translators: %s: title of a doc. */
                __( 'View %s (opens in a new tab)', 'wedocs' ),
                doc.title
              ) }
            >
              <ExternalLink aria-hidden="true" />
            </LinkButton>
          </li>
        ) ) }
      </List>
      { added.map( ( { id, element: Section } ) => (
        <Section key={ id } stats={ stats } />
      ) ) }
    </div>
  );
}

export function DashboardScreen( {
  stats,
  error,
  onRetry,
}: DashboardScreenProps ): JSX.Element {
  let body = <Loading />;

  if ( stats?.totals.docs ) {
    body = <Numbers stats={ stats } />;
  } else if ( stats || error ) {
    body = (
      <Card className="shadow-card ring-0">
        { stats ? (
          <EmptyState
            icon={ ChartNoAxesColumn }
            title={ __( 'Nothing to report yet', 'wedocs' ) }
            description={ __(
              'Numbers show here once your site has docs.',
              'wedocs'
            ) }
            action={
              <LinkButton to="/">{ __( 'Go to Docs', 'wedocs' ) }</LinkButton>
            }
          />
        ) : (
          <LoadError
            title={ __( 'The numbers could not be loaded', 'wedocs' ) }
            message={ error ?? '' }
            onRetry={ onRetry }
          />
        ) }
      </Card>
    );
  }

  return (
    <>
      <PageHeader
        title={ __( 'Dashboard', 'wedocs' ) }
        description={ __( 'How your documentation is doing.', 'wedocs' ) }
      />
      <PageBody>{ body }</PageBody>
    </>
  );
}
