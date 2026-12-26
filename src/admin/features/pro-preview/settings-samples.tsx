/**
 * A picture of each settings panel of weDocs Pro, with the names of its
 * options. Nothing in it can be pressed, and screen readers skip it: the panel
 * says in words what it is for.
 */

import { __ } from '@wordpress/i18n';
import {
  BotMessageSquare,
  ChevronDown,
  Compass,
  GripVertical,
  Mail,
} from 'lucide-react';
import type { ComponentType, JSX } from 'react';

import { SwitchPicture } from './samples';

/** Name and value: on or off, a colour, the lines of a list, or what a field holds. */
export type Option = readonly [ string, boolean | string | readonly string[] ];

interface Panel {
  readonly options: readonly Option[];
  /** What the options change. */
  readonly Picture?: ComponentType;
}

export function Value( {
  value,
  wide = false,
}: {
  readonly value: Option[ 1 ];
  /** As wide as a field of the settings. */
  readonly wide?: boolean;
} ): JSX.Element {
  if ( typeof value === 'boolean' ) {
    return <SwitchPicture on={ value } />;
  }

  if ( typeof value !== 'string' ) {
    return (
      <span className="w-56 max-w-full divide-y divide-border rounded-xl border border-border">
        { value.map( ( line ) => (
          <span
            key={ line }
            className="flex items-center gap-2 px-3 py-2 text-sm"
          >
            <GripVertical className="size-4 text-muted-foreground/60" />
            { line }
          </span>
        ) ) }
      </span>
    );
  }

  return (
    <span
      className={ `flex items-center justify-between gap-2 rounded-xl border border-border px-3.5 text-sm ${
        wide ? 'h-11 w-full' : 'h-10 w-56 max-w-full'
      }` }
    >
      { value.startsWith( '#' ) ? (
        <>
          { value }
          <span
            className="size-5 rounded-full border border-border"
            style={ { background: value } }
          />
        </>
      ) : (
        <>
          <span className="truncate">{ value }</span>
          <ChevronDown className="size-4 shrink-0 text-muted-foreground" />
        </>
      ) }
    </span>
  );
}

function Widget(): JSX.Element {
  const tabs = [
    { Icon: BotMessageSquare, name: __( 'A.I. Chat', 'wedocs' ) },
    { Icon: Compass, name: __( 'Explore', 'wedocs' ) },
    { Icon: Mail, name: __( 'Message', 'wedocs' ) },
  ];
  const articles = [
    __( 'Getting started', 'wedocs' ),
    __( 'Invite your team', 'wedocs' ),
    __( 'Change your plan', 'wedocs' ),
  ];

  return (
    <div className="overflow-hidden rounded-2xl bg-card shadow-lg ring-1 ring-border">
      <div className="bg-indigo-600 p-4 text-white">
        <p className="text-base font-semibold">
          { __( 'How can we help?', 'wedocs' ) }
        </p>
        <div className="mt-3 flex rounded-lg bg-indigo-800 p-1 text-xs">
          { tabs.map( ( { Icon, name }, index ) => (
            <span
              key={ name }
              className={ `flex flex-1 items-center justify-center gap-1.5 rounded-md py-2 ${
                index === 1 ? 'bg-white text-gray-700' : ''
              }` }
            >
              <Icon className="size-3.5" />
              { name }
            </span>
          ) ) }
        </div>
      </div>
      <div className="space-y-2 p-4 text-sm">
        <p className="rounded-lg border border-border px-3 py-2 text-muted-foreground">
          { __( 'Search', 'wedocs' ) }
        </p>
        { articles.map( ( article ) => (
          <p
            key={ article }
            className="rounded-lg border border-border px-3 py-2 font-medium"
          >
            { article }
          </p>
        ) ) }
      </div>
    </div>
  );
}

// The article that is open, in the navigation and among the headings.
function Article(): JSX.Element {
  const line = (
    <span className="mb-2 block h-1.5 rounded-full bg-muted-foreground/20" />
  );

  return (
    <div className="grid grid-cols-[4.5rem_1fr_3.5rem] gap-3 rounded-2xl bg-card p-4 text-[11px] leading-5 shadow-lg ring-1 ring-border">
      <div>
        { line }
        <p className="mb-2 truncate rounded bg-blue-500 px-1.5 text-white">
          { __( 'Install', 'wedocs' ) }
        </p>
        { line }
        { line }
      </div>
      <div>
        <p className="mb-2 text-sm font-semibold">
          { __( 'Install', 'wedocs' ) }
        </p>
        { line }
        { line }
        <p className="mb-2 text-blue-500">
          { __( 'Getting started', 'wedocs' ) }
        </p>
        { line }
        { line }
      </div>
      <div className="border-s border-border ps-2">
        <p className="mb-2 truncate text-blue-500">
          { __( 'Steps', 'wedocs' ) }
        </p>
        { line }
        { line }
      </div>
    </div>
  );
}

function Term(): JSX.Element {
  return (
    <div className="text-sm leading-6">
      <div className="max-w-72 rounded-lg bg-gray-900 px-4 py-3 text-gray-50 shadow-lg">
        <p className="font-semibold">{ __( 'Webhook', 'wedocs' ) }</p>
        { __(
          'A message one app sends to another as soon as something happens.',
          'wedocs'
        ) }
      </div>
      <p className="mt-3 text-indigo-600 underline underline-offset-4">
        { __( 'Webhook', 'wedocs' ) }
      </p>
    </div>
  );
}

