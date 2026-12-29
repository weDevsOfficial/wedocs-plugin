/**
 * What the address of the docs screen says: `#/docs/<id>` with the ID of a doc
 * is the page of that doc. With the ID of a section it is the same page with
 * that section open, or the panel of the section over the list it was opened from.
 */

import { useCallback } from 'react';
import { useLocation, useMatch, useNavigate } from 'react-router-dom';

import type { Doc, Section } from './types';

export function useDocAddress( docs: readonly Doc[] = [] ) {
  const navigate = useNavigate();
  const { state } = useLocation();
  const id = Number( useMatch( '/docs/:id' )?.params.id ) || undefined;
  const parent = docs.find( ( { sections } ) =>
    sections.some( ( section ) => section.id === id )
  )?.id;
  const isOverList = Boolean( parent && state?.fromList );

  return {
    /** The doc whose page is shown, none for the list. */
    docId: isOverList ? undefined : parent ?? id,
    /** The section that is open on that page. */
    openId: parent && ! isOverList ? id : undefined,
    /** The section whose panel is open over the list. */
    panelId: isOverList ? id : undefined,
    openPanel: useCallback(
      ( section: Section ) =>
        void navigate( `/docs/${ section.id }`, { state: { fromList: true } } ),
      [ navigate ]
    ),
    closePanel: () => void navigate( -1 ),
  };
}
