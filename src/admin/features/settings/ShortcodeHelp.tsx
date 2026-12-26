/** The Shortcodes panel: each shortcode of weDocs with an example to copy and what it takes. */

import { Badge, Button, toast } from '@wedevs/plugin-ui';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';
import { Copy } from 'lucide-react';
import type { JSX } from 'react';

import { HELP, HelpLink } from '@/shared/components/HelpLink';
import { ProBadge } from '@/shared/components/ProBadge';
import { FILTERS } from '@/shared/filters';
import { useBoot } from '@/shared/hooks/useBoot';

/** An add-on adds its own through the filter `wedocs.settings.shortcodes`. */
export interface Shortcode {
  readonly tag: string;
  /** Which plugin registers it. */
  readonly plan: 'free' | 'pro';
  readonly title: string;
  readonly description: string;
  readonly example: string;
  readonly attributes?: readonly {
    readonly name: string;
    readonly default: string;
    readonly description: string;
  }[];
}

const FREE: readonly Shortcode[] = [
  {
    tag: 'wedocs',
    plan: 'free',
    title: __( 'Documentation List', 'wedocs' ),
    description: __(
      'Lists your documentation. Use this on the page you have set as the docs home.',
      'wedocs'
    ),
    example:
      '[wedocs col="2" items="10" include="any" exclude="" more="View Details" paginate=""]',
    attributes: [
      {
        name: 'col',
        default: '2',
        description: __(
          'Number of columns to lay the docs out in, for the template Cards. The Pro layout setting takes over when it is set.',
          'wedocs'
        ),
      },
      {
        name: 'items',
        default: '10',
        description: __(
          'How many sections to show under each doc. The other templates than Cards show all of them unless you say how many.',
          'wedocs'
        ),
      },
      {
        name: 'include',
        default: 'any',
        description: __(
          'Comma separated doc IDs to show. Leave as any to show all of them.',
          'wedocs'
        ),
      },
      {
        name: 'exclude',
        default: '',
        description: __(
          'Comma separated doc IDs to leave out. Ignored for any ID that include also names.',
          'wedocs'
        ),
      },
      {
        name: 'more',
        default: __( 'View Details', 'wedocs' ),
        description: __(
          'Label for the link at the foot of each doc.',
          'wedocs'
        ),
      },
      {
        name: 'paginate',
        default: '',
        description: __(
          'Docs per page. Leave empty to show every doc on one page.',
          'wedocs'
        ),
      },
      {
        name: 'new_tab',
        default: '',
        description: __(
          'Set to yes to open doc, section and article links in a new tab, or to no for the same tab. Left out, the setting under Templates decides.',
          'wedocs'
        ),
      },
      {
        name: 'template',
        default: '',
        description: __(
          'Template for this page only: cards, help-desk, tiles or directory, and with weDocs Pro also blueprint, panel, library or tabs. Leave empty for the one under Templates.',
          'wedocs'
        ),
      },
      {
        name: 'heading',
        default: '',
        description: __(
          'Heading of the page, for the templates that have one. Leave empty for the one under Templates.',
          'wedocs'
        ),
      },
    ],
  },
  {
    tag: 'wedocs_faq',
    plan: 'free',
    title: __( 'FAQ Section', 'wedocs' ),
    description: __(
      'Renders your FAQ groups as an accordion. Inactive groups and groups with no FAQs are skipped.',
      'wedocs'
    ),
    example:
      '[wedocs_faq group="" limit="-1" orderby="menu_order" order="ASC"]',
    attributes: [
      {
        name: 'group',
        default: '',
        description: __(
          'Comma separated FAQ group slugs to show. Leave empty for all groups.',
          'wedocs'
        ),
      },
      {
        name: 'limit',
        default: '-1',
        description: __(
          'FAQs to show per group. Use -1 for no limit.',
          'wedocs'
        ),
      },
      {
        name: 'orderby',
        default: 'menu_order',
        description: __(
          'What to sort the FAQs by, for example menu_order, title or date.',
          'wedocs'
        ),
      },
      {
        name: 'order',
        default: 'ASC',
        description: __( 'Sort direction, ASC or DESC.', 'wedocs' ),
      },
    ],
  },
];

