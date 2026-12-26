/**
 * The one empty state of the app: a tinted badge with a glyph, a title, a
 * line of help and an optional call to action. A list with no rows, a locked
 * Pro screen, "no access" and "not found" all render through it, so an empty
 * screen looks the same everywhere. `compact` is the same for a small panel or
 * a list inside a screen.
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
  readonly size?: 'page' | 'compact';
}

const SIZES = {
  page: {
    box: 'px-6 py-16',
    badge: 'size-20',
    icon: 36,
    title: 'mt-6 text-lg leading-7',
    action: 'mt-6',
  },
  compact: {
    box: 'px-4 py-6',
    badge: 'size-10',
    icon: 18,
    title: 'mt-3 text-sm leading-5',
    action: 'mt-3',
  },
} as const;

export function EmptyState( {
  icon: Icon = Inbox,
  title,
  description,
  action,
  role,
  size = 'page',
}: EmptyStateProps ): JSX.Element {
  const look = SIZES[ size ];
  // A small one is no part of the outline of the screen, and there can be several.
  const isPage = size === 'page';
  const Title = isPage ? 'h2' : 'p';
  const pageTestId = role ? 'wedocs-problem' : 'wedocs-empty';

  return (
    <div
      data-testid={ isPage ? pageTestId : undefined }
      role={ role }
      className={ `flex flex-col items-center text-center ${ look.box }` }
    >
      <div
        aria-hidden="true"
        className={ `flex items-center justify-center rounded-full bg-primary/10 text-primary ${ look.badge }` }
      >
        <Icon size={ look.icon } strokeWidth={ 1.5 } />
      </div>
      <Title className={ `font-semibold text-foreground ${ look.title }` }>
        { title }
      </Title>
      { description ? (
        <p className="mt-1 max-w-md text-sm leading-6 text-muted-foreground">
          { description }
        </p>
      ) : null }
      { action ? <div className={ look.action }>{ action }</div> : null }
    </div>
  );
}
