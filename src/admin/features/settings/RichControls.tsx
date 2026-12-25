/** The controls of a settings panel that work with a colour, an image or a list. */

import {
  Button,
  Checkbox,
  Combobox,
  ComboboxContent,
  ComboboxEmpty,
  ComboboxInput,
  ComboboxItem,
  ComboboxList,
  Input,
  Thumbnail,
} from '@wedevs/plugin-ui';
import { useDispatch } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowDown, ArrowUp, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { JSX, ReactNode } from 'react';

import { moved, SortableList } from '@/shared/board/SortableList';
import { settingsStore } from '@/stores/settings';
import type { Post } from '@/stores/settings';

import { INPUT } from './SettingsField';
import type { ControlProps } from './SettingsField';

// Focusable, so the form can move to it when the server refuses the value.
function Group( {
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

const ROW =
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

export function ChoicesControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  const picked = ( value ?? [] ) as readonly string[];

  return (
    <Group aria={ aria }>
      { field.choices.map( ( choice ) => {
        const id = `${ aria.id }-${ choice.value }`;

        return (
          <div key={ choice.value } className="flex items-center gap-2.5">
            <Checkbox
              data-testid={ `${ aria[ 'data-testid' ] }-${ choice.value }` }
              id={ id }
              checked={ picked.includes( choice.value ) }
              disabled={
                aria.disabled || field.fixed?.includes( choice.value )
              }
              onCheckedChange={ ( checked ) =>
                onChange(
                  checked
                    ? [ ...picked, choice.value ]
                    : picked.filter( ( other ) => other !== choice.value )
                )
              }
            />
            <label htmlFor={ id } className="text-sm text-foreground">
              { choice.label }
            </label>
          </div>
        );
      } ) }
    </Group>
  );
}

export function OrderControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  const order = ( value ?? [] ) as readonly string[];

  const items = order.map( ( key ) => {
    const place = field.choices.findIndex( ( { value: one } ) => one === key );

    return { id: place + 1, key, title: field.choices[ place ]?.label ?? key };
  } );
  const sort = ( sorted: readonly { readonly key: string }[] ) =>
    onChange( sorted.map( ( { key } ) => key ) );
  const swap = ( from: number, to: number ) => sort( moved( items, from, to ) );

  return (
    <Group aria={ aria }>
      <div className="rounded-xl border border-border">
        <SortableList
          items={ items }
          onSort={ aria.disabled ? undefined : sort }
        >
          { ( { key, title: label }, index ) => (
            <>
              <span className="min-w-0 flex-1 py-1 text-sm">{ label }</span>
              <Button
                data-testid={ `${ aria[ 'data-testid' ] }-${ key }-up` }
                type="button"
                variant="ghost"
                size="icon-sm"
                aria-label={
                  /* translators: %s: name of the entry that moves. */
                  sprintf( __( 'Move %s up', 'wedocs' ), label )
                }
                disabled={ aria.disabled || index === 0 }
                focusableWhenDisabled
                onClick={ () => swap( index, index - 1 ) }
              >
                <ArrowUp aria-hidden="true" />
              </Button>
              <Button
                data-testid={ `${ aria[ 'data-testid' ] }-${ key }-down` }
                type="button"
                variant="ghost"
                size="icon-sm"
                aria-label={
                  /* translators: %s: name of the entry that moves. */
                  sprintf( __( 'Move %s down', 'wedocs' ), label )
                }
                disabled={ aria.disabled || index === order.length - 1 }
                focusableWhenDisabled
                onClick={ () => swap( index, index + 1 ) }
              >
                <ArrowDown aria-hidden="true" />
              </Button>
            </>
          ) }
        </SortableList>
      </div>
    </Group>
  );
}

const titleOf = ( { id, title }: Post ): string =>
  decodeEntities( title ) || `#${ id }`;

export function PostsControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  const picked = ( value ?? [] ) as readonly Post[];
  const [ search, setSearch ] = useState( '' );
  const [ found, setFound ] = useState< readonly Post[] >();
  const [ failed, setFailed ] = useState( false );
  const { findPosts } = useDispatch( settingsStore );
  const { source = '' } = field;

  useEffect( () => {
    let current = true;
    const timer = setTimeout( () => {
      findPosts( source, search.trim() )
        .then( ( posts ) => {
          if ( current ) {
            setFound( posts );
            setFailed( false );
          }
        } )
        .catch( () => current && setFailed( true ) );
    }, 250 );

    // An answer that comes after the next letter is an old one.
    return () => {
      current = false;
      clearTimeout( timer );
    };
  }, [ findPosts, source, search ] );

  const offered = ( found ?? [] ).filter(
    ( { id } ) => ! picked.some( ( post ) => post.id === id )
  );
  const nothing = found
    ? __( 'Nothing found.', 'wedocs' )
    : __( 'Searching…', 'wedocs' );

  return (
    <Group aria={ aria }>
      { picked.map( ( post ) => (
        <div key={ post.id } className={ ROW }>
          <span className="min-w-0 flex-1 break-words">
            { titleOf( post ) }
          </span>
          <Button
            data-testid={ `${ aria[ 'data-testid' ] }-${ post.id }-remove` }
            type="button"
            variant="ghost"
            size="icon"
            disabled={ aria.disabled }
            aria-label={
              /* translators: %s: title of a page or an article. */
              sprintf( __( 'Take out %s', 'wedocs' ), titleOf( post ) )
            }
            onClick={ () =>
              onChange( picked.filter( ( { id } ) => id !== post.id ) )
            }
          >
            <X aria-hidden="true" />
          </Button>
        </div>
      ) ) }
      <Combobox
        items={ offered }
        // The server has searched already.
        filter={ null }
        value={ null }
        itemToStringLabel={ titleOf }
        inputValue={ search }
        onInputValueChange={ setSearch }
        onValueChange={ ( post: Post | null ) => {
          if ( post ) {
            onChange( [ ...picked, { id: post.id, title: post.title } ] );
            setSearch( '' );
          }
        } }
        disabled={ aria.disabled }
      >
        <ComboboxInput
          data-testid={ `${ aria[ 'data-testid' ] }-search` }
          className="h-11 rounded-xl px-3"
          // Its arrow has no name, and a search field needs none.
          showTrigger={ false }
          disabled={ aria.disabled }
          aria-label={
            /* translators: %s: name of an option, such as "Hide from Pages". */
            sprintf( __( 'Search and add: %s', 'wedocs' ), field.label )
          }
          placeholder={ __( 'Search to add…', 'wedocs' ) }
        />
        <ComboboxContent>
          <ComboboxEmpty>
            { failed
              ? __( 'The search failed. Please try again.', 'wedocs' )
              : nothing }
          </ComboboxEmpty>
          <ComboboxList>
            { ( post: Post ) => (
              <ComboboxItem key={ post.id } value={ post }>
                { titleOf( post ) }
              </ComboboxItem>
            ) }
          </ComboboxList>
        </ComboboxContent>
      </Combobox>
    </Group>
  );
}
