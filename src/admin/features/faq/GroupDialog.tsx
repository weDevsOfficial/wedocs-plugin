/** The name and the picture of a group: a new one, or one that is there. */

import { Button, Input, toast } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { ImagePlus } from 'lucide-react';
import { useId, useState } from 'react';
import type { JSX } from 'react';

import { FormDialog } from '@/shared/components/FormDialog';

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
  const field = useId();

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
      setIcon( { id, url } );
    } );
    frame.on( 'close', () => setChoosing( false ) );
    setChoosing( true );
    frame.open();
  };

  return (
    <FormDialog
      open={ open }
      away={ choosing }
      title={
        group ? __( 'Edit group', 'wedocs' ) : __( 'New group', 'wedocs' )
      }
      submitLabel={ __( 'Save group', 'wedocs' ) }
      values={ { name, icon: icon.id } }
      onSubmit={ async () => {
        await onSave( group?.id, { name, icon: icon.id } );
        toast.success( __( 'Group saved.', 'wedocs' ) );
      } }
      onClose={ onClose }
    >
      { ( errors ) => (
        <>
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
              onChange={ ( event ) => setName( event.target.value ) }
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
        </>
      ) }
    </FormDialog>
  );
}
