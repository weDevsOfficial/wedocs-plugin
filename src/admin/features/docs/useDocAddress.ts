/**
 * What the address of the docs screen says: `#/section/<id>` with the ID of a
 * doc is the page of that doc, and with the ID of a section it opens the panel
 * of the section over the list or over the page of its doc.
 */

import { useCallback } from 'react';
import { useLocation, useMatch, useNavigate } from 'react-router-dom';

import type { Doc, Section } from './types';

interface CameFrom {
  /** The panel was opened here, so the step before it is the page under it. */
  readonly openedHere?: boolean;
  /** The doc whose page is under the panel, none for the list. */
  readonly doc?: number;
}

export function useDocAddress( docs: readonly Doc[] = [] ) {
  const navigate = useNavigate();
  const state = useLocation().state as CameFrom | null;
  const id = Number( useMatch( '/section/:id' )?.params.id ) || undefined;
  const parent = docs.find( ( { sections } ) =>
    sections.some( ( section ) => section.id === id )
  )?.id;
  const openedHere = state?.openedHere;
  let docId = id;

  if ( parent ) {
    docId = openedHere ? state?.doc : parent;
  }

  return {
    /** The doc whose page is shown, none for the list. */
    docId,
    /** The section whose panel is open. */
    sectionId: parent ? id : undefined,
    open: useCallback(
      ( section: Section ) =>
        void navigate( `/section/${ section.id }`, {
          state: { openedHere: true, doc: docId } satisfies CameFrom,
        } ),
      [ navigate, docId ]
    ),
    // Back to the page under it, without one more step in the history.
    close: () =>
      void ( openedHere
        ? navigate( -1 )
        : navigate( docId ? `/section/${ docId }` : '/', { replace: true } ) ),
  };
}