// Works only while Pro runs, so it is listed only then.
const PRO: Shortcode = {
  tag: 'wedocs_changelog',
  plan: 'pro',
  title: __( 'Changelog', 'wedocs' ),
  description: __( 'Embeds your changelog timeline on any page.', 'wedocs' ),
  example: '[wedocs_changelog channel="" switcher="no"]',
  attributes: [
    {
      name: 'channel',
      default: '',
      description: __(
        'Channel slug to show. Leave empty to show every channel.',
        'wedocs'
      ),
    },
    {
      name: 'switcher',
      default: 'no',
      description: __(
        'Show the channel switcher above the timeline.',
        'wedocs'
      ),
    },
  ],
};

async function copy( text: string ): Promise< void > {
  // A site on plain http has no clipboard, so there the text is selected and copied.
  if ( window.navigator.clipboard ) {
    return window.navigator.clipboard.writeText( text );
  }

  const field = document.createElement( 'textarea' );
  field.value = text;
  field.style.position = 'fixed';
  document.body.append( field );
  field.select();
  const done = document.execCommand( 'copy' );
  field.remove();

  if ( ! done ) {
    throw new Error( 'copy' );
  }
}

export function ShortcodeHelp(): JSX.Element {
  const { isPro } = useBoot();
  const shortcodes = applyFilters(
    FILTERS.SHORTCODES,
    isPro ? [ ...FREE, PRO ] : [ ...FREE ]
  ) as Shortcode[];

  return (
    <div className="divide-y divide-border px-6">
      <p className="py-5 text-sm leading-6 text-muted-foreground">
        { __(
          'Paste any of these into a page or post. Every attribute is optional, so the shortcode on its own works too.',
          'wedocs'
        ) }{ ' ' }
        <HelpLink to={ HELP.shortcodes } />
      </p>
      { shortcodes.map( ( shortcode ) => (
        <ShortcodeCard key={ shortcode.tag } { ...shortcode } />
      ) ) }
    </div>
  );
}

function ShortcodeCard( {
  tag,
  plan,
  title,
  description,
  example,
  attributes = [],
}: Shortcode ): JSX.Element {
  return (
    <section data-testid={ `wedocs-shortcode-${ tag }` } className="py-6">
      <div className="flex flex-wrap items-center gap-2">
        <h3 className="text-base font-semibold leading-6 text-foreground">
          { title }
        </h3>
        { plan === 'pro' ? (
          <ProBadge />
        ) : (
          <Badge variant="secondary">{ __( 'Free', 'wedocs' ) }</Badge>
        ) }
      </div>
      <p className="mt-0.5 text-sm leading-6 text-muted-foreground">
        { description }
      </p>
      <div className="mt-3 flex items-start gap-2">
        <code
          dir="ltr"
          className="min-w-0 flex-1 break-words rounded-xl bg-muted px-3.5 py-2.5 text-sm leading-6 text-foreground"
        >
          { example }
        </code>
        <Button
          data-testid={ `wedocs-shortcode-copy-${ tag }` }
          type="button"
          variant="outline"
          className="h-11"
          aria-label={
            /* translators: %s: name of a shortcode. */
            sprintf( __( 'Copy the shortcode %s', 'wedocs' ), tag )
          }
          onClick={ () =>
            copy( example )
              .then( () => toast.success( __( 'Copied.', 'wedocs' ) ) )
              .catch( () =>
                toast.error(
                  __(
                    'Your browser did not allow it. Select the text and copy it.',
                    'wedocs'
                  )
                )
              )
          }
        >
          <Copy aria-hidden="true" />
          { __( 'Copy', 'wedocs' ) }
        </Button>
      </div>
      { attributes.length ? (
        <dl className="mt-4 divide-y divide-border">
          { attributes.map( ( attribute ) => (
            <div
              key={ attribute.name }
              data-testid={ `wedocs-shortcode-${ tag }-${ attribute.name }` }
              className="grid gap-x-6 gap-y-1 py-2.5 text-sm leading-6 sm:grid-cols-[12rem_minmax(0,1fr)]"
            >
              <dt className="text-foreground">
                <code className="font-semibold">{ attribute.name }</code>
                <span className="block text-muted-foreground">
                  { attribute.default
                    ? sprintf(
                        /* translators: %s: default value of an attribute. */
                        __( 'Default: %s', 'wedocs' ),
                        attribute.default
                      )
                    : __( 'Empty by default', 'wedocs' ) }
                </span>
              </dt>
              <dd className="text-muted-foreground">
                { attribute.description }
              </dd>
            </div>
          ) ) }
        </dl>
      ) : null }
    </section>
  );
}
