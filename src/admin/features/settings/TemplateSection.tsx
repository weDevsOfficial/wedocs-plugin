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
    <div className="pb-6">
      { choice }
      <div
        className={
          options.length
            ? 'grid items-start gap-x-8 gap-y-4 xl:grid-cols-[17rem_minmax(0,1fr)]'
            : ''
        }
      >
        { options.length ? (
          <div className="divide-y divide-border">{ options }</div>
        ) : null }
        <PagePreview url={ url } note={ note } panel="templates" />
      </div>
    </div>
  );
}
