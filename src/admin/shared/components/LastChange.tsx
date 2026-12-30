/** The time since the last change, with a clock. */

import { Clock } from 'lucide-react';
import type { JSX } from 'react';

import { timeSince } from '@/shared/utils/dates';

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
