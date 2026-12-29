/** Asks before something that cannot be taken back. It stays open, busy, until that is done. */

import {
  AlertDialog,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  Button,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import type { ComponentProps, JSX, ReactNode } from 'react';

interface ConfirmDialogProps {
  readonly open: boolean;
  readonly title: string;
  readonly description: ReactNode;
  /** What the button does, for example "Delete". */
  readonly confirm: string;
  readonly destructive?: boolean;
  readonly busy?: boolean;
  readonly onConfirm: () => void;
  readonly onClose: () => void;
  /** Where the keyboard goes after it. Left out, back to the button that opened it. */
  readonly finalFocus?: ComponentProps<
    typeof AlertDialogContent
  >[ 'finalFocus' ];
}

export function ConfirmDialog( {
  open,
  title,
  description,
  confirm,
  destructive = false,
  busy = false,
  onConfirm,
  onClose,
  finalFocus,
}: ConfirmDialogProps ): JSX.Element {
  return (
    <AlertDialog
      open={ open }
      onOpenChange={ ( next ) => next || busy || onClose() }
    >
      <AlertDialogContent
        data-testid="wedocs-confirm"
        finalFocus={ finalFocus }
        // However long a title is, the buttons can be reached.
        className="max-h-[calc(100dvh-2rem)] overflow-y-auto"
      >
        <AlertDialogHeader>
          <AlertDialogTitle className="line-clamp-4 [overflow-wrap:anywhere]">
            { title }
          </AlertDialogTitle>
          <AlertDialogDescription>{ description }</AlertDialogDescription>
        </AlertDialogHeader>
        <AlertDialogFooter>
          <Button
            data-testid="wedocs-confirm-no"
            variant="outline"
            disabled={ busy }
            onClick={ onClose }
          >
            { __( 'Cancel', 'wedocs' ) }
          </Button>
          <Button
            data-testid="wedocs-confirm-yes"
            variant={ destructive ? 'destructive' : 'default' }
            disabled={ busy }
            onClick={ onConfirm }
          >
            { confirm }
          </Button>
        </AlertDialogFooter>
      </AlertDialogContent>
    </AlertDialog>
  );
}
