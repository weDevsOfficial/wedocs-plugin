/** The cards at the top of the dashboard: one number each. */

import { Card } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  BookOpen,
  Eye,
  FileText,
  Layers,
  Minus,
  PencilLine,
  Search,
  SearchX,
  ThumbsUp,
  TrendingDown,
  TrendingUp,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { JSX } from 'react';

import { count, percent } from '@/shared/utils/numbers';
import type { Count, Stats } from '@/stores/analytics';

const share = ( part: number, all: number ) =>
  all ? ( part / all ) * 100 : null;

/**
 * What a number did against as many days before.
 * @param root0
 * @param root0.now
 * @param root0.before
 * @param root0.period
 * @param root0.lessIsBetter
 * @param root0.points
 */
function Change( {
  now,
  before,
  period: { days, compared },
  lessIsBetter = false,
  points = false,
}: {
  readonly now: number;
  /** Null when there is nothing to compare with. */
  readonly before: number | null;
  readonly period: Stats[ 'period' ];
  readonly lessIsBetter?: boolean;
  /** Both are a share of a hundred: the change is in points. */
  readonly points?: boolean;
} ): JSX.Element {
  let change = 0;
  let text = '';

  if ( ! compared ) {
    text = sprintf(
      /* translators: %s: number of days. */
      _n(
        'The %s day before was not counted in full',
        'The %s days before were not counted in full',
        days,
        'wedocs'
      ),
      count( days )
    );
  } else if ( before === null || ( ! before && now && ! points ) ) {
    text = sprintf(
      /* translators: %s: number of days. */
      _n(
        'None in the %s day before',
        'None in the %s days before',
        days,
        'wedocs'
      ),
      count( days )
    );
  } else {
    change = Math.round(
      points ? now - before : share( now - before, before ) ?? 0
    );

    const size = points
      ? sprintf(
          /* translators: %s: a number of percentage points. */
          _n( '%s point', '%s points', Math.abs( change ), 'wedocs' ),
          count( Math.abs( change ) )
        )
      : percent( Math.abs( change ) );

    if ( change > 0 ) {
      text = sprintf(
        /* translators: 1: how much, for example "12%" or "3 points", 2: number of days. */
        _n(
          '%1$s more than the %2$s day before',
          '%1$s more than the %2$s days before',
          days,
          'wedocs'
        ),
        size,
        count( days )
      );
    } else if ( change < 0 ) {
      text = sprintf(
        /* translators: 1: how much, for example "12%" or "3 points", 2: number of days. */
        _n(
          '%1$s less than the %2$s day before',
          '%1$s less than the %2$s days before',
          days,
          'wedocs'
        ),
        size,
        count( days )
      );
    } else {
      text = sprintf(
        /* translators: %s: number of days. */
        _n(
          'About the same as the %s day before',
          'About the same as the %s days before',
          days,
          'wedocs'
        ),
        count( days )
      );
    }
  }

  let Icon = Minus;
  let colour = 'text-muted-foreground';

  if ( change ) {
    Icon = change > 0 ? TrendingUp : TrendingDown;
    colour = change > 0 === lessIsBetter ? 'text-destructive' : 'text-success';
  }

  return (
    <span className={ `mt-1 flex items-start gap-1.5 text-[13px] ${ colour }` }>
      <Icon aria-hidden="true" className="mt-0.5 size-4 shrink-0" />
      { text }
    </span>
  );
}

function StatCard( {
  id,
  icon: Icon,
  label,
  value,
  change,
  help,
}: {
  readonly id: string;
  readonly icon: LucideIcon;
  readonly label: string;
  readonly value: string;
  readonly change: JSX.Element | null;
  readonly help: string;
} ): JSX.Element {
  return (
    <Card
      data-testid={ `wedocs-dashboard-card-${ id }` }
      className="gap-0 p-4 shadow-card ring-0 sm:p-5"
    >
      <dt className="flex items-center gap-2.5 text-[15px] font-medium">
        <Icon aria-hidden="true" className="size-5 shrink-0 text-primary" />
        { label }
      </dt>
      <dd className="mt-3">
        <span className="block text-2xl leading-10 font-semibold text-success sm:text-3xl sm:leading-10">
          { value }
        </span>
        { change }
        <span className="mt-1 block text-[13px] text-muted-foreground">
          { help }
        </span>
      </dd>
    </Card>
  );
}

