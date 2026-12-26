/** The status of a post, as a coloured dot. */

import { __ } from '@wordpress/i18n';
import type { JSX } from 'react';

export type DocStatus = 'publish' | 'draft' | 'private' | 'pending' | 'future';

export const STATUS_LABELS: Readonly< Record< DocStatus, string > > = {
  publish: __( 'Published', 'wedocs' ),
  draft: __( 'Draft', 'wedocs' ),
  private: __( 'Private', 'wedocs' ),
  pending: __( 'Pending review', 'wedocs' ),
  future: __( 'Scheduled', 'wedocs' ),
};

const DOT: Readonly< Record< DocStatus, string > > = {
  publish: 'bg-status-publish',
  draft: 'bg-status-draft',
  private: 'bg-status-private',
  pending: 'bg-status-pending',
  future: 'bg-status-pending',
};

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
  return <Dot label={ STATUS_LABELS[ status ] } className={ DOT[ status ] } />;
}
