/** The parts of the Premium screen: its cards, the comparison, the video and the prices. */

import {
  Badge,
  Card,
  CrownIcon,
  ToggleGroup,
  ToggleGroupItem,
} from '@wedevs/plugin-ui';
import { createInterpolateElement } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowRight, Bot, Check, Lock, Play } from 'lucide-react';
import { useState } from 'react';
import type { JSX, ReactNode } from 'react';

import videoThumbnail from '@/assets/premium/video-thumbnail.png';
import { LinkButton } from '@/shared/components/LinkButton';

import {
  COMPARISON,
  COUPON,
  IN_EVERY_PLAN,
  PLANS,
  PRICING_URL,
  VIDEO_URL,
} from './content';
import type { Plan } from './content';

export function UpgradeLink( {
  children = __( 'Upgrade to Pro', 'wedocs' ),
  href = PRICING_URL,
}: {
  readonly children?: string;
  readonly href?: string;
} ): JSX.Element {
  return (
    <LinkButton
      href={ href }
      external
      size="lg"
      className="h-12 px-5 text-[15px] font-semibold"
    >
      { children }
      <ArrowRight aria-hidden="true" className="rtl:rotate-180" />
    </LinkButton>
  );
}

export function Section( {
  title,
  text,
  children,
}: {
  readonly title: string;
  readonly text?: ReactNode;
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <section>
      <h2 className="text-xl font-semibold leading-8">{ title }</h2>
      { text ? (
        <p className="mt-1 max-w-2xl text-sm leading-6 text-muted-foreground">
          { text }
        </p>
      ) : null }
      <div className="mt-5">{ children }</div>
    </section>
  );
}

// The dark card at the top and at the end.
export function Banner( {
  title,
  children,
}: {
  readonly title: string;
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <section className="relative overflow-hidden rounded-3xl bg-[#111111] px-6 py-10 text-white sm:px-10 sm:py-12">
      <CrownIcon className="pointer-events-none absolute -end-8 -bottom-10 size-56 rotate-12 opacity-15" />
      <div className="relative max-w-2xl">
        <h2 className="text-2xl font-semibold leading-9 text-white sm:text-3xl sm:leading-11">
          { title }
        </h2>
        { children }
      </div>
    </section>
  );
}

export function Comparison(): JSX.Element {
  const yes = (
    <>
      <Check aria-hidden="true" className="mx-auto size-5 text-success" />
      <span className="sr-only">{ __( 'Included', 'wedocs' ) }</span>
    </>
  );
  const no = (
    <>
      <Lock
        aria-hidden="true"
        className="mx-auto size-4.5 text-muted-foreground/60"
      />
      <span className="sr-only">{ __( 'Not included', 'wedocs' ) }</span>
    </>
  );

  return (
    <Card className="gap-0 py-0 shadow-card ring-0">
      <table className="w-full text-start text-[15px]">
        <thead>
          <tr className="border-b border-border text-sm text-muted-foreground">
            <th scope="col" className="px-6 py-4 text-start font-medium">
              { __( 'Feature', 'wedocs' ) }
            </th>
            <th scope="col" className="w-20 py-4 text-center font-medium">
              { __( 'Lite', 'wedocs' ) }
            </th>
            <th
              scope="col"
              className="w-24 py-4 pe-4 text-center font-semibold text-foreground"
            >
              { __( 'Pro', 'wedocs' ) }
            </th>
          </tr>
        </thead>
        <tbody className="divide-y divide-border">
          { COMPARISON.map( ( { name, free } ) => (
            <tr key={ name }>
              <th
                scope="row"
                className="px-6 py-3 text-start font-medium leading-6"
              >
                { name }
              </th>
              <td className="py-3">{ free ? yes : no }</td>
              <td className="py-3 pe-4">{ yes }</td>
            </tr>
          ) ) }
        </tbody>
      </table>
    </Card>
  );
}

// YouTube hears of the visitor only when the video is started.
export function Video(): JSX.Element {
  const [ playing, setPlaying ] = useState( false );
  const title = __( 'How to mark a doc as vendor docs', 'wedocs' );

  return (
    <div className="relative aspect-video overflow-hidden rounded-2xl bg-[#111111]">
      { playing ? (
        <iframe
          src={ VIDEO_URL }
          title={ title }
          className="absolute inset-0 size-full"
          allow="autoplay; encrypted-media; picture-in-picture"
          allowFullScreen
        />
      ) : (
        <button
          type="button"
          onClick={ () => setPlaying( true ) }
          aria-label={ sprintf(
            /* translators: %s: title of a video. */
            __( 'Play the video: %s', 'wedocs' ),
            title
          ) }
          className="absolute inset-0 size-full outline-none focus-visible:ring-4 focus-visible:ring-ring focus-visible:ring-inset"
        >
          <img
            src={ videoThumbnail }
            alt=""
            className="size-full object-cover"
          />
          <span className="absolute inset-0 m-auto flex size-18 items-center justify-center rounded-full bg-primary text-primary-foreground">
            <Play aria-hidden="true" className="size-7 fill-current" />
          </span>
        </button>
      ) }
    </div>
  );
}

