/** The options of one settings panel, drawn from what the server says about them, with one Save for the panel. */

import { Button, toast } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { CircleAlert, ExternalLink } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent, JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { useBoot } from '@/shared/hooks/useBoot';
import type { ApiError } from '@/shared/utils/request';
import { settingsStore } from '@/stores/settings';

import { SettingsField } from './SettingsField';

/**
 * @param root0
 * @param root0.group Id of the group of the server the panel shows.
 */
export function SettingsForm( {
  group,
}: {
  readonly group: string;
} ): JSX.Element {
  const { admin } = useBoot().urls;
  const { settings, draft } = useSelect( ( select ) => {
    const store = select( settingsStore );
    return { settings: store.getSettings(), draft: store.getDraft() };
  }, [] );
  const { load, save, change } = useDispatch( settingsStore );
  const [ loadError, setLoadError ] = useState< string >();
  const [ errors, setErrors ] = useState< Record< string, string > >( {} );
  const [ saving, setSaving ] = useState( false );
  const form = useRef< HTMLFormElement >( null );

  // The refused option may be scrolled out of sight.
  useEffect( () => {
    form.current
      ?.querySelector< HTMLElement >( '[aria-invalid="true"]' )
      ?.focus();
  }, [ errors ] );

  const reload = useCallback( () => {
    setLoadError( undefined );
    load().catch( ( error: ApiError ) => setLoadError( error.message ) );
  }, [ load ] );

  useEffect( reload, [ reload ] );

  const unsaved = Object.keys( draft ).length > 0;

  useEffect( () => {
    if ( ! unsaved ) {
      return undefined;
    }

    // Another panel keeps the changes; leaving the page would lose them.
    const ask = ( event: BeforeUnloadEvent ) => event.preventDefault();
    window.addEventListener( 'beforeunload', ask );
    return () => window.removeEventListener( 'beforeunload', ask );
  }, [ unsaved ] );

  if ( ! settings ) {
    return loadError ? (
      <EmptyState
        role="alert"
        icon={ CircleAlert }
        title={ __( 'The settings could not be loaded', 'wedocs' ) }
        description={ loadError }
        action={
          <Button onClick={ reload }>{ __( 'Try again', 'wedocs' ) }</Button>
        }
      />
    ) : (
      <TableSkeleton />
    );
  }

  const fields =
    settings.groups.find( ( { id } ) => id === group )?.fields ?? [];

  if ( ! fields.length ) {
    return (
      <EmptyState
        icon={ ExternalLink }
        title={ __( 'Still on the current Settings screen', 'wedocs' ) }
        description={ __(
          'The options of this panel have not moved to the new design yet.',
          'wedocs'
        ) }
        action={
          <LinkButton href={ `${ admin }admin.php?page=wedocs#/settings` }>
            { __( 'Open current settings', 'wedocs' ) }
          </LinkButton>
        }
      />
    );
  }

  const changed = Object.fromEntries(
    fields.flatMap( ( { key } ) =>
      key in draft ? [ [ key, draft[ key ]! ] as const ] : []
    )
  );
  const dirty = Object.keys( changed ).length > 0;

  const submit = ( event: FormEvent ) => {
    event.preventDefault();

    if ( ! dirty || saving ) {
      return;
    }

    setSaving( true );
    setErrors( {} );
    save( changed )
      .then( () => toast.success( __( 'Settings saved.', 'wedocs' ) ) )
      .catch( ( error: ApiError ) => {
        const { params } = ( error.data ?? {} ) as {
          params?: Record< string, string >;
        };
        setErrors( params ?? {} );
        toast.error( error.message );
      } )
      .finally( () => setSaving( false ) );
  };

  return (
    <form ref={ form } onSubmit={ submit } noValidate>
      <div className="divide-y divide-border px-6">
        { fields.map( ( field ) => (
          <SettingsField
            key={ field.key }
            field={ field }
            value={
              field.key in draft
                ? draft[ field.key ]
                : settings.values[ field.key ]
            }
            isSet={ settings.secrets[ field.key ] ?? false }
            error={ errors[ field.key ] }
            onChange={ ( value ) => void change( field.key, value ) }
          />
        ) ) }
      </div>
      <div className="sticky bottom-0 flex items-center justify-end gap-3 rounded-b-xl border-t border-border bg-card px-6 py-4">
        { dirty ? (
          <Button
            type="button"
            variant="ghost"
            disabled={ saving }
            onClick={ () => {
              setErrors( {} );
              Object.keys( changed ).forEach(
                ( key ) => void change( key, undefined )
              );
            } }
          >
            { __( 'Discard', 'wedocs' ) }
          </Button>
        ) : null }
        <Button type="submit" disabled={ ! dirty || saving }>
          { saving
            ? __( 'Saving…', 'wedocs' )
            : __( 'Save changes', 'wedocs' ) }
        </Button>
      </div>
    </form>
  );
}
