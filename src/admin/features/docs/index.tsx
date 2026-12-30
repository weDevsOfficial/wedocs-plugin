/** The Docs route: the screen with the docs of the site. */

import { toast } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect, useMemo } from 'react';
import type { JSX } from 'react';

import type { ApiError } from '@/shared/utils/request';
import { docsStore } from '@/stores/docs';

import { DocsScreen } from './DocsScreen';
import type { EntryActions, MoveSection } from './types';
import { useDocAddress } from './useDocAddress';

const messageOf = ( error: unknown ) => ( error as ApiError ).message;

export default function DocsPage(): JSX.Element {
  const { docs, error } = useSelect( ( select ) => {
    const store = select( docsStore );
    return { docs: store.getDocs(), error: store.getError() };
  }, [] );
  const { docId } = useDocAddress( docs );
  const { load, moveSection, saveEntry, trashEntry, setPrivate, orderEntries } =
    useDispatch( docsStore );

  // On every visit: the docs may have been edited since. The ones the store
  // still has stay on screen meanwhile.
  useEffect( () => {
    void load();
  }, [ load, docId ] );

  const onMoveSection: MoveSection = ( ...move ) => {
    moveSection( ...move ).catch( ( reason ) =>
      toast.error( messageOf( reason ) )
    );
  };

  const actions = useMemo< EntryActions >(
    () => ( {
      save: saveEntry,
      trash: trashEntry,
      setPrivate,
      order: orderEntries,
    } ),
    [ saveEntry, trashEntry, setPrivate, orderEntries ]
  );

  return (
    <DocsScreen
      // The page of a doc starts with a search of its own.
      key={ docId ?? 'all' }
      docs={ docs }
      docId={ docId }
      error={ error }
      onRetry={ load }
      onMoveSection={ onMoveSection }
      actions={ actions }
    />
  );
}
