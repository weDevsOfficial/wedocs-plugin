/** The controls of a settings panel that work with a colour or an image, and the frame of every group of controls. */

import { Button, Input, Thumbnail } from '@wedevs/plugin-ui';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import type { JSX, ReactNode } from 'react';

import type { ControlProps } from './SettingsField';
import { INPUT } from './SimpleControls';

// Focusable, so the form can move to it when the server refuses the value.
export function Group( {
  aria: { id, disabled, 'aria-invalid': invalid, ...aria },
  children,
}: Pick< ControlProps, 'aria' > & {
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <div
      { ...aria }
      id={ id }
      role="group"
      tabIndex={ -1 }
      aria-labelledby={ `${ id }-label` }
      aria-disabled={ disabled || undefined }
      data-invalid={ invalid }
      className="flex flex-col gap-2.5 rounded-xl outline-none data-invalid:ring-2 data-invalid:ring-destructive/40 data-invalid:ring-offset-4"
    >
      { children }
    </div>
  );
}

export const ROW =
  'flex min-h-11 items-center gap-2 rounded-xl border border-border py-1 pe-1.5 ps-3.5 text-sm';

// plugin-ui does not export its colour picker, so this is the browser's own.
function Swatch( {
  testId,
  color,
  name,
  disabled,
  onChange,
}: {
  readonly testId: string;
  readonly color: string;
  readonly name: string;
  readonly disabled: boolean;
  readonly onChange: ( color: string ) => void;
} ): JSX.Element {
  const alpha = color.slice( 7 );

  return (
    <input
      data-testid={ testId }
      type="color"
      className="h-9 w-12 shrink-0 cursor-pointer rounded-lg border border-border bg-transparent p-1 disabled:cursor-not-allowed disabled:opacity-50"
      disabled={ disabled }
      aria-label={
        /* translators: %s: name of an option or a category, such as "Banner shade". */
        sprintf( __( 'Pick a colour: %s', 'wedocs' ), name )
      }
      // It knows the long form without transparency only. See-through looks like the page behind it.
      value={
        /^#[0-9a-f]{6}(?!00$)/i.test( color ) ? color.slice( 0, 7 ) : '#ffffff'
      }
      // How see-through the colour is stays, unless nobody would see the new one.
      onChange={ ( { target } ) =>
        onChange( target.value + ( alpha === '00' ? '' : alpha ) )
      }
    />
  );
}

export function ColorControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  const color = String( value ?? '' );

  return (
    <div className="flex items-center gap-2">
      <Input
        { ...aria }
        type="text"
        spellCheck={ false }
        className={ `${ INPUT } font-mono` }
        dir="ltr"
        maxLength={ field.schema.maxLength }
        value={ color }
        onChange={ ( event ) => onChange( event.target.value.trim() ) }
      />
      <Swatch
        testId={ `${ aria[ 'data-testid' ] }-pick` }
        color={ color }
        name={ field.label }
        disabled={ aria.disabled }
        onChange={ onChange }
      />
    </div>
  );
}

export function ColorsControl( {
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  // An empty one arrives as an empty list.
  const colors = Object.entries( ( value ?? {} ) as Record< string, string > );

  return (
    <Group aria={ aria }>
      { colors.map( ( [ name, color ], index ) => (
        <div key={ name } className={ ROW }>
          <span className="min-w-0 flex-1 break-words">
            { decodeEntities( name ) }
          </span>
          <Swatch
            testId={ `${ aria[ 'data-testid' ] }-${ index }-pick` }
            color={ color }
            name={ decodeEntities( name ) }
            disabled={ aria.disabled }
            onChange={ ( next ) =>
              onChange( { ...Object.fromEntries( colors ), [ name ]: next } )
            }
          />
        </div>
      ) ) }
      { colors.length ? null : (
        <p className="text-sm text-muted-foreground">
          { __( 'There are none yet.', 'wedocs' ) }
        </p>
      ) }
    </Group>
  );
}

export function ImageControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  const url = String( value ?? '' );
  const { media } = window.wp ?? {};

  const pick = () => {
    const frame = media!( {
      title: field.label,
      library: { type: 'image' },
      multiple: false,
    } );
    frame.on( 'select', () =>
      onChange( frame.state().get( 'selection' ).first().toJSON().url )
    );
    frame.open();
  };

  return (
    <div className="flex flex-col gap-2.5">
      <Input
        { ...aria }
        type="url"
        dir="ltr"
        className={ INPUT }
        maxLength={ field.schema.maxLength }
        placeholder="https://"
        value={ url }
        onChange={ ( event ) => onChange( event.target.value ) }
      />
      <div className="flex items-center gap-2">
        { url ? <Thumbnail src={ url } size="lg" key={ url } /> : null }
        { media ? (
          <Button
            data-testid={ `${ aria[ 'data-testid' ] }-choose` }
            type="button"
            variant="outline"
            disabled={ aria.disabled }
            onClick={ pick }
          >
            { __( 'Choose image', 'wedocs' ) }
          </Button>
        ) : null }
        { url ? (
          <Button
            data-testid={ `${ aria[ 'data-testid' ] }-remove` }
            type="button"
            variant="ghost"
            disabled={ aria.disabled }
            onClick={ () => onChange( '' ) }
          >
            { __( 'Remove', 'wedocs' ) }
          </Button>
        ) : null }
      </div>
    </div>
  );
}
