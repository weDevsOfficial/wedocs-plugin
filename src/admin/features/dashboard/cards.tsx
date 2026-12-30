/** The cards at the top of the dashboard: one number each. */

import { Card } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  BookOpen,
  Eye,
  FilePenLine,
  FileText,
  Layers,
  Minus,
  Search,
  SearchX,
  ThumbsUp,
  TrendingDown,
  TrendingUp,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { JSX } from 'react';
import { Link } from 'react-router-dom';

import { count, percent } from '@/shared/utils/numbers';
import type { Count, Stats } from '@/stores/analytics';

/** From how many percent, or points, on a change gets a colour. */
const NEWS = 5;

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

    // A few percent up or down is how weeks differ, not news.
    if ( Math.abs( change ) >= NEWS ) {
      colour =
        change > 0 === lessIsBetter ? 'text-destructive' : 'text-success';
    }
  }

  return (
    <span className={ `mt-1 flex items-start gap-1.5 text-[13px] ${ colour }` }>
      <Icon aria-hidden="true" className="mt-0.5 size-4 shrink-0" />
      { text }
    </span>
  );
}

/** The number the large graph is about. */
export type Metric = 'views' | 'helpful' | 'searches' | 'not-found';

/**
 * How the days went, without numbers: the graph under the cards has those.
 * @param root0
 * @param root0.values
 */
function Trend( {
  values,
}: {
  readonly values: readonly number[];
} ): JSX.Element | null {
  const most = Math.max( ...values );

  if ( values.length < 2 || ! most ) {
    return null;
  }

  return (
    <svg
      aria-hidden="true"
      viewBox="0 0 100 28"
      preserveAspectRatio="none"
      className="mt-3 h-7 w-full text-primary rtl:-scale-x-100"
    >
      <polyline
        points={ values
          .map(
            ( value, index ) =>
              `${ ( index / ( values.length - 1 ) ) * 100 },${
                26 - ( value / most ) * 24
              }`
          )
          .join( ' ' ) }
        fill="none"
        stroke="currentColor"
        strokeWidth="1.5"
        strokeLinejoin="round"
        vectorEffect="non-scaling-stroke"
      />
    </svg>
  );
}

function StatCard( {
  id,
  icon: Icon,
  label,
  value,
  change,
  help,
  trend,
  isOpen,
  onOpen,
}: {
  readonly id: Metric;
  readonly icon: LucideIcon;
  readonly label: string;
  readonly value: string;
  readonly change: JSX.Element | null;
  readonly help: string;
  /** The number of each day. */
  readonly trend: readonly number[];
  /** Whether the graph is about it. */
  readonly isOpen: boolean;
  readonly onOpen: ( id: Metric ) => void;
} ): JSX.Element {
  return (
    <button
      type="button"
      data-testid={ `wedocs-dashboard-card-${ id }` }
      aria-pressed={ isOpen }
      onClick={ () => onOpen( id ) }
      className="flex cursor-pointer flex-col rounded-xl bg-card p-4 text-start shadow-card outline-none transition-shadow ring-primary hover:ring-1 focus-visible:ring-2 focus-visible:ring-ring aria-pressed:ring-2 sm:p-5"
    >
      <span className="flex items-center gap-2.5 text-[15px] font-medium">
        <Icon aria-hidden="true" className="size-5 shrink-0 text-primary" />
        { label }
      </span>
      <span className="mt-3 block text-2xl leading-10 font-semibold text-success sm:text-3xl sm:leading-10">
        { value }
      </span>
      { change }
      <span className="mt-1 block text-[13px] text-muted-foreground">
        { help }
      </span>
      <span className="mt-auto block w-full">
        <Trend values={ trend } />
      </span>
    </button>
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
      className="relative gap-0 px-4 py-3.5 shadow-card ring-primary has-[a:hover]:ring-1 sm:px-5"
    >
      <dt className="flex items-center gap-2.5 font-medium">
        <Icon
          aria-hidden="true"
          className="size-4.5 shrink-0 text-muted-foreground"
        />
        { /* All of the card is the link. */ }
        <Link
          data-testid={ `wedocs-dashboard-open-${ id }` }
          to="/docs"
          className="outline-none after:absolute after:inset-0 after:rounded-xl focus-visible:after:ring-2 focus-visible:after:ring-ring"
        >
          { label }
        </Link>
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
 * @param root0.metric
 * @param root0.onMetric
 */
export function StatCards( {
  stats: { counts, totals, period, daily },
  metric,
  onMetric,
}: {
  readonly stats: Stats;
  readonly metric: Metric;
  readonly onMetric: ( metric: Metric ) => void;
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
    <div
      role="group"
      aria-label={ __( 'What the graph shows', 'wedocs' ) }
      className="grid grid-cols-2 gap-4 lg:grid-cols-4"
    >
      <StatCard
        id="views"
        trend={ daily.map( ( day ) => day.views ) }
        isOpen={ metric === 'views' }
        onOpen={ onMetric }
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
        trend={ daily.map( ( day ) => day.yes ) }
        isOpen={ metric === 'helpful' }
        onOpen={ onMetric }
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
        trend={ daily.map( ( day ) => day.searches ) }
        isOpen={ metric === 'searches' }
        onOpen={ onMetric }
        icon={ Search }
        label={ __( 'Searches', 'wedocs' ) }
        value={ count( search.now ) }
        change={ change( search ) }
        help={ __( 'By readers, in the docs', 'wedocs' ) }
      />
      <StatCard
        id="not-found"
        trend={ daily.map( ( day ) => day.missed ) }
        isOpen={ metric === 'not-found' }
        onOpen={ onMetric }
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
    </div>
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
        icon={ FilePenLine }
        label={ __( 'Drafts', 'wedocs' ) }
        value={ totals.unpublished }
        help={ __( 'Not published yet', 'wedocs' ) }
      />
    </dl>
  );
}
