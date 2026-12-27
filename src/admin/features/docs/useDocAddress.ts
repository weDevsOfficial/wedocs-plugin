/**
 * What the address of the docs screen says: `#/section/<id>` with the ID of a
 * doc shows that doc alone, as it did before 3.0, and with the ID of a section
 * it opens the panel of the section.
 */

import { useCallback } from 'react';
import { useLocation, useMatch, useNavigate } from 'react-router-dom';

import type { Doc, Section } from './types';

interface CameFrom {
  /** The panel was opened here, so the step before it is the list. */
  readonly fromList?: boolean;
  /** The doc that was alone on the screen. */
  readonly doc?: number;
}

export function useDocAddress( docs: readonly Doc[] = [] ) {
  const navigate = useNavigate();
  const state = useLocation().state as CameFrom | null;
  const id = Number( useMatch( '/section/:id' )?.params.id );
  const isSection = docs.some( ( { sections } ) =>
    sections.some( ( section ) => section.id === id )
  );
  const aloneId = isSection ? state?.doc : id;
  const alone = docs.find( ( doc ) => doc.id === aloneId );
  const doc = alone?.id;
  const fromList = state?.fromList;

  return {
    /** The section whose panel is open. */
    sectionId: isSection ? id : undefined,
    alone,
    open: useCallback(
      ( section: Section ) =>
        void navigate( `/section/${ section.id }`, {
          state: { fromList: true, doc } satisfies CameFrom,
        } ),
      [ navigate, doc ]
    ),
    // Back to the list, without one more step in the history.
    close: () =>
      void ( fromList ? navigate( -1 ) : navigate( '/', { replace: true } ) ),
    showAll: () => {
      if ( id ) {
        void navigate( '/', { replace: true } );
      }
    },
  };
}
