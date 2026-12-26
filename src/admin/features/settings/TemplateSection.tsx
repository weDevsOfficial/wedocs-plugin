/** A choice between templates, its options, and a live picture of a page with both. */

import type { JSX, ReactNode } from 'react';

import { PagePreview } from '@/shared/components/PagePreview';

export function TemplateSection( {
  choice,
  options,
  url,
  note,
}: {
  readonly choice: ReactNode;
  readonly options: readonly ReactNode[];
  /** Address of the page to show, '' for none. */
  readonly url: string;
  /** Why there is none. */
  readonly note: string;
} ): JSX.Element {
  return (
    <div>
      { choice }
      <div
        className={
          options.length
            ? 'mt-3 grid grid-cols-1 items-start gap-x-6 gap-y-4 xl:grid-cols-[17rem_minmax(0,1fr)]'
            : ''
        }
      >
        { options.length ? (
          <div className="flex min-w-0 flex-col gap-3">{ options }</div>
        ) : null }
        <PagePreview url={ url } note={ note } panel="templates" />
      </div>
    </div>
  );
}