function SmallCard( {
  id,
  icon: Icon,
  label,
  value,
  help,
}: {
  readonly id: string;
  readonly icon: LucideIcon;
  readonly label: string;
  readonly value: number;
  readonly help: string;
} ): JSX.Element {
  return (
    <Card
      data-testid={ `wedocs-dashboard-card-${ id }` }
      className="gap-0 px-4 py-3.5 shadow-card ring-0 sm:px-5"
    >
      <dt className="flex items-center gap-2.5 font-medium">
        <Icon
          aria-hidden="true"
          className="size-4.5 shrink-0 text-muted-foreground"
        />
        { label }
      </dt>
      <dd className="mt-1 flex flex-wrap items-baseline gap-x-2.5">
        <span className="text-xl leading-8 font-semibold text-success">
          { count( value ) }
        </span>
        <span className="text-[13px] text-muted-foreground">{ help }</span>
      </dd>
    </Card>
  );
}

/**
 * What readers did in the chosen days.
 * @param root0
 * @param root0.stats
 */
export function StatCards( {
  stats: { counts, totals, period },
}: {
  readonly stats: Stats;
} ): JSX.Element {
  const {
    view,
    vote_yes: yes,
    vote_no: no,
    search,
    search_none: none,
  } = counts;
  const change = ( { now, before }: Count, lessIsBetter = false ) => (
    <Change
      now={ now }
      before={ before }
      period={ period }
      lessIsBetter={ lessIsBetter }
    />
  );
  const rate = share( yes.now, yes.now + no.now );
  const missed = share( none.now, search.now );

  return (
    <dl className="grid grid-cols-2 gap-4 lg:grid-cols-4">
      <StatCard
        id="views"
        icon={ Eye }
        label={ __( 'Views', 'wedocs' ) }
        value={ count( view.now ) }
        change={ change( view ) }
        help={ sprintf(
          /* translators: %s: number of views since weDocs was installed. */
          __( '%s of all time', 'wedocs' ),
          count( totals.views )
        ) }
      />
      <StatCard
        id="helpful"
        icon={ ThumbsUp }
        label={ __( 'Found helpful', 'wedocs' ) }
        value={ rate === null ? __( 'No votes', 'wedocs' ) : percent( rate ) }
        change={
          rate === null ? null : (
            <Change
              now={ rate }
              before={ share(
                yes.before ?? 0,
                ( yes.before ?? 0 ) + ( no.before ?? 0 )
              ) }
              period={ period }
              points
            />
          )
        }
        help={
          rate === null
            ? sprintf(
                /* translators: 1: number of readers who voted yes since weDocs was installed, 2: number who voted no. */
                __( '%1$s yes and %2$s no of all time', 'wedocs' ),
                count( totals.positive ),
                count( totals.negative )
              )
            : sprintf(
                /* translators: 1: number of readers who voted yes, 2: number of readers who voted no. */
                __( '%1$s yes, %2$s no', 'wedocs' ),
                count( yes.now ),
                count( no.now )
              )
        }
      />
      <StatCard
        id="searches"
        icon={ Search }
        label={ __( 'Searches', 'wedocs' ) }
        value={ count( search.now ) }
        change={ change( search ) }
        help={ __( 'By readers, in the docs', 'wedocs' ) }
      />
      <StatCard
        id="not-found"
        icon={ SearchX }
        label={ __( 'Searches without a result', 'wedocs' ) }
        value={ count( none.now ) }
        change={ change( none, true ) }
        help={
          missed === null
            ? __( 'No searches in these days', 'wedocs' )
            : sprintf(
                /* translators: %s: a percentage. */
                __( '%s of the searches', 'wedocs' ),
                percent( missed )
              )
        }
      />
    </dl>
  );
}

/**
 * What the site has now.
 * @param root0
 * @param root0.totals
 */
export function DocCards( { totals }: Pick< Stats, 'totals' > ): JSX.Element {
  return (
    <dl className="grid grid-cols-2 gap-4 lg:grid-cols-4">
      <SmallCard
        id="docs"
        icon={ BookOpen }
        label={ __( 'Docs', 'wedocs' ) }
        value={ totals.docs }
        help={ sprintf(
          /* translators: %s: number of published docs. */
          __( '%s published', 'wedocs' ),
          count( totals.published )
        ) }
      />
      <SmallCard
        id="sections"
        icon={ Layers }
        label={ __( 'Sections', 'wedocs' ) }
        value={ totals.sections }
        help={ __( 'In all docs', 'wedocs' ) }
      />
      <SmallCard
        id="articles"
        icon={ FileText }
        label={ __( 'Articles', 'wedocs' ) }
        value={ totals.articles }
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
      <SmallCard
        id="drafts"
        icon={ PencilLine }
        label={ __( 'Drafts', 'wedocs' ) }
        value={ totals.unpublished }
        help={ __( 'Not published yet', 'wedocs' ) }
      />
    </dl>
  );
}
