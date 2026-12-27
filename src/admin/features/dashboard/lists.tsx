/** The lists of the dashboard: which docs do well, which need work, and what changed. */

import { Card } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ExternalLink } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LastChange } from '@/shared/components/LastChange';
import { LinkButton } from '@/shared/components/LinkButton';
import { STATUS_LABELS, StatusDot } from '@/shared/components/StatusDot';
import { timeSince } from '@/shared/utils/dates';
import { useBoot } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';
import { count, percent } from '@/shared/utils/numbers';
import type { DocLink, Stats } from '@/stores/analytics';

import { newDocUrl } from './newDocUrl';

/**
 * A card with a title. It fills its place in the grid, and says what will be
 * there while it has nothing.
 * @param root0
 * @param root0.id
 * @param root0.title
 * @param root0.note
 * @param root0.empty
 * @param root0.hint
 * @param root0.children
 */
export function Panel( {
  id,
  title,
  note,
  empty,
  hint,
  children,
}: {
  /** The end of its test id. */
  readonly id: string;
  readonly title: string;
  readonly note?: string;
  /** What to say while there is nothing. */
  readonly empty: string;
  /** What will be there. */
  readonly hint?: string;
  /** Null when there is nothing. */
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <Card
      data-testid={ `wedocs-dashboard-${ id }` }
      className="min-w-0 gap-0 p-5 shadow-card ring-0"
    >
      <h2
        id={ `wedocs-dashboard-${ id }-title` }
        className="text-base font-semibold"
      >
        { title }
      </h2>
      { note ? (
        <p className="mt-0.5 text-[13px] text-muted-foreground">{ note }</p>
      ) : null }
      { children ?? (
        <div
          data-testid={ `wedocs-dashboard-${ id }-empty` }
          className="mx-auto flex max-w-sm flex-1 flex-col justify-center"
        >
          <EmptyState size="compact" title={ empty } description={ hint } />
        </div>
      ) }
    </Card>
  );
}

function List( {
  children,
  ...panel
}: Omit< Parameters< typeof Panel >[ 0 ], 'children' > & {
  readonly children: readonly ReactNode[];
} ): JSX.Element {
  return (
    <Panel { ...panel }>
      { children.length ? (
        <ul className="mt-3 divide-y divide-border">{ children }</ul>
      ) : null }
    </Panel>
  );
}

function DocTitle( {
  doc,
  list,
}: {
  readonly doc: DocLink;
  /** Name of the list it is in, for its test id. */
  readonly list: string;
} ): JSX.Element {
  const title = doc.title || __( '(no title)', 'wedocs' );

  return (
    <a
      data-testid={ `wedocs-dashboard-open-${ list }-${ doc.id }` }
      // Null: text without a link.
      href={ doc.edit ?? undefined }
      title={ title }
      className="min-w-0 flex-1 truncate rounded-sm py-1 text-[15px] font-medium outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-ring"
    >
      { title }
    </a>
  );
}

/**
 * A doc with its number, and a bar to compare it with the others.
 * @param root0
 * @param root0.testId
 * @param root0.doc
 * @param root0.value
 * @param root0.detail
 * @param root0.share  From 0 to 100.
 */
