/** The shortcodes of weDocs, with what can be chosen for each. */

import { __ } from '@wordpress/i18n';

import type { Field, Value } from '@/stores/settings';

export interface ShortcodeAttribute {
  readonly name: string;
  readonly description: string;
  /** What it is when nothing is chosen. */
  readonly default?: string;
  /** Its name for people. The one of the attribute when it is left out. */
  readonly label?: string;
  /** The control, a text field when it is left out. */
  readonly type?: 'text' | 'number' | 'select' | 'choices' | 'posts';
  readonly choices?: Field[ 'choices' ];
  /** For `posts`: the REST base they come from. For `choices` and `select`: the one of a taxonomy whose terms can be chosen. */
  readonly source?: string;
  /** The choices of this setting, after the ones given here. */
  readonly choicesOf?: string;
}

/** An add-on adds its own through the filter `wedocs.settings.shortcodes`. */
export interface Shortcode {
  readonly tag: string;
  /** Which plugin registers it. */
  readonly plan: 'free' | 'pro';
  readonly title: string;
  readonly description: string;
  /** Shown while nothing is chosen. The tag alone when it is left out. */
  readonly example?: string;
  /** Title of a new page with it. */
  readonly page?: string;
  readonly attributes?: readonly ShortcodeAttribute[];
}

const DEFAULT = {
  value: '',
  label: __( 'As in the settings', 'wedocs' ),
};

const part = ( name: string, label: string ): ShortcodeAttribute => ( {
  name,
  label,
  type: 'select',
  choices: [
    DEFAULT,
    { value: 'on', label: __( 'Show', 'wedocs' ) },
    { value: 'off', label: __( 'Hide', 'wedocs' ) },
  ],
  description: __( 'For the template Help desk.', 'wedocs' ),
} );

export const FREE: readonly Shortcode[] = [
  {
    tag: 'wedocs',
    plan: 'free',
    title: __( 'Documentation List', 'wedocs' ),
    description: __(
      'Lists your documentation. Use this on the page you have set as the docs home.',
      'wedocs'
    ),
    page: __( 'Documentation', 'wedocs' ),
    attributes: [
      {
        name: 'template',
        label: __( 'Template', 'wedocs' ),
        type: 'select',
        choices: [ DEFAULT ],
        choicesOf: 'templates.home',
        description: __( 'The look, for this page only.', 'wedocs' ),
      },
      {
        name: 'heading',
        label: __( 'Heading', 'wedocs' ),
        description: __(
          'For the templates that have one. Left empty, the settings decide.',
          'wedocs'
        ),
      },
      {
        name: 'include',
        label: __( 'Only these docs', 'wedocs' ),
        type: 'posts',
        source: 'docs',
        description: __( 'None chosen shows all of them.', 'wedocs' ),
      },
      {
        name: 'exclude',
        label: __( 'Without these docs', 'wedocs' ),
        type: 'posts',
        source: 'docs',
        description: '',
      },
      {
        name: 'col',
        label: __( 'Columns', 'wedocs' ),
        type: 'select',
        choices: [
          { value: '', label: __( '2, the default', 'wedocs' ) },
          ...[ '1', '3', '4' ].map( ( value ) => ( { value, label: value } ) ),
        ],
        description: __(
          'For the template Cards. The Pro layout setting takes over when it is set.',
          'wedocs'
        ),
      },
      {
        name: 'items',
        label: __( 'Sections per doc', 'wedocs' ),
        type: 'number',
        description: __(
          'Left empty, Cards shows 10 and the other templates show all.',
          'wedocs'
        ),
      },
      {
        name: 'paginate',
        label: __( 'Docs per page', 'wedocs' ),
        type: 'number',
        description: __( 'Left empty, all are on one page.', 'wedocs' ),
      },
      {
        name: 'more',
        label: __( 'Text of the link to a doc', 'wedocs' ),
        default: __( 'View Details', 'wedocs' ),
        description: '',
      },
      {
        name: 'new_tab',
        label: __( 'Open docs in', 'wedocs' ),
        type: 'select',
        choices: [
          DEFAULT,
          { value: 'no', label: __( 'The same tab', 'wedocs' ) },
          { value: 'yes', label: __( 'A new tab', 'wedocs' ) },
        ],
        description: '',
      },
      part( 'trending', __( 'Trending articles', 'wedocs' ) ),
      part( 'recent', __( 'Recently updated', 'wedocs' ) ),
      part( 'products', __( 'Browse by product', 'wedocs' ) ),
      part( 'dark_topics', __( 'Dark background for the docs', 'wedocs' ) ),
      part( 'categories', __( 'Browse by category', 'wedocs' ) ),
    ],
  },
  {
    tag: 'wedocs_faq',
    plan: 'free',
    title: __( 'FAQ Section', 'wedocs' ),
    description: __(
      'Shows your questions and answers. Groups that are switched off or empty are left out.',
      'wedocs'
    ),
    page: __( 'Frequently asked questions', 'wedocs' ),
    attributes: [
      {
        name: 'group',
        label: __( 'Groups', 'wedocs' ),
        type: 'choices',
        source: 'wedocs-faq-groups',
        description: __( 'None chosen shows all of them.', 'wedocs' ),
      },
      {
        name: 'limit',
        label: __( 'Questions per group', 'wedocs' ),
        type: 'number',
        description: __( 'Left empty, all are shown.', 'wedocs' ),
      },
      {
        name: 'orderby',
        label: __( 'Sort by', 'wedocs' ),
        type: 'select',
        choices: [
          { value: '', label: __( 'Your own order', 'wedocs' ) },
          { value: 'title', label: __( 'Question', 'wedocs' ) },
          { value: 'date', label: __( 'Date', 'wedocs' ) },
        ],
        description: '',
      },
      {
        name: 'order',
        label: __( 'Direction', 'wedocs' ),
        type: 'select',
        choices: [
          { value: '', label: __( 'First to last', 'wedocs' ) },
          { value: 'DESC', label: __( 'Last to first', 'wedocs' ) },
        ],
        description: '',
      },
    ],
  },
];

