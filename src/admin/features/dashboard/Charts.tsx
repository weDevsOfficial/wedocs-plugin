/** The graphs of the dashboard, in a file of their own: views, and votes. */

import {
  ChartContainer,
  ChartLegend,
  ChartLegendContent,
  ChartTooltip,
  ChartTooltipContent,
  recharts,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { ChevronRight } from 'lucide-react';
import type { ComponentProps, JSX } from 'react';

import { useBoot } from '@/shared/hooks/useBoot';
import { language } from '@/shared/utils/dates';
import { compact, count } from '@/shared/utils/numbers';
import type { Day, Stats } from '@/stores/analytics';

import { Panel } from './lists';

const { Area, AreaChart, Bar, BarChart, CartesianGrid, XAxis, YAxis } =
  recharts;

/** One point of a graph: a day, or the days from `day` to `last`. */
interface Point extends Day {
  readonly last: string;
}

// A day has no time zone: read and written as UTC it stays that day.
const dates = () =>
  new Intl.DateTimeFormat( language(), {
    month: 'short',
    day: 'numeric',
    timeZone: 'UTC',
  } );
const shortDay = ( day: string ) => dates().format( new Date( day ) );
const span = ( { day, last }: Point ) =>
  dates().formatRange( new Date( day ), new Date( last ) );

/**
 * Weeks that end today. The first one is shorter when the days do not fill it.
 * @param days
 */
function weeks( days: readonly Day[] ): Point[] {
  const points: Point[] = [];

  for ( let end = days.length; end > 0; end -= 7 ) {
    const week = days.slice( Math.max( 0, end - 7 ), end );
    const sum = ( key: Exclude< keyof Day, 'day' > ) =>
      week.reduce( ( total, day ) => total + day[ key ], 0 );

    points.unshift( {
      day: week[ 0 ]!.day,
      last: week[ week.length - 1 ]!.day,
      views: sum( 'views' ),
      yes: sum( 'yes' ),
      no: sum( 'no' ),
      searches: sum( 'searches' ),
      missed: sum( 'missed' ),
    } );
  }

  return points;
}

type Series = 'views' | 'yes' | 'no';
type ChartConfig = ComponentProps< typeof ChartContainer >[ 'config' ];

function Numbers( {
  id,
  points,
  series,
  config,
}: {
  readonly id: string;
  readonly points: readonly Point[];
  readonly series: readonly Series[];
  readonly config: ChartConfig;
} ): JSX.Element {
  return (
    <details
      data-testid={ `wedocs-dashboard-${ id }-table` }
      className="group mt-4"
    >
      <summary
        data-testid={ `wedocs-dashboard-${ id }-fold` }
        className="flex w-fit cursor-pointer list-none items-center gap-1 rounded-sm text-[13px] text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring [&::-webkit-details-marker]:hidden"
      >
        <ChevronRight
          aria-hidden="true"
          className="size-4 group-open:rotate-90 rtl:rotate-180 rtl:group-open:rotate-90"
        />
        { __( 'Show as a table', 'wedocs' ) }
      </summary>
      <div
        role="region"
        aria-labelledby={ `wedocs-dashboard-${ id }-title` }
        // It scrolls, so the keyboard has to reach it.

        tabIndex={ 0 }
        className="mt-2 max-h-60 overflow-y-auto rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
      >
        <table className="w-full text-[13px] tabular-nums">
          <thead className="sticky top-0 bg-card">
            <tr>
              <th scope="col" className="py-1.5 text-start font-medium">
                { __( 'Date', 'wedocs' ) }
              </th>
              { series.map( ( key ) => (
                <th
                  key={ key }
                  scope="col"
                  className="py-1.5 pe-2 text-end font-medium"
                >
                  { config[ key ]?.label }
                </th>
              ) ) }
            </tr>
          </thead>
          <tbody>
            { points.map( ( point ) => (
              <tr key={ point.day } className="border-t border-border">
                <th scope="row" className="py-1.5 text-start font-normal">
                  { span( point ) }
                </th>
                { series.map( ( key ) => (
                  <td key={ key } className="py-1.5 pe-2 text-end">
                    { count( point[ key ] ) }
                  </td>
                ) ) }
              </tr>
            ) ) }
          </tbody>
        </table>
      </div>
    </details>
  );
}

const PLOT = 'mt-4 aspect-auto h-60 w-full';

const drawing = ( isRtl: boolean ) => ( {
  accessibilityLayer: true,
  // Half a date stands out beyond the last day.
  margin: { top: 8, right: isRtl ? 0 : 20, left: isRtl ? 20 : 0, bottom: 0 },
  // recharts turns the axes itself; SVG would turn the side its labels hang on
  // a second time. Not in CSS: the stylesheet for RTL swaps the word.
  direction: 'ltr',
} );

// What both graphs share. Called, not rendered: recharts only knows its own parts.
function axes( isRtl: boolean ): JSX.Element[] {
  return [
    <CartesianGrid key="grid" vertical={ false } stroke="var(--border)" />,
    <XAxis
      key="x"
      dataKey="day"
      reversed={ isRtl }
      tickLine={ false }
      axisLine={ false }
      tickMargin={ 8 }
      minTickGap={ 16 }
      tickFormatter={ shortDay }
    />,
    <YAxis
      key="y"
      orientation={ isRtl ? 'right' : 'left' }
      width={ 32 }
      tickLine={ false }
      axisLine={ false }
      allowDecimals={ false }
      tickFormatter={ compact }
    />,
  ];
}

function tooltip( config: ChartConfig, cursor: object ): JSX.Element {
  return (
    <ChartTooltip
      cursor={ cursor }
      isAnimationActive={ false }
      content={
        <ChartTooltipContent
          labelFormatter={ ( _, [ item ] ) => span( item?.payload as Point ) }
          formatter={ ( value, name, item ) => (
            <>
              <span
                aria-hidden="true"
                className="h-0.5 w-3 self-center rounded-full"
                style={ { background: item.color } }
              />
              <span className="font-semibold">
                { count( Number( value ) ) }
              </span>
              <span className="text-muted-foreground">
                { config[ name as Series ]?.label }
              </span>
            </>
          ) }
        />
      }
    />
  );
}

function Views( { points }: { readonly points: Point[] } ): JSX.Element {
  const { isRtl } = useBoot();
  const config: ChartConfig = {
    views: { label: __( 'Views', 'wedocs' ), color: 'var(--primary)' },
  };

  return (
    <>
      <ChartContainer config={ config } className={ PLOT }>
        <AreaChart
          { ...drawing( isRtl ) }
          data={ points }
          aria-label={ __( 'Views per day', 'wedocs' ) }
        >
          { axes( isRtl ) }
          { tooltip( config, { stroke: 'var(--dashes)' } ) }
          <Area
            dataKey="views"
            // Straight from day to day: a curve would show views nobody made.
            type="linear"
            stroke="var(--color-views)"
            strokeWidth={ 2 }
            strokeLinejoin="round"
            strokeLinecap="round"
            fill="var(--color-views)"
            fillOpacity={ 0.1 }
            // One day alone makes no line.
            dot={ points.length < 2 && { r: 4, fillOpacity: 1 } }
            activeDot={ { r: 5, stroke: 'var(--card)', strokeWidth: 2 } }
            isAnimationActive={ false }
          />
        </AreaChart>
      </ChartContainer>
      <Numbers
        id="views-chart"
        points={ points }
        series={ [ 'views' ] }
        config={ config }
      />
    </>
  );
}

function Votes( {
  points,
  label,
}: {
  readonly points: Point[];
  readonly label: string;
} ): JSX.Element {
  const { isRtl } = useBoot();
  const config: ChartConfig = {
    yes: { label: __( 'Yes', 'wedocs' ), color: 'var(--primary)' },
    no: { label: __( 'No', 'wedocs' ), color: 'var(--destructive)' },
  };

  return (
    <>
      <ChartContainer config={ config } className={ PLOT }>
        <BarChart
          { ...drawing( isRtl ) }
          data={ points }
          barGap={ 2 }
          barCategoryGap="20%"
          aria-label={ label }
        >
          { axes( isRtl ) }
          { tooltip( config, { fill: 'var(--muted)' } ) }
          <ChartLegend
            verticalAlign="top"
            content={ <ChartLegendContent className="justify-start" /> }
          />
          { ( [ 'yes', 'no' ] as const ).map( ( key ) => (
            <Bar
              key={ key }
              dataKey={ key }
              fill={ `var(--color-${ key })` }
              radius={ [ 4, 4, 0, 0 ] }
              maxBarSize={ 24 }
              isAnimationActive={ false }
            />
          ) ) }
        </BarChart>
      </ChartContainer>
      <Numbers
        id="votes-chart"
        points={ points }
        series={ [ 'yes', 'no' ] }
        config={ config }
      />
    </>
  );
}

export default function Charts( {
  stats: { daily, period, counts },
}: {
  readonly stats: Stats;
} ): JSX.Element {
  const days = daily.map( ( day ) => ( { ...day, last: day.day } ) );
  // Ninety pairs of bars do not fit in a card.
  const weekly = period.days === 90;
  const perVote = weekly
    ? __( 'Votes per week', 'wedocs' )
    : __( 'Votes per day', 'wedocs' );

  return (
    <div className="grid gap-6 lg:grid-cols-2">
      <Panel
        id="views-chart"
        title={ __( 'Views', 'wedocs' ) }
        note={ __( 'Views per day', 'wedocs' ) }
        empty={ __( 'No views in these days', 'wedocs' ) }
        hint={ __( 'A line with the views of each day shows here.', 'wedocs' ) }
      >
        { counts.view.now ? <Views points={ days } /> : null }
      </Panel>
      <Panel
        id="votes-chart"
        title={ __( 'Was it helpful?', 'wedocs' ) }
        note={ perVote }
        empty={ __( 'No votes in these days', 'wedocs' ) }
        hint={ __(
          'What readers answer at the end of an article shows here.',
          'wedocs'
        ) }
      >
        { counts.vote_yes.now + counts.vote_no.now ? (
          <Votes points={ weekly ? weeks( daily ) : days } label={ perVote } />
        ) : null }
      </Panel>
    </div>
  );
}