const ON: Option = [ __( 'Assistant Widget', 'wedocs' ), true ];
const TITLE = __( 'Tab name', 'wedocs' );
const SUBTITLE = __( 'Tab Subtitle 1', 'wedocs' );

/** By the id of the panel in `settings/panels.ts`. */
const PANELS: Readonly< Record< string, Panel > > = {
  changelog: {
    options: [
      [ __( 'Display mode', 'wedocs' ), __( 'Single changelog', 'wedocs' ) ],
      [ __( 'URL base', 'wedocs' ), 'changelog' ],
      [ __( 'Header banner', 'wedocs' ), true ],
      [ __( 'Banner shade', 'wedocs' ), '#15a66e' ],
    ],
  },
  permission: {
    options: [
      [
        __( 'Global doc edit permission settings', 'wedocs' ),
        __( 'Administrator, Editor', 'wedocs' ),
      ],
      [
        __( 'Who can manage weDocs Settings?', 'wedocs' ),
        __( 'Administrator', 'wedocs' ),
      ],
      [ __( 'Show Contributors', 'wedocs' ), true ],
    ],
  },
  'social-share': {
    options: [ [ __( 'Enable Social Share', 'wedocs' ), true ] ],
  },
  mcp: {
    options: [
      [ __( 'Enable MCP access', 'wedocs' ), true ],
      [ __( 'Connection', 'wedocs' ), 'Claude, ChatGPT, Cursor' ],
    ],
  },
  'assistant-ai-chat': {
    options: [
      ON,
      [ __( 'Enable A.I.', 'wedocs' ), true ],
      [ TITLE, __( 'A.I. Chat', 'wedocs' ) ],
      [ SUBTITLE, __( 'Ask A.I. Assistant', 'wedocs' ) ],
    ],
    Picture: Widget,
  },
  'assistant-explore': {
    options: [
      ON,
      [ __( 'Enable Explore Tab', 'wedocs' ), true ],
      [ __( 'Content', 'wedocs' ), __( 'Helpful Content', 'wedocs' ) ],
      [ TITLE, __( 'Explore', 'wedocs' ) ],
    ],
    Picture: Widget,
  },
  'assistant-messaging': {
    options: [
      ON,
      [ __( 'Enable Messaging Tab', 'wedocs' ), true ],
      [ __( 'Email Address', 'wedocs' ), 'help@example.com' ],
      [ TITLE, __( 'Message', 'wedocs' ) ],
    ],
    Picture: Widget,
  },
  'assistant-placement': {
    options: [
      ON,
      [
        __( 'Order of the tabs', 'wedocs' ),
        [
          __( 'A.I. Chat', 'wedocs' ),
          __( 'Explore', 'wedocs' ),
          __( 'Message', 'wedocs' ),
        ],
      ],
    ],
    Picture: Widget,
  },
  'assistant-preference': {
    options: [
      [ __( 'Tab First Sub-Title Font Size', 'wedocs' ), '18 px' ],
      [ __( 'Widget Background Color', 'wedocs' ), '#4f46e5' ],
      [ __( 'Inactive Tab Background Color', 'wedocs' ), '#3730a3' ],
      [ __( 'Bubble Background Color', 'wedocs' ), '#5774f1' ],
    ],
    Picture: Widget,
  },
  'styles-doc-home': {
    options: [
      [ __( 'Active Navigation Text Color', 'wedocs' ), '#3b82f6' ],
      [ __( 'Active Font Color', 'wedocs' ), '#3b82f6' ],
      [ __( 'Enable Table of Contents', 'wedocs' ), true ],
      [ __( 'Enable Docs Sidebar Toggle for Mobile', 'wedocs' ), true ],
      [ __( 'Enable Navigation Icon', 'wedocs' ), false ],
    ],
    Picture: Article,
  },
  'styles-glossary': {
    options: [
      [ __( 'Glossary Font Size', 'wedocs' ), '16' ],
      [ __( 'Glossary Font Color', 'wedocs' ), '#4f46e5' ],
      [ __( 'Tooltip Background Color', 'wedocs' ), '#111827' ],
    ],
    Picture: Term,
  },
};

export function SettingsSample( {
  id,
}: {
  /** Id of the panel. */
  readonly id: string;
} ): JSX.Element | null {
  const panel = PANELS[ id ];

  if ( ! panel ) {
    return null;
  }

  const { options, Picture } = panel;

  return (
    <div
      aria-hidden="true"
      data-testid="wedocs-pro-sample"
      className="@container pointer-events-none select-none border-t border-border p-4 opacity-70"
    >
      <div
        className={
          Picture
            ? 'grid items-start gap-5 @2xl:grid-cols-[minmax(0,1fr)_18rem]'
            : ''
        }
      >
        <div className="flex flex-col gap-3">
          { options.map( ( [ label, value ] ) => (
            <div
              key={ label }
              className="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 rounded-lg border border-border px-4 py-3"
            >
              <span className="text-sm font-medium">{ label }</span>
              <Value value={ value } />
            </div>
          ) ) }
        </div>
        { Picture ? (
          <div>
            <Picture />
          </div>
        ) : null }
      </div>
    </div>
  );
}
