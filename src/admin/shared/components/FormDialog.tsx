/** A dialog with a form in it. It stays open, with what was typed, until the server took it. */

import {
  Button,
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  toast,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { useEffect, useId, useRef, useState } from 'react';
import type { FormEvent, JSX, ReactNode } from 'react';

import { useLeaveGuard } from '@/shared/hooks/useLeaveGuard';
import { fieldErrors } from '@/shared/utils/request';
import type { ApiError } from '@/shared/utils/request';

type Errors = Readonly< Record< string, string > >;

interface Problem {
  /** What is wrong with each field, by its name. */
  readonly fields: Errors;
  /** What the server said. */
  readonly message: string;
}

const NONE: Problem = { fields: {}, message: '' };

/** For a form with a button more: which one is at work, and what each of them does. */
export interface Saving {
  readonly name?: string;
  readonly run: ( name: string, write: () => Promise< unknown > ) => void;
}

interface FormDialogProps {
  readonly open: boolean;
  /** Something else is in front of it for a while, such as the media library. */
  readonly away?: boolean;
  readonly title: ReactNode;
  readonly description?: string;
  readonly submitLabel: string;
  /** False while the form has nothing to save yet. */
  readonly canSubmit?: boolean;
  /** Whether there is something to save only after a change. */
  readonly needsChange?: boolean;
  /** What is in the fields. Leaving the dialog asks first when it is not what it was at the start. */
  readonly values: object;
  /** Wrong values by name, before anything is sent. */
  readonly validate?: () => Errors;
  readonly onSubmit: () => Promise< unknown >;
  readonly onClose: () => void;
  /** Whether a refusal is written under the fields. Otherwise it is a toast, unless a field shows it. */
  readonly hasProblemText?: boolean;
  /** The buttons in their order, given the two that every form has. */
  readonly buttons?: (
    cancel: JSX.Element,
    submit: JSX.Element,
    saving: Saving
  ) => ReactNode;
  /** The fields, given what is wrong with each and the id of the text under them. */
  readonly children: ( errors: Errors, problemId: string ) => ReactNode;
}

export function FormDialog( {
  open,
  away = false,
  title,
  description,
  submitLabel,
  canSubmit = true,
  needsChange = false,
  values,
  validate,
  onSubmit,
  onClose,
  hasProblemText = false,
  buttons = ( cancel, submit ) => (
    <>
      { cancel }
      { submit }
    </>
  ),
  children,
}: FormDialogProps ): JSX.Element {
  const [ problem, setProblem ] = useState( NONE );
  // The button that was pressed, while its request runs.
  const [ saving, setSaving ] = useState< string >();
  const form = useRef< HTMLFormElement >( null );
  const problemId = useId();
  const current = open && canSubmit ? JSON.stringify( values ) : undefined;
  const [ start, setStart ] = useState( current );
  const [ last, setLast ] = useState( current );
  const isDirty = Boolean( current && start ) && current !== start;
  const [ question, leave ] = useLeaveGuard( isDirty, onClose );
  const isBusy = saving !== undefined;
  const isReady = canSubmit && ( isDirty || ! needsChange );

  // Opened, closed, or its values have arrived.
  if ( Boolean( start ) !== Boolean( current ) ) {
    setStart( current );
  }

  // What was wrong is being put right.
  if ( last !== current ) {
    setLast( current );
    setProblem( NONE );
  }

  useEffect( () => {
    const wrong = form.current?.querySelector< HTMLElement >(
      '[aria-invalid="true"]'
    );

    // Beside its field the message is read out with the focus.
    if ( wrong ) {
      wrong.focus();
    } else if ( problem.message && ! hasProblemText ) {
      toast.error( problem.message );
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps -- a problem is told once.
  }, [ problem ] );

  const run: Saving[ 'run' ] = ( name, write ) => {
    if ( isBusy ) {
      return;
    }

    const fields = validate?.() ?? {};
    setProblem( { fields, message: '' } );

    if ( Object.keys( fields ).length ) {
      return;
    }

    setSaving( name );
    write()
      .then( onClose, ( error: ApiError ) =>
        setProblem( { fields: fieldErrors( error ), message: error.message } )
      )
      .finally( () => setSaving( undefined ) );
  };

  const submit = ( event: FormEvent ) => {
    event.preventDefault();
    // React passes it on to a form around the dialog, although the page has none there.
    event.stopPropagation();

    if ( isReady ) {
      run( 'submit', onSubmit );
    }
  };

  return (
    <Dialog
      open={ open && ! away }
      // Escape, and a click beside it, as Cancel.
      onOpenChange={ ( next ) => next || isBusy || leave() }
    >
      <DialogContent
        showCloseButton={ false }
        className="max-h-[calc(100dvh-2*var(--wp-admin--admin-bar--height,0px)-1rem)] max-w-[calc(100%-2rem)] overflow-y-auto bg-card text-[15px] sm:max-w-lg"
      >
        <DialogHeader>
          <DialogTitle className="text-xl [overflow-wrap:anywhere]">
            { title }
          </DialogTitle>
          { description ? (
            <DialogDescription>{ description }</DialogDescription>
          ) : null }
        </DialogHeader>
        <form
          data-testid="wedocs-form"
          ref={ form }
          onSubmit={ submit }
          noValidate
          className="flex min-w-0 flex-col gap-5"
        >
          { children( problem.fields, problemId ) }
          { hasProblemText ? (
            <p
              id={ problemId }
              role="alert"
              className="text-sm text-destructive empty:hidden"
            >
              { problem.message || Object.values( problem.fields )[ 0 ] }
            </p>
          ) : null }
          <DialogFooter>
            { buttons(
              <Button
                data-testid="wedocs-form-cancel"
                type="button"
                variant="outline"
                disabled={ isBusy }
                onClick={ leave }
              >
                { __( 'Cancel', 'wedocs' ) }
              </Button>,
              <Button
                data-testid="wedocs-form-save"
                type="submit"
                disabled={ isBusy || ! isReady }
              >
                { saving === 'submit'
                  ? __( 'Saving…', 'wedocs' )
                  : submitLabel }
              </Button>,
              { name: saving, run }
            ) }
          </DialogFooter>
        </form>
        { question }
      </DialogContent>
    </Dialog>
  );
}
