/** The Premium route: what weDocs Pro has and what it costs. It is there only without weDocs Pro. */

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

import logos from '@/assets/premium/logos-strip.png';
import payOne from '@/assets/premium/pay-1.png';
import payTwo from '@/assets/premium/pay-2.png';
import payThree from '@/assets/premium/pay-3.png';
import payFour from '@/assets/premium/pay-4.png';
import payFive from '@/assets/premium/pay-5.png';
import paySix from '@/assets/premium/pay-6.png';
import refundBadge from '@/assets/premium/refund-badge.svg';
import videoThumbnail from '@/assets/premium/video-thumbnail.png';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';

import {
  COMPARISON,
  COUPON,
  DOKAN_DOC_URL,
  FEATURES,
  IN_EVERY_PLAN,
  PLANS,
  PRICING_URL,
  VIDEO_URL,
} from './content';
import type { Plan } from './content';

const PAYMENTS = [ payOne, payTwo, payThree, payFour, payFive, paySix ];

function UpgradeLink( {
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

function Section( {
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
function Banner( {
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

function Comparison(): JSX.Element {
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
function Video(): JSX.Element {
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

function Pricing(): JSX.Element {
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

export default function PremiumPage(): JSX.Element {
  return (
    <>
      <PageHeader
        title={ __( 'Premium', 'wedocs' ) }
        description={ __( 'What weDocs Pro adds to your docs.', 'wedocs' ) }
        actions={ <UpgradeLink /> }
      />
      <PageBody>
        <div className="flex flex-col gap-12 pb-6">
          <Banner
            title={ __(
              'A Knowledgebase Built for Growing Products',
              'wedocs'
            ) }
          >
            <p className="mt-4 text-[15px] leading-7 text-white/80">
              { __(
                'Secure your documentation with public and private access, role-based permissions, a floating contact form, and Cloudflare Turnstile spam protection.',
                'wedocs'
              ) }
            </p>
            <p className="mt-3 text-[15px] leading-7 text-white/80">
              { __(
                'Upgrade to weDocs Pro for advanced control, and add the AI-powered chatbot when you need instant answers from your docs.',
                'wedocs'
              ) }
            </p>
            <div className="mt-7 flex flex-wrap items-center gap-4">
              <UpgradeLink />
              <p className="flex h-12 items-center gap-2 rounded-xl border border-white/25 px-4 text-[15px] text-white/80">
                { __( 'Coupon:', 'wedocs' ) }
                <strong className="font-semibold text-white">{ COUPON }</strong>
              </p>
              <p className="text-[15px] font-semibold">
                { __( 'Up to 25% Off', 'wedocs' ) }
              </p>
            </div>
          </Banner>
          <Section
            title={ __(
              'Powerful Features Available Only in weDocs Pro',
              'wedocs'
            ) }
            text={ __(
              "You've started with Lite. Now unlock access restrictions, powerful frontend search, custom layouts, doc duplication, priority support, and more.",
              'wedocs'
            ) }
          >
            <Comparison />
          </Section>
          <Section
            title={ __(
              'AI Powered Features for Better Documentation',
              'wedocs'
            ) }
            text={ __(
              'Everything you need to build, manage, and grow your documentation on WordPress.',
              'wedocs'
            ) }
          >
            <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
              { FEATURES.map( ( { icon: Icon, title, text } ) => (
                <li key={ title } className="flex">
                  <Card className="w-full gap-0 p-5 shadow-card ring-0">
                    <Icon aria-hidden="true" className="size-6 text-primary" />
                    <h3 className="mt-4 text-base font-semibold">{ title }</h3>
                    <p className="mt-1.5 text-sm leading-6 text-muted-foreground">
                      { text }
                    </p>
                  </Card>
                </li>
              ) ) }
            </ul>
            <div className="mt-6">
              <UpgradeLink>
                { __( 'Show all the Pro Features', 'wedocs' ) }
              </UpgradeLink>
            </div>
          </Section>
          <Section
            title={ __( 'Dokan Support for weDocs', 'wedocs' ) }
            text={ __(
              'This feature lets marketplace owners create vendor-specific documentation to simplify onboarding, store management, policies, payments, and other resources.',
              'wedocs'
            ) }
          >
            <div className="max-w-3xl">
              <Video />
              <div className="mt-6">
                <UpgradeLink href={ DOKAN_DOC_URL }>
                  { __( 'Learn More', 'wedocs' ) }
                </UpgradeLink>
              </div>
            </div>
          </Section>
          <Pricing />
          <Card className="flex-col items-start gap-8 p-6 shadow-card ring-0 sm:p-8 lg:flex-row lg:items-center lg:justify-between">
            <div className="min-w-0">
              <h2 className="text-xl font-semibold leading-8">
                { __( 'Our Fair Refund Policy', 'wedocs' ) }
              </h2>
              <p className="mt-2 max-w-2xl text-sm leading-6 text-muted-foreground">
                { __(
                  "We guarantee your satisfaction, 100%, with our help & support service. However, if our plugin still doesn't meet your needs, we'll happily provide full refund within 14 days of your purchase.",
                  'wedocs'
                ) }
              </p>
              <div className="mt-5 flex flex-wrap items-center gap-4">
                <span className="text-[13px] font-semibold">
                  { __( 'Payment Options:', 'wedocs' ) }
                </span>
                { PAYMENTS.map( ( logo ) => (
                  <img
                    key={ logo }
                    src={ logo }
                    alt=""
                    className="h-7 w-auto"
                  />
                ) ) }
              </div>
            </div>
            <img
              src={ refundBadge }
              alt={ __( '14-day money back guarantee', 'wedocs' ) }
              className="size-36 shrink-0"
            />
          </Card>
          <Section title={ __( 'From the trusted team behind:', 'wedocs' ) }>
            <Card className="p-6 shadow-card ring-0">
              <div>
                <img
                  src={ logos }
                  alt={ __(
                    'The logos of Dokan, WP User Frontend, WP ERP, WP Project Manager, FlyWP, WP Hive and weMail',
                    'wedocs'
                  ) }
                  className="h-auto w-full max-w-4xl"
                />
              </div>
            </Card>
          </Section>
          <Banner
            title={ __(
              'Build a Complete Knowledge Base with One Powerful Plugin',
              'wedocs'
            ) }
          >
            <p className="mt-4 text-[15px] leading-7 text-white/80">
              { __(
                'Create docs, restrict access, add AI-powered answers, and support your users. Everything you need, all in one place.',
                'wedocs'
              ) }
            </p>
            <div className="mt-7">
              <UpgradeLink />
            </div>
          </Banner>
        </div>
      </PageBody>
    </>
  );
}
