/** What the pane of a settings panel is made of: groups of options, each a card with a row for every option. */

import { Card } from '@wedevs/plugin-ui';
import type { JSX, ReactNode } from 'react';

export function SettingsGroup( {
  title,
  action,
  bare = false,
  children,
}: {
  /** Left out, the group has no strip on top. */
  readonly title?: ReactNode;
  /** Its rows have frames of their own, and there is no title to hold them together. */
  readonly bare?: boolean;
  /** At the end of the strip, for example "Reset". */
  readonly action?: ReactNode;
  readonly children: ReactNode;
} ): JSX.Element {
  if ( bare ) {
    return <div className="flex flex-col gap-3">{ children }</div>;
  }

  return (
    <Card className="gap-0 border border-border py-0 shadow-none ring-0">
      { title ? (
        <div className="flex min-h-11 flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b border-border bg-muted/50 px-4 py-2">
          <h3 className="flex flex-wrap items-center gap-2 text-sm font-semibold leading-6 text-foreground">
            { title }
          </h3>
          { action }
        </div>
      ) : null }
      <div className="flex flex-col gap-3 p-4">{ children }</div>
    </Card>
  );
}

/** Its control: small and at the end of the row, a field beside the name, or as wide as the row. */
export type RowKind = 'switch' | 'field' | 'wide';

const FRAME = 'rounded-lg border border-border px-4 py-3';

const ROWS: Readonly< Record< RowKind, string > > = {
  switch: 'flex items-center justify-between gap-6',
  field:
    'flex flex-col gap-x-6 gap-y-2 sm:flex-row sm:items-center sm:justify-between',
  wide: 'flex flex-col gap-3',
};

export function SettingsRow( {
  kind,
  stacked = false,
  text,
  below,
  testId,
  field,
  children,
}: {
  readonly kind: RowKind;
  /** In the narrow column beside a preview: no frame, and a field goes under its name. */
  readonly stacked?: boolean;
  /** Its name and what it does. */
  readonly text: ReactNode;
  /** Under both, for example an error. */
  readonly below?: ReactNode;
  readonly testId?: string;
  /** Key of its option, by which the search finds it. */
  readonly field?: string;
  /** The control. */
  readonly children: ReactNode;
} ): JSX.Element {
  const beside = stacked
    ? `grid items-start gap-x-4 gap-y-2 ${
        kind === 'switch'
          ? 'grid-cols-[minmax(0,1fr)_auto]'
          : '@lg/options:grid-cols-[minmax(0,1fr)_17rem]'
      }`
    : ROWS[ kind ];

  return (
    <div
      data-testid={ testId }
      data-field={ field }
      className={ `relative ${ stacked ? 'py-1.5' : FRAME }` }
    >
      <div className={ beside }>
        <div className="min-w-0">{ text }</div>
        <div
          className={
            kind === 'field' && ! stacked
              ? 'w-full min-w-0 sm:w-72 sm:shrink-0'
              : 'min-w-0'
          }
        >
          { children }
        </div>
      </div>
      { below }
    </div>
  );
}
