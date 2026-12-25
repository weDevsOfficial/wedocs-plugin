/** The small pieces the board, the list and the side panel share. */

import { Avatar, AvatarFallback, AvatarImage } from '@wedevs/plugin-ui';
import { createInterpolateElement } from '@wordpress/element';
import { _n, sprintf } from '@wordpress/i18n';
import { Clock, Folder } from 'lucide-react';
import type { JSX } from 'react';

import { timeSince } from '@/shared/utils/dates';

import { STATUS_LABELS } from './model';
import type { DocStatus, Section } from './types';

const DOT: Readonly< Record< DocStatus, string > > = {
  publish: 'bg-status-publish',
  draft: 'bg-status-draft',
  private: 'bg-status-private',
  pending: 'bg-status-pending',
  future: 'bg-status-pending',
};

/**
 * The coloured dot of a status. Its name is there for screen readers and on hover.
 * @param root0
 * @param root0.status
 */
export function StatusDot( {
  status,
}: {
  readonly status: DocStatus;
} ): JSX.Element {
  return (
    <span
      title={ STATUS_LABELS[ status ] }
      className={ `size-2.5 shrink-0 rounded-full ${ DOT[ status ] }` }
    >
      <span className="sr-only">{ STATUS_LABELS[ status ] }</span>
    </span>
  );
}

const FOLDER = [
  'fill-violet-500 text-violet-500',
  'fill-sky-500 text-sky-500',
  'fill-orange-500 text-orange-500',
  'fill-emerald-500 text-emerald-500',
  'fill-pink-500 text-pink-500',
] as const;

/**
 * A folder in a colour that stays with the section wherever it moves.
 * @param root0
 * @param root0.id
 * @param root0.className
 */
export function SectionIcon( {
  id,
  className,
}: {
  readonly id: number;
  readonly className: string;
} ): JSX.Element {
  return (
    <Folder
      aria-hidden="true"
      className={ `shrink-0 ${ FOLDER[ id % FOLDER.length ] } ${ className }` }
    />
  );
}

/**
 * "12 articles" with the number in a style of its own.
 * @param root0
 * @param root0.count
 * @param root0.className
 */
export function ArticleCount( {
  count,
  className,
}: {
  readonly count: number;
  readonly className: string;
} ): JSX.Element {
  return createInterpolateElement(
    sprintf(
      /* translators: %d: number of articles. Keep the <count> tags around it. */
      _n(
        '<count>%d</count> article',
        '<count>%d</count> articles',
        count,
        'wedocs'
      ),
      count
    ),
    { count: <span className={ className } /> }
  );
}

/**
 * The last editor's avatar and name; the first letter while there is no picture.
 * @param root0
 * @param root0.editor
 */
export function LastEditor( {
  editor,
}: {
  readonly editor: NonNullable< Section[ 'editor' ] >;
} ): JSX.Element {
  return (
    <span className="flex min-w-0 items-center gap-2">
      <Avatar size={ 22 }>
        <AvatarImage src={ editor.avatarUrl } alt="" />
        <AvatarFallback
          aria-hidden="true"
          className="bg-secondary font-semibold text-secondary-foreground"
        >
          { [ ...editor.name ][ 0 ]?.toLocaleUpperCase() }
        </AvatarFallback>
      </Avatar>
      <span className="truncate">{ editor.name }</span>
    </span>
  );
}

export function LastChange( {
  date,
}: {
  readonly date: string;
} ): JSX.Element | null {
  // A doc that was imported without a date.
  if ( ! date ) {
    return null;
  }

  return (
    <span className="flex items-center gap-1.5 whitespace-nowrap">
      <Clock aria-hidden="true" className="size-4" />
      <time dateTime={ date }>{ timeSince( date ) }</time>
    </span>
  );
}
