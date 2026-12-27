/** Asks before a dialog is left with something typed in it that is not saved. */

import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import type { JSX } from 'react';
import { useBlocker } from 'react-router-dom';

import { ConfirmDialog } from '@/shared/components/ConfirmDialog';

import { useUnloadGuard } from './useUnloadGuard';

// Only there while something would be lost: the router asks one blocker, the
// last one that was added.
function LeaveGuard( {
  asked,
  onStay,
  onLeave,
}: {
  readonly asked: boolean;
  readonly onStay: () => void;
  readonly onLeave: ( movedOn: boolean ) => void;
} ): JSX.Element {
  const blocker = useBlocker( true );
  useUnloadGuard( true );

  return (
    <ConfirmDialog
      open={ asked || blocker.state === 'blocked' }
      title={ __( 'Leave without saving?', 'wedocs' ) }
      description={ __( 'What you changed here is lost.', 'wedocs' ) }
      confirm={ __( 'Leave', 'wedocs' ) }
      destructive
      onConfirm={ () => {
        const movedOn = blocker.state === 'blocked';

        blocker.proceed?.();
        onLeave( movedOn );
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
 * @param onClose Closes the dialog. Its parameter says that the reader is on the way to another address.
 */
export function useLeaveGuard(
  isDirty: boolean,
  onClose: ( movedOn?: boolean ) => void
): [ JSX.Element | null, () => void ] {
  const [ asked, setAsked ] = useState( false );

  return [
    isDirty ? (
      <LeaveGuard
        key="leave"
        asked={ asked }
        onStay={ () => setAsked( false ) }
        onLeave={ ( movedOn ) => {
          setAsked( false );
          onClose( movedOn );
        } }
      />
    ) : null,
    () => ( isDirty ? setAsked( true ) : onClose() ),
  ];
}
