/** The question whose panel is open is in the address: `#/faq/question/<id>`. */

import { useEffect, useState } from 'react';
import { useLocation, useMatch, useNavigate } from 'react-router-dom';

export function useQuestionAddress() {
  const navigate = useNavigate();
  const { key, state } = useLocation();
  const id = Number( useMatch( '/faq/question/:id' )?.params.id ) || undefined;
  // The visit that is being closed. The panel closes first and the address
  // follows, or the panel would ask about changes that are saved already.
  const [ left, setLeft ] = useState< string >();
  const isLeaving = Boolean( id ) && left === key;
  // Opened here, so the step before it is the list.
  const fromList = Boolean( state?.fromList );

  useEffect( () => {
    if ( isLeaving ) {
      void ( fromList
        ? navigate( -1 )
        : navigate( '/faq', { replace: true } ) );
    } else if ( ! id ) {
      setLeft( undefined );
    }
  }, [ isLeaving, fromList, id, navigate ] );

  return {
    id: isLeaving ? undefined : id,
    /** Another one for each time a question is opened. */
    visit: key,
    open: ( question: number ) =>
      void navigate( `/faq/question/${ question }`, {
        state: { fromList: true },
      } ),
    // With `movedOn` the address is on its way to somewhere else.
    close: ( movedOn?: boolean ) => {
      if ( ! movedOn ) {
        setLeft( key );
      }
    },
  };
}
