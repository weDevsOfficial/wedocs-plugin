/** What is worth doing now, from the numbers of the site, or the first steps of a new one. */

import { Card } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  CircleCheck,
  FilePenLine,
  LayoutTemplate,
  ListTodo,
  PenLine,
  SearchX,
  SquarePlus,
  ThumbsDown,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { JSX } from 'react';

import { LinkButton } from '@/shared/components/LinkButton';
import { useBoot } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';
import { count } from '@/shared/utils/numbers';
import type { Stats } from '@/stores/analytics';

import { newDocUrl } from './newDocUrl';

interface Step {
  readonly id: string;
  readonly icon: LucideIcon;
  readonly text: string;
  readonly button?: string;
  /** A page of WordPress. */
  readonly href?: string;
  /** A screen of the app. */
  readonly to?: string;
}

const MOST = 3;

function useSteps( { totals, not_found: missed, needs_work: weak }: Stats ) {
  const { urls } = useBoot();
  const canCreate = useCan( CAPS.CREATE_DOCS );
  const canSet = useCan( CAPS.MANAGE_SETTINGS );
  const steps: Step[] = [];
  const [ word ] = missed;
  const bad = weak.find( ( { negative, edit } ) => negative && edit );

  if ( word && canCreate ) {
    steps.push( {
      id: 'missed',
      icon: SearchX,
      text: sprintf(
        /* translators: 1: words somebody searched for, 2: number of searches. */
        _n(
          'Readers searched for “%1$s” %2$s time and found nothing.',
          'Readers searched for “%1$s” %2$s times and found nothing.',
          word.searches,
          'wedocs'
        ),
        word.term,
        count( word.searches )
      ),
      button: __( 'Write it', 'wedocs' ),
      href: newDocUrl( urls.admin, word.term ),
    } );
  }

  if ( bad ) {
    steps.push( {
      id: 'weak',
      icon: ThumbsDown,
      text: sprintf(
        /* translators: 1: title of a doc, 2: number of votes. */
        _n(
          '“%1$s” got %2$s “no” vote.',
          '“%1$s” got %2$s “no” votes.',
          bad.negative,
          'wedocs'
        ),
        bad.title || __( '(no title)', 'wedocs' ),
        count( bad.negative )
      ),
      button: __( 'Improve it', 'wedocs' ),
      href: bad.edit!,
    } );
  }

  if ( totals.unpublished ) {
    steps.push( {
      id: 'drafts',
      icon: FilePenLine,
      text: sprintf(
        /* translators: %s: number of docs, sections and articles. */
        _n(
          '%s entry is not published yet.',
          '%s entries are not published yet.',
          totals.unpublished,
          'wedocs'
        ),
        count( totals.unpublished )
      ),
      button: __( 'Go to Docs', 'wedocs' ),
      to: '/docs',
    } );
  }

  // Nobody has read anything so far: what a new site needs.
  if ( ! totals.views ) {
    if ( ! totals.articles && canCreate ) {
      steps.push( {
        id: 'write',
        icon: PenLine,
        text: __( 'Your docs have no article yet.', 'wedocs' ),
        button: __( 'Write the first one', 'wedocs' ),
        to: '/docs',
      } );
    }

    if ( canSet ) {
      steps.push(
        {
          id: 'page',
          icon: SquarePlus,
          text: __(
            'Give your docs a page where readers find them.',
            'wedocs'
          ),
          button: __( 'Add them to a page', 'wedocs' ),
          to: '/settings/shortcodes',
        },
        {
          id: 'look',
          icon: LayoutTemplate,
          text: __( 'Pick how your docs look, with a live preview.', 'wedocs' ),
          button: __( 'Choose a template', 'wedocs' ),
          to: '/settings/styles/templates',
        }
      );
    }
  }

  return steps.slice( 0, MOST );
}

export function NextSteps( { stats }: { readonly stats: Stats } ): JSX.Element {
  const steps = useSteps( stats );
  const shown: readonly Step[] = steps.length
    ? steps
    : [
        {
          id: 'done',
          icon: CircleCheck,
          text: __(
            'All good: no failed search, no “no” vote and no draft waits for you.',
            'wedocs'
          ),
        },
      ];

  return (
    <Card
      data-testid="wedocs-dashboard-next"
      className="min-w-0 gap-0 py-0 shadow-card ring-0"
    >
      <div className="flex min-h-15 items-center gap-x-2.5 border-b border-border px-5 py-3.5 md:px-8">
        <ListTodo
          aria-hidden="true"
          className="size-5 shrink-0 stroke-[1.75] text-primary"
        />
        <h2 className="text-lg leading-7 font-medium">
          { __( 'What to do next', 'wedocs' ) }
        </h2>
      </div>
      <ul className="divide-y divide-border px-5 py-1 md:px-8">
        { shown.map( ( { id, icon: Icon, text, button, href, to } ) => (
          <li
            key={ id }
            data-testid={ `wedocs-dashboard-next-${ id }` }
            className="flex flex-wrap items-center gap-x-3 gap-y-2 py-3"
          >
            <Icon aria-hidden="true" className="size-5 shrink-0 text-primary" />
            <span className="line-clamp-3 min-w-0 flex-1 basis-56 text-sm leading-6 [overflow-wrap:anywhere]">
              { text }
            </span>
            { button ? (
              <LinkButton
                data-testid={ `wedocs-dashboard-next-${ id }-go` }
                variant="outline"
                size="sm"
                { ...( to ? { to } : { href: href! } ) }
              >
                { button }
              </LinkButton>
            ) : null }
          </li>
        ) ) }
      </ul>
    </Card>
  );
}
