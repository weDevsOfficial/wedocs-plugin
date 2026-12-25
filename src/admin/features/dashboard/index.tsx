/** The Dashboard route: the screen with the numbers of the docs. */

import { useDispatch, useSelect } from '@wordpress/data';
import { useCallback, useEffect, useState } from 'react';
import type { JSX } from 'react';

import type { ApiError } from '@/shared/utils/request';
import { analyticsStore } from '@/stores/analytics';

import { DashboardScreen } from './DashboardScreen';

export default function DashboardPage(): JSX.Element {
  const stats = useSelect(
    ( select ) => select( analyticsStore ).getStats(),
    []
  );
  const { load } = useDispatch( analyticsStore );
  const [ error, setError ] = useState< string >();

  // On every visit. The numbers the store still has stay on screen meanwhile.
  const reload = useCallback( () => {
    setError( undefined );
    load().catch( ( { message }: ApiError ) => setError( message ) );
  }, [ load ] );

  useEffect( reload, [ reload ] );

  return <DashboardScreen stats={ stats } error={ error } onRetry={ reload } />;
}