// Works only while Pro runs, so it is listed only then.
export const PRO: Shortcode = {
  tag: 'wedocs_changelog',
  plan: 'pro',
  title: __( 'Changelog', 'wedocs' ),
  description: __( 'Shows your changelog timeline.', 'wedocs' ),
  page: __( 'Changelog', 'wedocs' ),
  attributes: [
    {
      name: 'channel',
      label: __( 'Channel', 'wedocs' ),
      type: 'select',
      choices: [ { value: '', label: __( 'All channels', 'wedocs' ) } ],
      source: 'changelog_channel',
      description: '',
    },
    {
      name: 'switcher',
      label: __( 'Let readers switch the channel', 'wedocs' ),
      type: 'select',
      choices: [
        { value: '', label: __( 'No', 'wedocs' ) },
        { value: 'yes', label: __( 'Yes', 'wedocs' ) },
      ],
      description: '',
    },
    {
      name: 'rail',
      label: __( 'Line with a dot for each entry', 'wedocs' ),
      type: 'select',
      choices: [
        { value: '', label: __( 'Yes', 'wedocs' ) },
        { value: 'no', label: __( 'No', 'wedocs' ) },
      ],
      description: '',
    },
  ],
};

/** What is chosen, by the name of the attribute. */
export type Chosen = Readonly< Record< string, Value | undefined > >;

const asText = ( value: Value | undefined ): string =>
  ( Array.isArray( value ) ? value : [ value ?? '' ] )
    .map( ( one ) =>
      String( typeof one === 'object' && one ? one.id : one )
        // They would end the attribute or the shortcode.
        .replace( /["[\]<>]/g, '' )
        .trim()
    )
    .join( ',' );

// The shortcode with what was chosen, and nothing about the rest.
export function writeShortcode(
  { tag, example, attributes = [] }: Shortcode,
  chosen: Chosen
): string {
  const parts = attributes
    .map( ( { name } ) => [ name, asText( chosen[ name ] ) ] )
    .filter( ( [ , value ] ) => value )
    .map( ( [ name, value ] ) => ` ${ name }="${ value }"` );

  return ! parts.length && example
    ? example
    : `[${ tag }${ parts.join( '' ) }]`;
}
