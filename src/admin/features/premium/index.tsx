/** The Premium route: what weDocs Pro has and what it costs. It is there only without weDocs Pro. */

import { Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import type { JSX } from 'react';

import logos from '@/assets/premium/logos-strip.png';
import payOne from '@/assets/premium/pay-1.png';
import payTwo from '@/assets/premium/pay-2.png';
import payThree from '@/assets/premium/pay-3.png';
import payFour from '@/assets/premium/pay-4.png';
import payFive from '@/assets/premium/pay-5.png';
import paySix from '@/assets/premium/pay-6.png';
import refundBadge from '@/assets/premium/refund-badge.svg';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';

import { COUPON, DOKAN_DOC_URL, FEATURES } from './content';
import {
  Banner,
  Comparison,
  Pricing,
  Section,
  UpgradeLink,
  Video,
} from './parts';

const PAYMENTS = [ payOne, payTwo, payThree, payFour, payFive, paySix ];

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
