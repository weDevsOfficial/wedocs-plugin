import { useEffect } from 'react';

/**
 * Lets the browser ask before the page is left.
 * @param isDirty Whether something would be lost.
 */
export function useUnloadGuard( isDirty: boolean ): void {
  useEffect( () => {
    if ( ! isDirty ) {
      return undefined;
    }

    const ask = ( event: BeforeUnloadEvent ) => event.preventDefault();

    window.addEventListener( 'beforeunload', ask );

    return () => window.removeEventListener( 'beforeunload', ask );
  }, [ isDirty ] );
}
