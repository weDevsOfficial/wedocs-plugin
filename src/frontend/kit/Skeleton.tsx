import type { HTMLAttributes } from 'react';

// Grey lines where text is about to be.
export function Skeleton( {
  lines = 3,
  ...props
}: { lines?: number } & HTMLAttributes< HTMLDivElement > ) {
  return (
    <div className="wedocs-fe-skeleton" aria-hidden="true" { ...props }>
      { Array.from( { length: lines }, ( _, line ) => (
        <span key={ line } className="wedocs-fe-skeleton__line" />
      ) ) }
    </div>
  );
}
