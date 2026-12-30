/** The Trash route: what was moved to Trash from the docs. */

import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect } from 'react';
import type { JSX } from 'react';

import { trashStore } from '@/stores/trash';

import { TrashScreen } from './TrashScreen';

export default function TrashPage(): JSX.Element {
  const { entries, error } = useSelect( ( select ) => {
    const store = select( trashStore );
    return { entries: store.getEntries(), error: store.getError() };
  }, [] );
  const { load, restore, restoreAll, remove, removeAll, empty } =
    useDispatch( trashStore );

  // On every visit: something may have been moved here since.
  useEffect( () => void load(), [ load ] );

  return (
    <TrashScreen
      entries={ entries }
      error={ error }
      onRetry={ () => void load() }
      onRestore={ restore }
      onRestoreAll={ restoreAll }
      onDelete={ remove }
      onDeleteAll={ removeAll }
      onEmpty={ empty }
    />
  );
}
