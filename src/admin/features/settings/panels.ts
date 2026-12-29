/**
 * The panels of the Settings screen. Each is a route of its own under
 * `/settings`, so a panel has an address that can be linked and reloaded.
 *
 * Pro adds or replaces panels through the `wedocs.settings.panels` filter.
 * While Pro is absent, the panels Pro brings are listed here as locked
 * previews.
 */

import { __ } from '@wordpress/i18n';
import {
  BotMessageSquare,
  Braces,
  Compass,
  History,
  House,
  LayoutTemplate,
  LibraryBig,
  Mail,
  PanelBottomOpen,
  Plug,
  Settings,
  Share2,
  ShieldCheck,
  SlidersHorizontal,
  Sparkles,
} from 'lucide-react';
import type { ComponentType } from 'react';

import { CAPS } from '@/shared/hooks/useCan';
import type { NavGroup, NavItem } from '@/shared/nav';

export interface SettingsPanel extends NavItem {
  readonly description: string;
  /** The panel's own screen. Left out, the panel draws the standard one. */
  readonly element?: ComponentType;
}

export interface SettingsGroup extends NavGroup {
  readonly items: readonly SettingsPanel[];
}

/** The panel the Settings screen opens on. */
export const DEFAULT_PANEL = 'general';

export const SETTINGS_PANELS: readonly SettingsGroup[] = [
  {
    id: 'site',
    label: __( 'Docs', 'wedocs' ),
    items: [
      {
        id: 'general',
        label: __( 'General', 'wedocs' ),
        path: '/settings/general',
        icon: Settings,
        description: __(
          'The docs home page and what readers can do on an article.',
          'wedocs'
        ),
      },
      {
        id: 'ai',
        label: __( 'AI Control', 'wedocs' ),
        path: '/settings/ai',
        icon: Sparkles,
        description: __(
          'The AI provider, its model and its API key.',
          'wedocs'
        ),
      },
      {
        id: 'shortcodes',
        label: __( 'Shortcodes', 'wedocs' ),
        path: '/settings/shortcodes',
        icon: Braces,
        description: __(
          'The shortcodes that place your docs on any page.',
          'wedocs'
        ),
      },
      {
        id: 'changelog',
        label: __( 'Changelog', 'wedocs' ),
        path: '/settings/changelog',
        icon: History,
        pro: true,
        description: __(
          'The changelog page, its address and how its entries are listed.',
          'wedocs'
        ),
      },
      {
        id: 'permission',
        label: __( 'Permission Management', 'wedocs' ),
        path: '/settings/permission',
        caps: [ CAPS.ADMINISTER ],
        icon: ShieldCheck,
        pro: true,
        description: __(
          'Which roles can read, write and manage your docs.',
          'wedocs'
        ),
      },
      {
        id: 'social-share',
        label: __( 'Social Share', 'wedocs' ),
        path: '/settings/social-share',
        icon: Share2,
        pro: true,
        description: __(
          'The share buttons readers see on an article.',
          'wedocs'
        ),
      },
      {
        id: 'mcp',
        label: __( 'MCP', 'wedocs' ),
        path: '/settings/mcp',
        caps: [ CAPS.ADMINISTER ],
        icon: Plug,
        pro: true,
        description: __(
          'Let AI assistants read and manage your docs through the Model Context Protocol.',
          'wedocs'
        ),
      },
    ],
  },
  {
    id: 'assistant',
    label: __( 'Assistant Widget', 'wedocs' ),
    items: [
      {
        id: 'assistant-ai-chat',
        label: __( 'AI Chat', 'wedocs' ),
        path: '/settings/assistant/ai-chat',
        icon: BotMessageSquare,
        pro: true,
        description: __(
          'A chat in the widget that answers readers from your docs.',
          'wedocs'
        ),
      },
      {
        id: 'assistant-explore',
        label: __( 'Explore', 'wedocs' ),
        path: '/settings/assistant/explore',
        icon: Compass,
        pro: true,
        description: __(
          'The tab of the widget where readers browse and search your docs.',
          'wedocs'
        ),
      },
      {
        id: 'assistant-messaging',
        label: __( 'Messaging', 'wedocs' ),
        path: '/settings/assistant/messaging',
        icon: Mail,
        pro: true,
        description: __(
          'The contact form of the widget and where its messages go.',
          'wedocs'
        ),
      },
      {
        id: 'assistant-placement',
        label: __( 'Placement', 'wedocs' ),
        path: '/settings/assistant/placement',
        icon: PanelBottomOpen,
        pro: true,
        description: __( 'The order of the tabs in the widget.', 'wedocs' ),
      },
      {
        id: 'assistant-preference',
        label: __( 'Widget Preference', 'wedocs' ),
        path: '/settings/assistant/preference',
        icon: SlidersHorizontal,
        pro: true,
        description: __(
          'The fonts and colours of the widget, and the pages it stays away from.',
          'wedocs'
        ),
      },
    ],
  },
  {
    id: 'styles',
    label: __( 'Layout & Styles', 'wedocs' ),
    items: [
      {
        id: 'templates',
        label: __( 'Templates', 'wedocs' ),
        path: '/settings/styles/templates',
        icon: LayoutTemplate,
        description: __(
          'How the docs home and the single doc page look. Pages built with blocks or Elementor keep their own look.',
          'wedocs'
        ),
      },
      {
        id: 'styles-doc-home',
        label: __( 'Colours and parts', 'wedocs' ),
        path: '/settings/styles/doc-home',
        icon: House,
        pro: true,
        description: __(
          'The colours and the parts of the single doc page.',
          'wedocs'
        ),
      },
      {
        id: 'styles-glossary',
        label: __( 'Glossary', 'wedocs' ),
        path: '/settings/styles/glossary',
        icon: LibraryBig,
        pro: true,
        description: __(
          'How a term and its explanation look inside your docs.',
          'wedocs'
        ),
      },
    ],
  },
];
