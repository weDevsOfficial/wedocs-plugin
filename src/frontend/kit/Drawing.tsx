import { createElement } from 'react';

/** Tag and attributes, as `Frontend\Icons::shapes()` gives them. */
export type Shape = [ string, Record< string, string > ];

// The icon somebody chose for a doc. It is decoration, like Icon.
export function Drawing( { shapes }: { shapes: readonly Shape[] } ) {
  return (
    <svg
      className="wedocs-fe-icon wedocs-fe-icon--doc"
      viewBox="0 0 24 24"
      aria-hidden="true"
    >
      { shapes.map( ( [ tag, attributes ], key ) =>
        createElement( tag, { key, ...attributes } )
      ) }
    </svg>
  );
}
