/** Asks before a dialog is left with something typed in it that is not saved. */

import { __ } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import type { JSX } from 'react';
import { useBlocker, useNavigate } from 'react-router-dom';

import { ConfirmDialog } from '@/shared/components/ConfirmDialog';

// Only there while something would be lost: the router asks one blocker, the
// last one that was added.
function LeaveGuard( {
  asked,
  onStay,
  onLeave,
}: {
  readonly asked: boolean;
  readonly onStay: () => void;
  readonly onLeave: () => void;
} ): JSX.Element {
  const blocker = useBlocker( true );
  const navigate = useNavigate();

  useEffect( () => {
    const ask = ( event: BeforeUnloadEvent ) => event.preventDefault();
    // A screen in the WordPress menu is a plain link. The router hears of it
    // when it has changed the address, and cannot stop it any more.
    const follow = ( event: MouseEvent ) => {
      const link = ( event.target as Element ).closest< HTMLAnchorElement >(
        '#adminmenu a[href*="#/"]'
      );
      const { pathname, search } = window.location;

      if (
        link?.pathname === pathname &&
        link.search === search &&
        ! ( event.metaKey || event.ctrlKey || event.shiftKey )
      ) {
        event.preventDefault();
        void navigate( link.hash.slice( 1 ) );
      }
    };

    window.addEventListener( 'beforeunload', ask );
    document.addEventListener( 'click', follow, true );

    return () => {
      window.removeEventListener( 'beforeunload', ask );
      document.removeEventListener( 'click', follow, true );
    };
  }, [ navigate ] );

  return (
    <ConfirmDialog
      open={ asked || blocker.state === 'blocked' }
      title={ __( 'Leave without saving?', 'wedocs' ) }
      description={ __( 'What you changed here is lost.', 'wedocs' ) }
      confirm={ __( 'Leave', 'wedocs' ) }
      destructive
      onConfirm={ () => {
        blocker.proceed?.();
        onLeave();
      } }
      onClose={ () => {
        blocker.reset?.();
        onStay();
      } }
    />
  );
}

/**
 * The question, to render inside the dialog, and the function that closes the
 * dialog or asks first.
 * @param isDirty Whether the dialog is open and has something that is not saved.
 * @param onClose
 */
export function useLeaveGuard(
  isDirty: boolean,
  onClose: () => void
): [ JSX.Element | null, () => void ] {
  const [ asked, setAsked ] = useState( false );

  return [
    isDirty ? (
      <LeaveGuard
        key="leave"
        asked={ asked }
        onStay={ () => setAsked( false ) }
        onLeave={ () => {
          setAsked( false );
          onClose();
        } }
      />
    ) : null,
    () => ( isDirty ? setAsked( true ) : onClose() ),
  ];
}
