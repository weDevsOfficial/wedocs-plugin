/**
 * The one empty state of the app: a tinted badge with a glyph, a title, a
 * line of help and an optional call to action. A list with no rows, a locked
 * Pro screen, "no access" and "not found" all render through it, so an empty
 * screen looks the same everywhere.
 */

import { Inbox } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

interface EmptyStateProps {
  readonly icon?: LucideIcon;
  readonly title: string;
  readonly description?: string;
  /** A Button, rendered under the text. */
  readonly action?: ReactNode;
  /** `alert` for a state that reports a problem, such as "no access". */
  readonly role?: 'alert';
}

export function EmptyState( {
  icon: Icon = Inbox,
  title,
  description,
  action,
  role,
}: EmptyStateProps ): JSX.Element {
  return (
    <div
      data-testid={ role ? 'wedocs-problem' : 'wedocs-empty' }
      role={ role }
      className="flex flex-col items-center px-6 py-16 text-center"
    >
      <div
        aria-hidden="true"
        className="flex size-20 items-center justify-center rounded-full bg-primary/10 text-primary"
      >
        <Icon size={ 36 } strokeWidth={ 1.5 } />
      </div>
      <h2 className="mt-6 text-lg font-semibold leading-7 text-foreground">
        { title }
      </h2>
      { description ? (
        <p className="mt-1 max-w-md text-sm leading-6 text-muted-foreground">
          { description }
        </p>
      ) : null }
      { action ? <div className="mt-6">{ action }</div> : null }
    </div>
  );
}
