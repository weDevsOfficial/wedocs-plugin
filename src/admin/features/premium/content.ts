/** What the Premium screen says: links, coupon, features and prices. */

import { __ } from '@wordpress/i18n';
import {
  Bot,
  EyeOff,
  Languages,
  ListTree,
  Mail,
  Search,
  ShieldCheck,
  UsersRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

export const PRICING_URL =
  'https://wedocs.co/pricing/?utm_source=wp-admin&utm_medium=premium-page&utm_campaign=upgrade';
export const DOKAN_DOC_URL =
  'https://wedocs.co/docs/wedocs/dokan-support-for-wedocs/';
export const VIDEO_URL =
  'https://www.youtube-nocookie.com/embed/UgXtmkgAEGI?autoplay=1&rel=0';
export const COUPON = 'LiteUpgrade';

export const COMPARISON: readonly {
  readonly name: string;
  readonly free: boolean;
}[] = [
  { name: __( 'Create and publish docs', 'wedocs' ), free: true },
  { name: __( 'AI Doc Writer', 'wedocs' ), free: true },
  { name: __( 'Frontend documentation display', 'wedocs' ), free: true },
  { name: __( 'Access restrictions', 'wedocs' ), free: false },
  { name: __( 'Frontend search', 'wedocs' ), free: false },
  { name: __( 'Custom layouts', 'wedocs' ), free: false },
  { name: __( 'Doc Duplication', 'wedocs' ), free: false },
  { name: __( 'Priority support', 'wedocs' ), free: false },
  { name: __( 'Social Sharing Options', 'wedocs' ), free: false },
  { name: __( 'Assistant Widget', 'wedocs' ), free: false },
];

export const FEATURES: readonly {
  readonly icon: LucideIcon;
  readonly title: string;
  readonly text: string;
}[] = [
  {
    icon: EyeOff,
    title: __( 'Public & Private Docs', 'wedocs' ),
    text: __(
      'Create documentation for users and internal teams from one place. Control visibility with simple access rules.',
      'wedocs'
    ),
  },
  {
    icon: Bot,
    title: __( 'AI Chatbot Addon', 'wedocs' ),
    text: __(
      'Let users get instant answers directly from your documentation. Add the AI chatbot as an optional add-on and reduce support tickets faster.',
      'wedocs'
    ),
  },
  {
    icon: Search,
    title: __( 'Powerful Search', 'wedocs' ),
    text: __(
      'Help users find answers in seconds. Search across titles and content.',
      'wedocs'
    ),
  },
  {
    icon: UsersRound,
    title: __( 'Role-Based Access Control', 'wedocs' ),
    text: __(
      'Control who can view or manage specific documents. Perfect for internal and customer-facing docs.',
      'wedocs'
    ),
  },
  {
    icon: ListTree,
    title: __( 'Nested Documentation Structure', 'wedocs' ),
    text: __(
      'Organize content the way users think: categories, articles and a clear hierarchy of up to 7 layers.',
      'wedocs'
    ),
  },
  {
    icon: Mail,
    title: __( 'Floating Contact Form', 'wedocs' ),
    text: __(
      'Let users reach out when the docs are not enough. Show a contact form without leaving the page.',
      'wedocs'
    ),
  },
  {
    icon: ShieldCheck,
    title: __( 'Cloudflare Turnstile Protection', 'wedocs' ),
    text: __(
      'Protect your docs and forms from spam. No captchas. No user friction.',
      'wedocs'
    ),
  },
  {
    icon: Languages,
    title: __( 'Translation Ready', 'wedocs' ),
    text: __(
      'Create docs for a global audience. Compatible with multilingual setups.',
      'wedocs'
    ),
  },
];

/** What every plan has. */
export const IN_EVERY_PLAN: readonly string[] = [
  __( 'Duplicator to clone docs', 'wedocs' ),
  __( 'Templates & doc styles', 'wedocs' ),
  __( '7-layer hierarchical article', 'wedocs' ),
  __( 'Contributors visibility toggle', 'wedocs' ),
  __( 'Social sharing options', 'wedocs' ),
];

export interface Plan {
  readonly name: string;
  readonly text: string;
  readonly sites: string;
  readonly badge?: string;
  /** Prices in dollars. */
  readonly annual: number;
  readonly lifetime: number;
  /** The lifetime price before the discount. */
  readonly regular: number;
  readonly highlighted?: boolean;
}

export const PLANS: readonly Plan[] = [
  {
    name: __( 'Starter', 'wedocs' ),
    text: __( 'Everything you need for professional docs', 'wedocs' ),
    sites: __( '1 Site', 'wedocs' ),
    annual: 39,
    lifetime: 119,
    regular: 125,
  },
  {
    name: __( 'Professional', 'wedocs' ),
    text: __(
      'Do more with weDocs using powerful advanced features',
      'wedocs'
    ),
    sites: __( '5 Sites', 'wedocs' ),
    annual: 59,
    lifetime: 149,
    regular: 165,
  },
  {
    name: __( 'Business', 'wedocs' ),
    text: __(
      'The ultimate documentation toolkit for growing teams',
      'wedocs'
    ),
    sites: __( '10 Sites', 'wedocs' ),
    badge: __( 'Most Popular', 'wedocs' ),
    annual: 79,
    lifetime: 199,
    regular: 235,
    highlighted: true,
  },
  {
    name: __( 'Agency', 'wedocs' ),
    text: __(
      'Reach greater heights with docs across all client sites',
      'wedocs'
    ),
    sites: __( 'Unlimited Sites', 'wedocs' ),
    badge: __( 'Best Valued', 'wedocs' ),
    annual: 149,
    lifetime: 249,
    regular: 312,
  },
];
