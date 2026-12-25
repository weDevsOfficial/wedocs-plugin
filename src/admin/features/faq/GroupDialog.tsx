/** The name and the picture of a group: a new one, or one that is there. */

import {
  Button,
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  Input,
  toast,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { ImagePlus } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { FormEvent, JSX } from 'react';

import { useLeaveGuard } from '@/shared/hooks/useLeaveGuard';
import type { ApiError } from '@/shared/utils/request';

import { fieldErrors } from './model';
import type { Group, GroupValues } from './model';

interface GroupDialogProps {
  readonly open: boolean;
  /** Left out for a new group. */
  readonly group?: Group;
  readonly onSave: (
    id: number | undefined,
    values: GroupValues
  ) => Promise< void >;
  readonly onClose: () => void;
}

export function GroupDialog( {
  open,
  group,
  onSave,
  onClose,
}: GroupDialogProps ): JSX.Element {
  const [ name, setName ] = useState( group?.name ?? '' );
  const [ icon, setIcon ] = useState( {
    id: group?.icon ?? 0,
    url: group?.icon_url ?? '',
  } );
  // The media library is a dialog of WordPress. Two at once fight over the focus.
  const [ choosing, setChoosing ] = useState( false );
  const [ errors, setErrors ] = useState< Record< string, string > >( {} );
  const [ saving, setSaving ] = useState( false );
  const [ question, leave ] = useLeaveGuard(
    open &&
      ( name !== ( group?.name ?? '' ) || icon.id !== ( group?.icon ?? 0 ) ),
    onClose
  );
  const form = useRef< HTMLFormElement >( null );
  const field = useId();

  useEffect( () => {
    form.current
      ?.querySelector< HTMLElement >( '[aria-invalid="true"]' )
      ?.focus();
  }, [ errors ] );

  const choose = () => {
    const frame = window.wp?.media?.( {
      title: __( 'Choose a picture for the group', 'wedocs' ),
      button: { text: __( 'Use this picture', 'wedocs' ) },
      library: { type: 'image' },
      multiple: false,
    } );

    if ( ! frame ) {
      return;
    }

    frame.on( 'select', () => {
      const { id, url } = frame.state().get( 'selection' ).first().toJSON();
      setErrors( {} );
      setIcon( { id, url } );
    } );
    frame.on( 'close', () => setChoosing( false ) );
    setChoosing( true );
    frame.open();
  };

  const submit = ( event: FormEvent ) => {
    event.preventDefault();

    if ( saving ) {
      return;
    }

    setSaving( true );
    setErrors( {} );
    onSave( group?.id, { name, icon: icon.id } )
      .then( () => {
        toast.success( __( 'Group saved.', 'wedocs' ) );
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

  return (
    <Dialog
      open={ open && ! choosing }
      // A click beside a form must not throw away what was typed.
      disablePointerDismissal
      onOpenChange={ ( next ) => next || saving || leave() }
    >
      <DialogContent
        showCloseButton={ false }
        className="max-w-[calc(100%-2rem)] bg-card text-[15px] sm:max-w-lg"
      >
        <DialogHeader>
          <DialogTitle className="text-xl">
            { group
              ? __( 'Edit group', 'wedocs' )
              : __( 'New group', 'wedocs' ) }
          </DialogTitle>
        </DialogHeader>
        <form
          data-testid="wedocs-form"
          ref={ form }
          onSubmit={ submit }
          noValidate
          className="flex flex-col gap-5"
        >
          <div>
            <label htmlFor={ `${ field }-name` } className="font-medium">
              { __( 'Name', 'wedocs' ) }
            </label>
            <Input
              data-testid="wedocs-form-name"
              id={ `${ field }-name` }
              type="text"
              required
              maxLength={ 200 }
              aria-invalid={ errors.name ? true : undefined }
              aria-describedby={ `${ field }-name-error` }
              value={ name }
              onChange={ ( event ) => {
                setErrors( {} );
                setName( event.target.value );
              } }
              className="mt-2 h-11 rounded-xl px-3.5 text-sm"
            />
            <p
              id={ `${ field }-name-error` }
              className="mt-1.5 text-sm text-destructive empty:hidden"
            >
              { errors.name }
            </p>
          </div>
          <div>
            <p className="font-medium">{ __( 'Picture', 'wedocs' ) }</p>
            <div className="mt-2 flex items-center gap-3">
              { icon.url ? (
                <img
                  src={ icon.url }
                  alt=""
                  className="size-14 shrink-0 rounded-xl bg-background object-contain p-2"
                />
              ) : null }
              <Button
                data-testid="wedocs-form-picture"
                type="button"
                variant="outline"
                aria-invalid={ errors.icon ? true : undefined }
                aria-describedby={ `${ field }-icon-error` }
                onClick={ choose }
              >
                <ImagePlus aria-hidden="true" />
                { icon.id
                  ? __( 'Change picture', 'wedocs' )
                  : __( 'Choose picture', 'wedocs' ) }
              </Button>
              { icon.id ? (
                <Button
                  data-testid="wedocs-form-picture-remove"
                  type="button"
                  variant="ghost"
                  onClick={ () => setIcon( { id: 0, url: '' } ) }
                >
                  { __( 'Remove', 'wedocs' ) }
                </Button>
              ) : null }
            </div>
            <p
              id={ `${ field }-icon-error` }
              className="mt-1.5 text-sm text-destructive empty:hidden"
            >
              { errors.icon }
            </p>
          </div>
          <DialogFooter>
            <Button
              data-testid="wedocs-form-cancel"
              type="button"
              variant="outline"
              disabled={ saving }
              onClick={ onClose }
            >
              { __( 'Cancel', 'wedocs' ) }
            </Button>
            <Button
              data-testid="wedocs-form-save"
              type="submit"
              disabled={ saving }
            >
              { saving
                ? __( 'Saving…', 'wedocs' )
                : __( 'Save group', 'wedocs' ) }
            </Button>
          </DialogFooter>
        </form>
        { question }
      </DialogContent>
    </Dialog>
  );
}
