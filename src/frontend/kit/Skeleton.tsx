// Grey lines where text is about to be.
export function Skeleton( { lines = 3 }: { lines?: number } ) {
  return (
    <div className="wedocs-fe-skeleton" aria-hidden="true">
      { Array.from( { length: lines }, ( _, line ) => (
        <span key={ line } className="wedocs-fe-skeleton__line" />
      ) ) }
    </div>
  );
}
