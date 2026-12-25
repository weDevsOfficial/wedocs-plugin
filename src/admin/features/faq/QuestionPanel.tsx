/** The form of a question, in the panel on the side: a new one, or one with its whole answer. */

import { Button, Input, Skeleton, Switch, toast } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { CircleHelp } from 'lucide-react';
import { useCallback, useEffect, useId, useRef, useState } from 'react';
import type { FormEvent, JSX } from 'react';

import { ConfirmDialog } from '@/shared/components/ConfirmDialog';
import { LoadError } from '@/shared/components/LoadError';
import { SidePanel } from '@/shared/components/SidePanel';
import type { ApiError } from '@/shared/utils/request';

import { AnswerEditor } from './AnswerEditor';
import { fieldErrors } from './model';
import type { Group, QuestionValues } from './model';

interface QuestionPanelProps {
  readonly open: boolean;
  /** Left out for a new question. */
  readonly id?: number;
  readonly group: Group;
  readonly onLoad: ( id: number ) => Promise< Required< QuestionValues > >;
  readonly onSave: (
    id: number | undefined,
    values: QuestionValues
  ) => Promise< void >;
  readonly onClose: () => void;
}

const NEW: QuestionValues = { question: '', answer: '', open: false };

export function QuestionPanel( {
  open,
  id,
  group,
  onLoad,
  onSave,
  onClose,
}: QuestionPanelProps ): JSX.Element {
  const [ stored, setStored ] = useState( id ? undefined : NEW );
  const [ loadError, setLoadError ] = useState< string >();
  // Only what was changed: an answer nobody touched stays as it is stored.
  const [ changed, setChanged ] = useState< QuestionValues >( {} );
  const [ errors, setErrors ] = useState< Record< string, string > >( {} );
  const [ saving, setSaving ] = useState( false );
  const [ asking, setAsking ] = useState( false );
  const form = useRef< HTMLFormElement >( null );
  const field = useId();

  const load = useCallback( () => {
    if ( id ) {
      setLoadError( undefined );
      onLoad( id ).then( setStored, ( { message }: ApiError ) =>
        setLoadError( message )
      );
    }
  }, [ id, onLoad ] );

  useEffect( load, [ load ] );

  useEffect( () => {
    form.current
      ?.querySelector< HTMLElement >( '[aria-invalid="true"]' )
      ?.focus();
  }, [ errors ] );

  const dirty = Object.keys( changed ).length > 0;

  useEffect( () => {
    if ( ! dirty || ! open ) {
      return undefined;
    }

    const ask = ( event: BeforeUnloadEvent ) => event.preventDefault();
    window.addEventListener( 'beforeunload', ask );
    return () => window.removeEventListener( 'beforeunload', ask );
  }, [ dirty, open ] );

  const change = ( values: QuestionValues ) => {
    setErrors( {} );
    setChanged( ( current ) => ( { ...current, ...values } ) );
  };

  const close = () => {
    if ( saving ) {
      return;
    }

    if ( dirty ) {
      setAsking( true );
    } else {
      onClose();
    }
  };

  const submit = ( event: FormEvent ) => {
    event.preventDefault();

    if ( saving ) {
      return;
    }

    setSaving( true );
    setErrors( {} );
    onSave( id, id ? changed : { ...NEW, ...changed, groups: [ group.id ] } )
      .then( () => {
        toast.success( __( 'Question saved.', 'wedocs' ) );
        onClose();
      } )
      .catch( ( error: ApiError ) => {
        const refused = fieldErrors( error );
        setErrors( refused );

        // Beside its field the message is read out with the focus.
        if ( ! Object.keys( refused ).length ) {
          toast.error( error.message );
        }
      } )
      .finally( () => setSaving( false ) );
  };

  const values = { ...stored, ...changed };

  return (
    <>
      <SidePanel
        open={ open }
        wide
        title={
          id ? __( 'Edit question', 'wedocs' ) : __( 'New question', 'wedocs' )
        }
        icon={
          <CircleHelp
            aria-hidden="true"
            className="mt-1 size-7 shrink-0 text-emerald-600"
          />
        }
        onClose={ close }
      >
        { stored ? (
          <form
            data-testid="wedocs-form"
            ref={ form }
            onSubmit={ submit }
            noValidate
            className="flex min-h-0 flex-1 flex-col"
          >
            <div className="flex min-h-0 flex-1 flex-col gap-6 overflow-y-auto px-6 pt-1 pb-6">
              <p className="text-muted-foreground [overflow-wrap:anywhere]">
                { sprintf(
                  /* translators: %s: name of a FAQ group. */
                  __( 'Group: %s', 'wedocs' ),
                  group.name
                ) }
              </p>
              <div>
                <label
                  htmlFor={ `${ field }-question` }
                  className="font-medium"
                >
                  { __( 'Question', 'wedocs' ) }
                </label>
                <Input
                  data-testid="wedocs-form-question"
                  id={ `${ field }-question` }
                  type="text"
                  required
                  aria-invalid={ errors.question ? true : undefined }
                  aria-describedby={ `${ field }-question-error` }
                  value={ values.question }
                  onChange={ ( event ) =>
                    change( { question: event.target.value } )
                  }
                  className="mt-2 h-11 rounded-xl px-3.5 text-sm"
                />
                <p
                  id={ `${ field }-question-error` }
                  className="mt-1.5 text-sm text-destructive empty:hidden"
                >
                  { errors.question }
                </p>
              </div>
              <div>
                <p id={ `${ field }-answer` } className="mb-2 font-medium">
                  { __( 'Answer', 'wedocs' ) }
                </p>
                <AnswerEditor
                  initial={ stored.answer ?? '' }
                  onChange={ ( answer ) => change( { answer } ) }
                  labelledBy={ `${ field }-answer` }
                  describedBy={ `${ field }-answer-error` }
                  invalid={ Boolean( errors.answer ) }
                />
                <p
                  id={ `${ field }-answer-error` }
                  className="mt-1.5 text-sm text-destructive empty:hidden"
                >
                  { errors.answer }
                </p>
              </div>
              <div className="flex items-center justify-between gap-6">
                <div>
                  <label htmlFor={ `${ field }-open` } className="font-medium">
                    { __( 'Open by default', 'wedocs' ) }
                  </label>
                  <p
                    id={ `${ field }-open-help` }
                    className="mt-0.5 text-sm leading-6 text-muted-foreground"
                  >
                    { __(
                      'Readers see the answer without a click.',
                      'wedocs'
                    ) }
                  </p>
                </div>
                <Switch
                  data-testid="wedocs-form-open"
                  id={ `${ field }-open` }
                  aria-describedby={ `${ field }-open-help` }
                  checked={ values.open }
                  onCheckedChange={ ( checked ) => change( { open: checked } ) }
                />
              </div>
            </div>
            <div className="flex shrink-0 justify-end gap-3 border-t px-6 py-4">
              <Button
                data-testid="wedocs-form-cancel"
                type="button"
                variant="ghost"
                disabled={ saving }
                onClick={ close }
              >
                { __( 'Cancel', 'wedocs' ) }
              </Button>
              { /* A new one may be sent empty: the answer says what is missing. */ }
              <Button
                data-testid="wedocs-form-save"
                type="submit"
                disabled={ saving || ( Boolean( id ) && ! dirty ) }
              >
                { saving
                  ? __( 'Saving…', 'wedocs' )
                  : __( 'Save question', 'wedocs' ) }
              </Button>
            </div>
          </form>
        ) : null }
        { ! stored && loadError ? (
          <LoadError
            title={ __( 'The question could not be loaded', 'wedocs' ) }
            message={ loadError }
            onRetry={ load }
          />
        ) : null }
        { stored || loadError ? null : (
          <div
            role="status"
            aria-label={ __( 'Loading', 'wedocs' ) }
            className="flex flex-col gap-6 px-6"
          >
            <Skeleton className="h-11 w-full" />
            <Skeleton className="h-56 w-full" />
          </div>
        ) }
      </SidePanel>
      <ConfirmDialog
        open={ asking }
        title={ __( 'Leave without saving?', 'wedocs' ) }
        description={ __(
          'What you changed in this question is lost.',
          'wedocs'
        ) }
        confirm={ __( 'Leave', 'wedocs' ) }
        destructive
        onConfirm={ () => {
          setAsking( false );
          onClose();
        } }
        onClose={ () => setAsking( false ) }
      />
    </>
  );
}
