/** What stands at the top of a column of a board: its icon, its name with what is known of it below, and its menu. */

import type { JSX, ReactNode } from 'react';

interface ColumnHeadProps {
  readonly icon: ReactNode;
  readonly title: string;
  /** Readers do not see what is in it. */
  readonly muted?: boolean;
  /** How much is in it, and its status when that is not the usual one. */
  readonly facts: ReactNode;
  /** At the end of the same line, such as who wrote it. */
  readonly marks?: ReactNode;
  readonly menu: ReactNode;
}

export function ColumnHead( {
  icon,
  title,
  muted = false,
  facts,
  marks,
  menu,
}: ColumnHeadProps ): JSX.Element {
  return (
    <>
      <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-accent text-primary">
        { icon }
      </span>
      <div className="min-w-0 flex-1">
        <h2
          title={ title }
          className={ `truncate text-base leading-6 font-semibold ${
            muted ? 'text-muted-foreground' : ''
          }` }
        >
          { title }
        </h2>
        <div className="mt-0.5 flex h-6 items-center gap-2 text-[13px] text-muted-foreground">
          <span className="flex min-w-0 flex-1 items-center gap-2 truncate">
            { facts }
          </span>
          { marks }
        </div>
      </div>
      { menu }
    </>
  );
}
