/** The Dashboard route: the screen with the numbers of the docs. */

import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect, useState } from 'react';
import type { JSX } from 'react';

import { RANGES, analyticsStore } from '@/stores/analytics';
import type { Range } from '@/stores/analytics';

import { DashboardScreen } from './DashboardScreen';

const STORED = 'wedocs-dashboard-days';

/** The days to look at. The browser remembers what was chosen last. */
function useRange(): [ Range, ( range: Range ) => void ] {
  const [ range, setRange ] = useState< Range >( () => {
    try {
      const stored = Number( window.localStorage.getItem( STORED ) );
      return RANGES.find( ( days ) => days === stored ) ?? 30;
    } catch {
      // A browser that stores nothing.
      return 30;
    }
  } );

  return [
    range,
    ( next ) => {
      setRange( next );
      try {
        window.localStorage.setItem( STORED, String( next ) );
      } catch {}
    },
  ];
}

export default function DashboardPage(): JSX.Element {
  const { stats, error } = useSelect( ( select ) => {
    const store = select( analyticsStore );
    return { stats: store.getStats(), error: store.getError() };
  }, [] );
  const { load } = useDispatch( analyticsStore );
  const [ range, setRange ] = useRange();

  // On every visit. The numbers the store still has stay on screen meanwhile.
  useEffect( () => {
    void load( range );
  }, [ load, range ] );

  return (
    <DashboardScreen
      stats={ stats }
      range={ range }
      onRange={ setRange }
      error={ error }
      onRetry={ () => void load( range ) }
    />
  );
}
