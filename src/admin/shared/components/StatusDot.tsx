/** The status of a post: a green dot when it is published, and an icon when readers cannot see it, or not everybody. */

import { __ } from '@wordpress/i18n';
import { CalendarClock, FilePenLine, Hourglass, Lock } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { JSX } from 'react';

export type DocStatus = 'publish' | 'draft' | 'private' | 'pending' | 'future';

export const STATUS_LABELS: Readonly< Record< DocStatus, string > > = {
  publish: __( 'Published', 'wedocs' ),
  draft: __( 'Draft', 'wedocs' ),
  private: __( 'Private', 'wedocs' ),
  pending: __( 'Pending review', 'wedocs' ),
  future: __( 'Scheduled', 'wedocs' ),
};

/**
 * What a status is called. Another plugin can have one of its own, which has no name here.
 * @param status
 */
export const statusName = ( status: string ): string =>
  STATUS_LABELS[ status as DocStatus ] ?? status;

const ICONS: Readonly<
  Partial< Record< DocStatus, readonly [ LucideIcon, string ] > >
> = {
  draft: [ FilePenLine, 'text-status-draft' ],
  private: [ Lock, 'text-status-private' ],
  pending: [ Hourglass, 'text-status-pending' ],
  future: [ CalendarClock, 'text-status-pending' ],
};

/**
 * An icon that says something by itself. Its name is there for screen readers and on hover.
 * @param root0
 * @param root0.icon
 * @param root0.label
 * @param root0.className
 */
export function Mark( {
  icon: Icon,
  label,
  className = 'text-muted-foreground',
}: {
  readonly icon: LucideIcon;
  readonly label: string;
  readonly className?: string;
} ): JSX.Element {
  return (
    <span title={ label } className={ `shrink-0 ${ className }` }>
      <Icon aria-hidden="true" className="size-4" />
      <span className="sr-only">{ label }</span>
    </span>
  );
}

/**
 * A dot. Its name is there for screen readers and on hover.
 * @param root0
 * @param root0.label
 * @param root0.className
 * @param root0.testId
 */
export function Dot( {
  label,
  className,
  testId,
}: {
  readonly label: string;
  readonly className: string;
  readonly testId?: string;
} ): JSX.Element {
  return (
    <span
      data-testid={ testId }
      title={ label }
      className={ `size-2.5 shrink-0 rounded-full ${ className }` }
    >
      <span className="sr-only">{ label }</span>
    </span>
  );
}

export function StatusDot( {
  status,
}: {
  readonly status: DocStatus;
} ): JSX.Element {
  const label = statusName( status );
  const icon = ICONS[ status ];

  return icon ? (
    <Mark icon={ icon[ 0 ] } label={ label } className={ icon[ 1 ] } />
  ) : (
    <Dot
      label={ label }
      // Another plugin can have a status of its own.
      className={
        status === 'publish' ? 'bg-status-publish' : 'bg-muted-foreground'
      }
    />
  );
}
