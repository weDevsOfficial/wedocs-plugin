/** The options of one settings panel, drawn from what the server says about them, with one Save for the panel. */

import { Button, toast } from '@wedevs/plugin-ui';
import { select, useDispatch, useSelect } from '@wordpress/data';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';
import { CircleAlert, Lock } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent, JSX, ReactNode } from 'react';
import { useLocation } from 'react-router-dom';

import { lockedFields } from '@/features/pro-preview/locked-fields';
import { EmptyState } from '@/shared/components/EmptyState';
import { LoadError } from '@/shared/components/LoadError';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { FILTERS } from '@/shared/filters';
import { showsPro, useBoot } from '@/shared/hooks/useBoot';
import type { ApiError } from '@/shared/utils/request';
import { settingsStore } from '@/stores/settings';
import type { Field, Value } from '@/stores/settings';

import { SettingsField } from './SettingsField';
import { SettingsGroup } from './SettingsRow';
import { showField } from './SettingsSearch';
import { TemplateSection } from './TemplateSection';

/**
 * @param root0
 * @param root0.group Id of the group of the server the panel shows.
 * @param root0.title Name of the panel.
 */
export function SettingsForm( {
  group,
  title,
}: {
  readonly group: string;
  readonly title: string;
} ): JSX.Element {
  const { settings, draft, loadError } = useSelect( ( data ) => {
    const store = data( settingsStore );
    return {
      settings: store.getSettings(),
      draft: store.getDraft(),
      loadError: store.getError(),
    };
  }, [] );
  const hasOffers = showsPro( useBoot() );
  const { load, save, change } = useDispatch( settingsStore );
  const [ errors, setErrors ] = useState< Record< string, string > >( {} );
  const [ saving, setSaving ] = useState( false );
  const form = useRef< HTMLFormElement >( null );

  // The refused option may be scrolled out of sight.
  useEffect( () => {
    form.current
      ?.querySelector< HTMLElement >( '[aria-invalid="true"]' )
      ?.focus();
  }, [ errors ] );

  useEffect( () => {
    void load();
  }, [ load ] );

  // The option that was chosen in the search. Again when the same one is chosen again.
  const { key: visit, state } = useLocation();
  const wanted = ( state as { field?: string } | null )?.field;
  const isLoaded = Boolean( settings );

  useEffect( () => {
    if ( wanted && isLoaded && form.current ) {
      showField(
        form.current,
        wanted,
        select( settingsStore ).getSettings()!.groups
      );
    }
  }, [ visit, wanted, isLoaded ] );

  if ( ! settings ) {
    return loadError ? (
      <LoadError
        title={ __( 'The settings could not be loaded', 'wedocs' ) }
        message={ loadError }
        onRetry={ load }
      />
    ) : (
      <TableSkeleton />
    );
  }

  const { fields = [] } =
    settings.groups.find( ( { id } ) => id === group ) ?? {};

  if ( ! fields.length ) {
    return (
      <EmptyState
        icon={ CircleAlert }
        title={ __( 'No options here', 'wedocs' ) }
        description={ __(
          'The site describes no options for this panel. Update weDocs and its add-ons.',
          'wedocs'
        ) }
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
  const holds = ( conditions: Field[ 'show_if' ] = {} ) =>
    Object.entries( conditions ).every( ( [ key, values ] ) =>
      values.includes( String( valueOf( key ) ) )
    );
  const visible = fields
    .filter( ( { show_if: conditions } ) => holds( conditions ) )
    .map( ( field ) =>
      field.choices_if
        ? {
            ...field,
            choices: field.choices.filter( ( { value } ) =>
              holds( field.choices_if?.[ value ] )
            ),
          }
        : field
    );
  // Fields that follow each other under one title.
  const sections = visible.reduce< Field[][] >( ( list, field ) => {
    const last = list.at( -1 );

    if ( last && last[ 0 ]!.section === field.section ) {
      last.push( field );
    } else {
      list.push( [ field ] );
    }

    return list;
  }, [] );
  // A choice can bring values for other fields, such as the colours of a palette.
  const choose = ( { key, sets }: Field, value: Value | undefined ) => {
    // What was wrong is being put right.
    setErrors( {} );
    Object.entries( { [ key ]: value, ...sets?.[ String( value ) ] } ).forEach(
      ( [ changedKey, changedValue ] ) =>
        void change( changedKey, changedValue )
    );
  };

  const draw = ( field: Field, stacked = false ) => (
    <SettingsField
      key={ field.key }
      field={ field }
      value={ valueOf( field.key ) }
      isSet={ settings.secrets[ field.key ] ?? false }
      error={ errors[ field.key ] }
      stacked={ stacked }
      onChange={ ( value ) => choose( field, value ) }
    />
  );

  // What Pro adds after it, while Pro is not there.
  const locked = ( { key }: Field, stacked = false ) =>
    hasOffers ? lockedFields( key, valueOf( key ), stacked ) : [];

  // Whether it has another value than on a new site.
  const isChanged = ( field: Field ) =>
    ! field.readonly &&
    JSON.stringify( valueOf( field.key ) ) !== JSON.stringify( field.default );
  const preview = applyFilters(
    FILTERS.SETTINGS_PANEL_PREVIEW,
    null,
    group
  ) as ReactNode;
  const parts = sections.map( ( section ) => (
    <SettingsGroup
      key={ section[ 0 ]!.key }
      title={ section[ 0 ]!.section }
      bare={ ! section[ 0 ]!.section && ! preview }
      action={
        preview && section[ 0 ]!.section && section.some( isChanged ) ? (
          <Button
            data-testid={ `wedocs-settings-reset-${ section[ 0 ]!.key }` }
            type="button"
            variant="link"
            size="sm"
            className="h-6 px-0"
            aria-label={ sprintf(
              /* translators: %s: title of a group of options, such as "Fonts". */
              __( 'Reset to the defaults: %s', 'wedocs' ),
              section[ 0 ]!.section
            ) }
            onClick={ () =>
              section.forEach(
                ( field ) => void change( field.key, field.default )
              )
            }
          >
            { __( 'Reset', 'wedocs' ) }
          </Button>
        ) : null
      }
    >
      { section[ 0 ]!.preview ? (
        <TemplateSection
          choice={ draw( section[ 0 ]!, true ) }
          options={ [
            ...locked( section[ 0 ]!, true ),
            ...section.slice( 1 ).map( ( field ) => draw( field, true ) ),
          ] }
          { ...section[ 0 ]!.preview }
        />
      ) : (
        section.flatMap( ( field ) => [
          draw( field, Boolean( preview ) ),
          ...locked( field, Boolean( preview ) ),
        ] )
      ) }
    </SettingsGroup>
  ) );
  // What Pro puts first in the panel.
  const lockedFirst = hasOffers ? lockedFields( group ) : [];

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
      .then( () => {
        // This saves one panel. The changes in the others stay on screen.
        const hasOthers = Object.keys(
          select( settingsStore ).getDraft()
        ).some( ( key ) => ! fields.some( ( field ) => field.key === key ) );

        toast.success(
          hasOthers
            ? sprintf(
                /* translators: %s: name of a settings panel. */
                __(
                  '“%s” is saved. Other panels still have unsaved changes.',
                  'wedocs'
                ),
                title
              )
            : __( 'Settings saved.', 'wedocs' )
        );
      } )
      .catch( ( error: ApiError ) => {
        const { params = {} } = ( error.data ?? {} ) as {
          params?: Record< string, string >;
        };
        // WordPress names the field inside the text when a value is outside its limits.
        const refused = fields.find(
          ( { key } ) => params.values?.includes( `values[${ key }]` )
        );
        const { minimum, maximum } = refused?.schema ?? {};
        const text =
          minimum !== undefined && maximum !== undefined
            ? sprintf(
                /* translators: 1: smallest number, 2: largest number. */
                __( 'Enter a whole number from %1$d to %2$d.', 'wedocs' ),
                minimum,
                maximum
              )
            : refused &&
              params.values!.replace(
                `values[${ refused.key }]`,
                refused.label
              );
        setErrors( refused && text ? { [ refused.key ]: text } : params );
        toast.error( text ?? error.message );
      } )
      .finally( () => setSaving( false ) );
  };

  return (
    <form
      data-testid="wedocs-settings-form"
      ref={ form }
      onSubmit={ submit }
      noValidate
      // The option that was refused gets the focus: with its message above the bar with Save.
      className="[&_[aria-invalid]]:scroll-mb-32"
    >
      <div className="@container px-4 py-5 sm:px-6">
        { preview ? (
          // Beside each other where the panel has the room, whatever is around it.
          // A drawn preview has a size of its own, and the options take what is left. A page can use all the room there is.
          <div className="grid items-start gap-6 @2xl:grid-cols-[minmax(17rem,1fr)_minmax(0,27rem)] @2xl:has-[iframe]:grid-cols-[19rem_minmax(0,1fr)]">
            <div className="@container/options flex min-w-0 flex-col gap-5">
              { parts }
            </div>
            <div className="min-w-0 @2xl:sticky @2xl:top-0">{ preview }</div>
          </div>
        ) : (
          <div className="flex flex-col gap-5">
            { lockedFirst.length ? (
              <SettingsGroup bare>{ lockedFirst }</SettingsGroup>
            ) : null }
            { parts }
          </div>
        ) }
      </div>
      { /* Down to the edge, over the padding of PageBody. */ }
      <div className="sticky -bottom-5 flex items-center justify-end gap-3 rounded-b-xl border-t border-border bg-card px-4 py-4 sm:px-6 lg:rounded-es-none">
        { dirty ? (
          <Button
            data-testid="wedocs-settings-discard"
            type="button"
            variant="outline"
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
        <Button
          data-testid="wedocs-settings-save"
          type="submit"
          disabled={ ! dirty || saving }
        >
          { saving
            ? __( 'Saving…', 'wedocs' )
            : __( 'Save changes', 'wedocs' ) }
        </Button>
      </div>
    </form>
  );
}
