/**
 * The options weDocs Pro adds to the panels of weDocs, where they stand with
 * it. Each is a name, a help text and a picture of its control.
 */

import { __ } from '@wordpress/i18n';
import type { JSX } from 'react';

import { TemplateThumb } from '@/features/settings/TemplateThumb';
import { ProBadge } from '@/shared/components/ProBadge';
import { ProCover } from '@/shared/components/Upgrade';
import type { Value as Stored } from '@/stores/settings';

import { Value } from './settings-samples';
import type { Option } from './settings-samples';

interface LockedOption {
  readonly key: string;
  readonly label: string;
  readonly help: string;
  /** What the control holds. Left out for `templates.scheme`, which is a choice of pictures. */
  readonly value?: Option[ 1 ];
  /** The value of the option before it that brings this one. */
  readonly when?: string;
}

const MODEL = /^ai\.providers\..+\.selected_model$/;

/** By the key of the option before them, or by the panel they are the first of. */
const LOCKED: Readonly< Record< string, readonly LockedOption[] > > = {
  templates: [
    {
      key: 'templates.scheme',
      label: __( 'Light or dark', 'wedocs' ),
      help: __(
        'For the docs and not for your theme around them. Cards and Classic stay light.',
        'wedocs'
      ),
    },
    {
      key: 'templates.scheme_switch',
      label: __( 'Switch for readers', 'wedocs' ),
      help: __(
        'A small switch on the docs that changes between light and dark. The browser of the reader remembers it.',
        'wedocs'
      ),
      value: false,
    },
  ],
  'general.docs_home': [
    {
      key: 'general.docs_url_structure',
      label: __( 'Docs URL Structure', 'wedocs' ),
      help: __(
        'Control how documentation URLs and breadcrumbs will be structured',
        'wedocs'
      ),
      value: '/docs/{doc}/{section}/{article}/',
    },
  ],
  'ai.model': [
    {
      key: 'ai.image_analysis.enabled',
      label: __( 'Image Analysis', 'wedocs' ),
      help: __(
        'Let the AI read images you add to a prompt. It needs a model that can read images, and each image uses many more tokens.',
        'wedocs'
      ),
      value: false,
    },
  ],
  'templates.home': [
    {
      key: 'layout.column',
      label: __( 'Documentation homepage showcasing style', 'wedocs' ),
      help: __( 'One to four docs side by side.', 'wedocs' ),
      value: __( 'Two columns', 'wedocs' ),
      when: 'cards',
    },
    {
      key: 'general.collapse_articles',
      label: __( 'Collapse Documentation Page Articles', 'wedocs' ),
      help: __( 'Show the sections of the docs home page closed.', 'wedocs' ),
      value: false,
      when: 'cards',
    },
  ],
  'templates.article': [
    {
      key: 'templates.copy_page',
      label: __( 'Copy page', 'wedocs' ),
      help: __(
        'A button that copies the title and the text of a doc, for a note or an AI assistant.',
        'wedocs'
      ),
      value: false,
    },
    {
      key: 'templates.ask_ai',
      label: __( 'Open in ChatGPT, Claude and Gemini', 'wedocs' ),
      help: __(
        'Buttons that open a new chat with a question about the doc. For Gemini the reader pastes it.',
        'wedocs'
      ),
      value: false,
    },
    {
      key: 'templates.font_size',
      label: __( 'Font size', 'wedocs' ),
      help: __( 'Buttons for a larger or smaller text.', 'wedocs' ),
      value: false,
    },
    {
      key: 'templates.ai_summary',
      label: __( 'AI summary', 'wedocs' ),
      help: __( 'The summary of a doc above its text.', 'wedocs' ),
      value: false,
    },
    {
      key: 'templates.contributors',
      label: __( 'Contributors', 'wedocs' ),
      help: __( 'Who wrote and changed the doc, below its text.', 'wedocs' ),
      value: false,
    },
    {
      key: 'templates.progress',
      label: __( 'Reading progress', 'wedocs' ),
      help: __(
        'A line at the foot of the window that grows with the reading.',
        'wedocs'
      ),
      value: false,
    },
  ],
};

/**
 * What stands locked after an option, or first in a panel.
 *
 * @param after   Key of the option, or id of the panel.
 * @param value   Its value on the screen.
 * @param stacked Whether the control goes under its name.
 */
export function lockedFields(
  after: string,
  value?: Stored,
  stacked = false
): JSX.Element[] {
  const options = LOCKED[ MODEL.test( after ) ? 'ai.model' : after ] ?? [];

  return options
    .filter( ( { when } ) => ! when || when === value )
    .map( ( { key, label, help, value: shown } ) => (
      <div
        key={ key }
        data-testid={ `wedocs-setting-${ key }-locked` }
        className={ `relative grid items-start gap-x-8 gap-y-3 ${
          stacked ? 'py-4' : 'py-5 md:grid-cols-[minmax(0,1fr)_20rem]'
        } ${
          stacked && typeof shown === 'boolean'
            ? 'grid-cols-[minmax(0,1fr)_auto]'
            : ''
        }` }
      >
        <div className="min-w-0">
          <p className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[15px] font-medium leading-6 text-foreground">
            { label }
            <ProBadge />
          </p>
          <p className="mt-0.5 text-sm leading-6 text-muted-foreground">
            { help }
          </p>
        </div>
        <div
          aria-hidden="true"
          className="flex select-none opacity-60 md:justify-end"
        >
          { shown === undefined ? (
            <span className="grid w-full grid-cols-3 gap-2">
              { [ 'light', 'dark', 'auto' ].map( ( look ) => (
                <span
                  key={ look }
                  className="overflow-hidden rounded-lg border border-border"
                >
                  <TemplateThumb kind="scheme" name={ look } />
                </span>
              ) ) }
            </span>
          ) : (
            <Value value={ shown } wide />
          ) }
        </div>
        <ProCover
          label={ label }
          testId={ `wedocs-setting-${ key }-upgrade` }
        />
      </div>
    ) );
}