function Ranked( {
  testId,
  doc,
  value,
  detail,
  share,
}: {
  readonly testId: string;
  readonly doc: DocLink;
  readonly value: string;
  readonly detail?: string;
  readonly share: number;
} ): JSX.Element {
  return (
    <li data-testid={ testId } className="py-3 last:pb-0">
      <div className="flex items-center gap-3">
        <DocTitle doc={ doc } list={ testId.split( '-' )[ 2 ]! } />
        { detail ? (
          <span className="shrink-0 text-[13px] text-muted-foreground">
            { detail }
          </span>
        ) : null }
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

/**
 * The lists about the chosen days.
 * @param root0
 * @param root0.stats
 */
export function PeriodLists( {
  stats,
}: {
  readonly stats: Stats;
} ): JSX.Element {
  const { urls } = useBoot();
  const canCreate = useCan( CAPS.CREATE_DOCS );
  const { days } = stats.period;
  const mostViews = Math.max( ...stats.popular.map( ( { views } ) => views ) );
  const inDays = sprintf(
    /* translators: %s: number of days. */
    _n( 'In the last %s day', 'In the last %s days', days, 'wedocs' ),
    count( days )
  );

  return (
    <div className="grid gap-4 lg:grid-cols-2">
      <List
        id="viewed"
        title={ __( 'Most viewed', 'wedocs' ) }
        note={ inDays }
        empty={ __( 'No views in these days', 'wedocs' ) }
        hint={ __( 'The docs visitors read the most show here.', 'wedocs' ) }
      >
        { stats.popular.map( ( doc ) => (
          <Ranked
            key={ doc.id }
            testId={ `wedocs-dashboard-viewed-${ doc.id }` }
            doc={ doc }
            value={ count( doc.views ) }
            share={ ( doc.views / mostViews ) * 100 }
          />
        ) ) }
      </List>
      <List
        id="helpful"
        title={ __( 'Most helpful', 'wedocs' ) }
        note={ inDays }
        empty={ __( 'No good votes in these days', 'wedocs' ) }
        hint={ __( 'The docs with the most “yes” votes show here.', 'wedocs' ) }
      >
        { stats.most_helpful.map( ( doc ) => (
          <Ranked
            key={ doc.id }
            testId={ `wedocs-dashboard-helpful-${ doc.id }` }
            doc={ doc }
            value={ percent( doc.percentage ) }
            detail={ sprintf(
              /* translators: %s: number of votes. */
              _n(
                '%s vote',
                '%s votes',
                doc.positive + doc.negative,
                'wedocs'
              ),
              count( doc.positive + doc.negative )
            ) }
            share={ doc.percentage }
          />
        ) ) }
      </List>
      <List
        id="needs-work"
        title={ __( 'Needs work', 'wedocs' ) }
        note={ sprintf(
          /* translators: %s: number of days. */
          _n(
            'Most “no” votes in the last %s day, then what was not changed for 6 months',
            'Most “no” votes in the last %s days, then what was not changed for 6 months',
            days,
            'wedocs'
          ),
          count( days )
        ) }
        empty={ __( 'Nothing to do', 'wedocs' ) }
        hint={ __(
          'Docs with “no” votes, or without a change for 6 months, show here.',
          'wedocs'
        ) }
      >
        { stats.needs_work.map( ( doc ) => {
          const votes = doc.positive + doc.negative;

          return (
            <li
              key={ doc.id }
              data-testid={ `wedocs-dashboard-needs-work-${ doc.id }` }
              className="flex flex-col py-2.5 last:pb-0"
            >
              <span className="flex">
                <DocTitle doc={ doc } list="needs-work" />
              </span>
              <span className="text-[13px] text-muted-foreground">
                { doc.negative
                  ? sprintf(
                      /* translators: 1: number of "no" votes, 2: number of all votes. */
                      _n(
                        '%1$s of %2$s vote was “no”',
                        '%1$s of %2$s votes were “no”',
                        votes,
                        'wedocs'
                      ),
                      count( doc.negative ),
                      count( votes )
                    )
                  : sprintf(
                      /* translators: %s: a time, for example "8 mths". */
                      __( 'Not changed for %s', 'wedocs' ),
                      timeSince( doc.changed )
                    ) }
              </span>
            </li>
          );
        } ) }
      </List>
      <List
        id="not-found"
        title={ __( 'Searches without a result', 'wedocs' ) }
        note={ sprintf(
          /* translators: %s: number of days. */
          _n(
            'What readers missed in the last %s day. The number counts every search for it.',
            'What readers missed in the last %s days. The number counts every search for it.',
            days,
            'wedocs'
          ),
          count( days )
        ) }
        empty={ __( 'No search without a result in these days', 'wedocs' ) }
        hint={ __( 'The words readers look for in vain show here.', 'wedocs' ) }
      >
        { stats.not_found.map( ( { term, searches, last }, index ) => (
          <li
            key={ term }
            data-testid={ `wedocs-dashboard-not-found-${ index + 1 }` }
            className="flex min-h-13 items-center gap-3 last:-mb-3"
          >
            <span
              title={ term }
              className="min-w-0 flex-1 truncate text-[15px] font-medium"
            >
              { term }
            </span>
            <span className="shrink-0 text-[13px]">
              { sprintf(
                /* translators: %s: number of searches. */
                _n( '%s search', '%s searches', searches, 'wedocs' ),
                count( searches )
              ) }
            </span>
            <span className="shrink-0 text-[13px] text-muted-foreground sm:w-18">
              <LastChange date={ last } />
            </span>
            { canCreate ? (
              <LinkButton
                data-testid={ `wedocs-dashboard-write-${ index + 1 }` }
                variant="ghost"
                size="sm"
                className="text-primary"
                href={ newDocUrl( urls.admin, term ) }
                aria-label={ sprintf(
                  /* translators: %s: words somebody searched for. */
                  __( 'Write about “%s”', 'wedocs' ),
                  term
                ) }
              >
                { __( 'Write it', 'wedocs' ) }
              </LinkButton>
            ) : null }
          </li>
        ) ) }
      </List>
    </div>
  );
}

export function ChangedLast( {
  docs,
}: {
  readonly docs: Stats[ 'recent' ];
} ): JSX.Element {
  return (
    <List
      id="recent"
      title={ __( 'Changed last', 'wedocs' ) }
      empty={ __( 'No docs yet', 'wedocs' ) }
    >
      { docs.map( ( doc ) => (
        <li
          key={ doc.id }
          data-testid={ `wedocs-dashboard-recent-${ doc.id }` }
          className="flex min-h-13 items-center gap-3 last:-mb-3"
        >
          <DocTitle doc={ doc } list="recent" />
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
            data-testid={ `wedocs-dashboard-view-${ doc.id }` }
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
  );
}
