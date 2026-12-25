/** The page-grey area under a `PageHeader`. It scrolls; the header stays. */

import type { JSX, ReactNode } from 'react';

export function PageBody( {
  children,
}: {
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <div
      data-scroll-area
      className="min-h-0 flex-1 overflow-y-auto px-5 py-6 md:px-7.5"
    >
      { children }
    </div>
  );
}
