/** Asks before a dialog is left with something typed in it that is not saved. */

import { __ } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import type { JSX } from 'react';
import { useBlocker } from 'react-router-dom';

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

  useEffect( () => {
    const ask = ( event: BeforeUnloadEvent ) => event.preventDefault();

    window.addEventListener( 'beforeunload', ask );

    return () => window.removeEventListener( 'beforeunload', ask );
  }, [] );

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
