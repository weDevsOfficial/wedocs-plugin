/** The Dashboard route: the screen with the numbers of the docs. */

import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect, useState } from 'react';
import type { JSX } from 'react';

import type { ApiError } from '@/shared/utils/request';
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
  const stats = useSelect(
    ( select ) => select( analyticsStore ).getStats(),
    []
  );
  const { load } = useDispatch( analyticsStore );
  const [ range, setRange ] = useRange();
  const [ attempt, setAttempt ] = useState( 0 );
  const [ error, setError ] = useState< string >();

  // On every visit. The numbers the store still has stay on screen meanwhile.
  useEffect( () => {
    let left = false;

    setError( undefined );
    load( range ).catch(
      ( { message }: ApiError ) => ! left && setError( message )
    );

    return () => {
      left = true;
    };
  }, [ load, range, attempt ] );

  return (
    <DashboardScreen
      stats={ stats }
      range={ range }
      onRange={ setRange }
      error={ error }
      onRetry={ () => setAttempt( attempt + 1 ) }
    />
  );
}
