/** The options of one settings panel, drawn from what the server says about them, with one Save for the panel. */

import { Button, toast } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { CircleAlert, ExternalLink, Lock } from 'lucide-react';
import { Fragment, useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent, JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { useBoot } from '@/shared/hooks/useBoot';
import type { ApiError } from '@/shared/utils/request';
import { settingsStore } from '@/stores/settings';
import type { Field, Value } from '@/stores/settings';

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

  const { fields = [], elsewhere } =
    settings.groups.find( ( { id } ) => id === group ) ?? {};
  const currentSettings = (
    <LinkButton
      variant={ fields.length ? 'outline' : undefined }
      href={ `${ admin }admin.php?page=wedocs#/settings` }
    >
      { __( 'Open current settings', 'wedocs' ) }
    </LinkButton>
  );

  if ( ! fields.length ) {
    return (
      <EmptyState
        icon={ ExternalLink }
        title={ __( 'Still on the current Settings screen', 'wedocs' ) }
        description={ __(
          'The options of this panel have not moved to the new design yet.',
          'wedocs'
        ) }
        action={ currentSettings }
      />
    );
  }

  if ( fields.every( ( { readonly } ) => readonly ) ) {
    return (
      <EmptyState
        icon={ Lock }
        title={ __( 'For administrators only', 'wedocs' ) }
        description={ __(
          'These options decide who gets access, so only an administrator can see and change them.',
          'wedocs'
        ) }
      />
    );
  }

  const valueOf = ( key: string ): Value | undefined =>
    key in draft ? draft[ key ] : settings.values[ key ];
  const visible = fields.filter( ( { show_if: conditions = {} } ) =>
    Object.entries( conditions ).every( ( [ key, values ] ) =>
      values.includes( String( valueOf( key ) ) )
    )
  );
  // A choice can bring values for other fields, such as the colours of a palette.
  const choose = ( { key, sets }: Field, value: Value | undefined ) =>
    Object.entries( { [ key ]: value, ...sets?.[ String( value ) ] } ).forEach(
      ( [ changedKey, changedValue ] ) =>
        void change( changedKey, changedValue )
    );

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
        const { params = {} } = ( error.data ?? {} ) as {
          params?: Record< string, string >;
        };
        // WordPress names the field inside the text when a value is outside its limits.
        const refused = fields.find(
          ( { key } ) => params.values?.includes( `values[${ key }]` )
        );
        const text =
          refused &&
          params.values!.replace( `values[${ refused.key }]`, refused.label );
        setErrors( refused && text ? { [ refused.key ]: text } : params );
        toast.error( text ?? error.message );
      } )
      .finally( () => setSaving( false ) );
  };

  return (
    <form ref={ form } onSubmit={ submit } noValidate>
      <div className="divide-y divide-border px-6">
        { visible.map( ( field, index ) => (
          <Fragment key={ field.key }>
            { field.section &&
            field.section !== visible[ index - 1 ]?.section ? (
              <h3 className="pb-3 pt-8 text-base font-semibold leading-6 text-foreground">
                { field.section }
              </h3>
            ) : null }
            <SettingsField
              field={ field }
              value={ valueOf( field.key ) }
              isSet={ settings.secrets[ field.key ] ?? false }
              error={ errors[ field.key ] }
              onChange={ ( value ) => choose( field, value ) }
            />
          </Fragment>
        ) ) }
        { elsewhere ? (
          <div className="flex flex-wrap items-center justify-between gap-4 py-5">
            <p className="min-w-0 max-w-xl text-sm leading-6 text-muted-foreground">
              { elsewhere }
            </p>
            { currentSettings }
          </div>
        ) : null }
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
