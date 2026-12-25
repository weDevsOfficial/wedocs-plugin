/** The top of every screen: the title, one line about it and the screen's actions. */

import type { JSX, ReactNode } from 'react';

interface PageHeaderProps {
  readonly title: string;
  readonly description?: string;
  /** Shown beside the title, for example a `ProBadge`. */
  readonly badge?: ReactNode;
  /** Buttons, on the end side of the title; under it on a phone. */
  readonly actions?: ReactNode;
}

export function PageHeader( {
  title,
  description,
  badge,
  actions,
}: PageHeaderProps ): JSX.Element {
  return (
    <header className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
      <div className="min-w-0">
        <div className="flex flex-wrap items-center gap-2">
          <h1 className="text-2xl font-semibold leading-8 text-foreground [overflow-wrap:anywhere]">
            { title }
          </h1>
          { badge }
        </div>
        { description ? (
          <p className="mt-1 text-sm leading-6 text-muted-foreground">
            { description }
          </p>
        ) : null }
      </div>
      { actions ? (
        <div className="flex shrink-0 flex-wrap items-center gap-2">
          { actions }
        </div>
      ) : null }
    </header>
  );
}
