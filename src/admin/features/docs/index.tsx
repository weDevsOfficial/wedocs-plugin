/** The Docs route: the screen with the docs of the site. */

import { toast } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { useCallback, useEffect, useMemo, useState } from 'react';
import type { JSX } from 'react';

import type { ApiError } from '@/shared/utils/request';
import { docsStore } from '@/stores/docs';

import { DocsScreen } from './DocsScreen';
import type { EntryActions, MoveSection } from './types';

const messageOf = ( error: unknown ) => ( error as ApiError ).message;

export default function DocsPage(): JSX.Element {
  const docs = useSelect( ( select ) => select( docsStore ).getDocs(), [] );
  const { load, moveSection, saveEntry, trashEntry, setPrivate, orderEntries } =
    useDispatch( docsStore );
  const [ error, setError ] = useState< string >();

  // On every visit: the docs may have been edited since. The ones the store
  // still has stay on screen meanwhile.
  const reload = useCallback( () => {
    setError( undefined );
    load().catch( ( reason ) => setError( messageOf( reason ) ) );
  }, [ load ] );

  useEffect( reload, [ reload ] );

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
      docs={ docs }
      error={ error }
      onRetry={ reload }
      onMoveSection={ onMoveSection }
      actions={ actions }
    />
  );
}