function PlanCard( {
  plan,
  isAnnual,
}: {
  readonly plan: Plan;
  readonly isAnnual: boolean;
} ): JSX.Element {
  return (
    <Card
      className={ `gap-0 p-5 shadow-card ${
        plan.highlighted ? 'ring-2 ring-primary' : 'ring-0'
      }` }
    >
      <div className="flex min-h-7 items-center justify-between gap-2">
        <h3 className="text-base font-semibold">{ plan.name }</h3>
        { plan.badge ? (
          <Badge variant={ plan.highlighted ? 'default' : 'secondary' }>
            { plan.badge }
          </Badge>
        ) : null }
      </div>
      <p className="mt-2 text-sm leading-6 text-muted-foreground xl:min-h-18">
        { plan.text }
      </p>
      <p className="mt-4 text-3xl font-semibold leading-10">
        ${ isAnnual ? plan.annual : plan.lifetime }{ ' ' }
        <span className="text-sm font-normal text-muted-foreground">
          { isAnnual
            ? __( 'a year', 'wedocs' )
            : __( 'once, for life', 'wedocs' ) }
        </span>
      </p>
      <p className="min-h-6 text-sm leading-6 text-muted-foreground">
        { isAnnual ? null : (
          <>
            <span className="sr-only">
              { __( 'Regular price:', 'wedocs' ) }{ ' ' }
            </span>
            <del>${ plan.regular }</del>
          </>
        ) }
      </p>
      <LinkButton
        href={ PRICING_URL }
        external
        variant={ plan.highlighted ? 'default' : 'outline' }
        className="mt-3 h-11 w-full font-semibold"
        aria-label={ sprintf(
          /* translators: %s: name of a plan. */
          __( 'Get started with %s (opens in a new tab)', 'wedocs' ),
          plan.name
        ) }
      >
        { __( 'Get Started', 'wedocs' ) }
      </LinkButton>
      <ul className="mt-5 flex flex-col gap-2.5 text-sm leading-6">
        { [ plan.sites, ...IN_EVERY_PLAN ].map( ( feature, index ) => (
          <li
            key={ feature }
            className={ `flex items-start gap-2.5 ${
              index ? '' : 'font-semibold'
            }` }
          >
            <Check
              aria-hidden="true"
              className="mt-1 size-4 shrink-0 text-success"
            />
            { feature }
          </li>
        ) ) }
      </ul>
    </Card>
  );
}

export function Pricing(): JSX.Element {
  const [ period, setPeriod ] = useState( 'annual' );

  return (
    <Section
      title={ __( 'Simple Pricing That Grows With You', 'wedocs' ) }
      text={ createInterpolateElement(
        sprintf(
          /* translators: %s: a coupon code. Keep the <code> tags around it. */
          __(
            'Get up to 25%% off instantly with the coupon <code>%s</code>.',
            'wedocs'
          ),
          COUPON
        ),
        { code: <strong className="font-semibold text-primary" /> }
      ) }
    >
      <ToggleGroup
        aria-label={ __( 'How you pay', 'wedocs' ) }
        variant="outline"
        value={ [ period ] }
        // One of the two is always on.
        onValueChange={ ( [ next ] ) => next && setPeriod( String( next ) ) }
      >
        <ToggleGroupItem value="annual">
          { __( 'Annual', 'wedocs' ) }
        </ToggleGroupItem>
        <ToggleGroupItem value="lifetime">
          { __( 'Lifetime', 'wedocs' ) }
        </ToggleGroupItem>
      </ToggleGroup>
      <div className="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        { PLANS.map( ( plan ) => (
          <PlanCard
            key={ plan.name }
            plan={ plan }
            isAnnual={ period === 'annual' }
          />
        ) ) }
      </div>
      <Card className="mt-4 flex-row items-center gap-3.5 px-5 py-4 shadow-card ring-0">
        <Bot aria-hidden="true" className="size-6 shrink-0 text-primary" />
        <p className="min-w-0 text-sm leading-6">
          { createInterpolateElement(
            __(
              'The <b>AI Chatbot add-on</b> is available on any plan for <b>$7.99 a month</b>. It cannot be bought for life.',
              'wedocs'
            ),
            { b: <strong className="font-semibold" /> }
          ) }
        </p>
      </Card>
    </Section>
  );
}
