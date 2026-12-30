/** The controls of a settings panel that work with a list: several choices, an order, or pages and docs. */

import { Button, Checkbox } from '@wedevs/plugin-ui';
import { useDispatch } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowDown, ArrowUp, Lock } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { JSX } from 'react';

import { moved, SortableList } from '@/shared/board/SortableList';
import { SearchMultiSelect } from '@/shared/components/SearchMultiSelect';
import { SEARCH_FROM } from '@/shared/components/SearchSelect';
import { settingsStore } from '@/stores/settings';
import type { Post } from '@/stores/settings';

import { Group } from './RichControls';
import type { ControlProps } from './SettingsField';

export function ChoicesControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  const picked = ( value ?? [] ) as readonly string[];

  // The roles of a site with many plugins.
  if ( field.choices.length > SEARCH_FROM ) {
    return (
      <Group aria={ aria }>
        <SearchMultiSelect
          testId={ `${ aria[ 'data-testid' ] }-search` }
          label={ field.label }
          options={ field.choices }
          value={ picked }
          onChange={ ( next ) => {
            const kept = picked.filter(
              ( one ) => field.fixed?.includes( one ) && ! next.includes( one )
            );
            onChange( [ ...kept, ...next ] );
          } }
          invalid={ aria[ 'aria-invalid' ] }
          disabled={ aria.disabled }
        />
      </Group>
    );
  }

  return (
    <Group aria={ aria }>
      <div className="flex flex-wrap gap-2">
        { field.choices.map( ( choice ) => {
          const id = `${ aria.id }-${ choice.value }`;
          const isFixed = field.fixed?.includes( choice.value );

          return (
            <label
              key={ choice.value }
              htmlFor={ id }
              className={ `inline-flex min-h-9 items-center gap-2 rounded-md border border-border px-3 text-sm text-foreground has-data-checked:border-primary/40 has-data-checked:bg-accent ${
                aria.disabled || isFixed ? '' : 'cursor-pointer hover:bg-muted'
              }` }
            >
              <Checkbox
                data-testid={ `${ aria[ 'data-testid' ] }-${ choice.value }` }
                id={ id }
                checked={ picked.includes( choice.value ) }
                disabled={ aria.disabled || isFixed }
                onCheckedChange={ ( checked ) =>
                  onChange(
                    checked
                      ? [ ...picked, choice.value ]
                      : picked.filter( ( other ) => other !== choice.value )
                  )
                }
              />
              { choice.label }
              { isFixed ? (
                <span title={ __( 'Always included', 'wedocs' ) }>
                  <Lock
                    aria-hidden="true"
                    className="size-3.5 text-muted-foreground"
                  />
                  <span className="sr-only">
                    { __( 'Always included', 'wedocs' ) }
                  </span>
                </span>
              ) : null }
            </label>
          );
        } ) }
      </div>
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

  const items = order.flatMap( ( key ) => {
    const place = field.choices.findIndex( ( { value: one } ) => one === key );
    const choice = field.choices[ place ];

    return choice ? [ { id: place + 1, key, title: choice.label } ] : [];
  } );
  // What does not show stays where it is, and the others take their places in turn.
  const sort = ( sorted: readonly { readonly key: string }[] ) => {
    const next = [ ...sorted ];

    onChange(
      order.map( ( key ) =>
        items.some( ( item ) => item.key === key ) ? next.shift()!.key : key
      )
    );
  };
  const swap = ( from: number, to: number ) => sort( moved( items, from, to ) );

  if ( ! items.length ) {
    return (
      <Group aria={ aria }>
        <p className="text-sm leading-6 text-muted-foreground">
          { __( 'Nothing is switched on yet.', 'wedocs' ) }
        </p>
      </Group>
    );
  }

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
                disabled={ aria.disabled || index === items.length - 1 }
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
  // The titles seen so far: what is picked keeps its name while a search shows others.
  const titles = useRef( new Map< string, string >() );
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

  const others = search
    ? []
    : picked.filter(
        ( { id } ) => ! found?.some( ( post ) => post.id === id )
      );
  const offered = [ ...others, ...( found ?? [] ) ];
  [ ...picked, ...offered ].forEach( ( { id, title } ) =>
    titles.current.set( String( id ), title )
  );

  const nothing = found
    ? __( 'Nothing found.', 'wedocs' )
    : __( 'Searching…', 'wedocs' );
  const message = offered.length ? '' : nothing;

  return (
    <Group aria={ aria }>
      <SearchMultiSelect
        testId={ `${ aria[ 'data-testid' ] }-search` }
        label={
          /* translators: %s: name of an option, such as "Hide from Pages". */
          sprintf( __( 'Search and add: %s', 'wedocs' ), field.label )
        }
        options={ offered.map( ( post ) => ( {
          value: String( post.id ),
          label: titleOf( post ),
        } ) ) }
        value={ picked.map( ( { id } ) => String( id ) ) }
        onChange={ ( ids ) =>
          onChange(
            ids.map( ( id ) => ( {
              id: Number( id ),
              title: titles.current.get( id ) ?? '',
            } ) )
          )
        }
        onSearch={ setSearch }
        message={
          failed
            ? __( 'The search failed. Please try again.', 'wedocs' )
            : message
        }
        placeholder={ __( 'Search to add…', 'wedocs' ) }
        invalid={ aria[ 'aria-invalid' ] }
        disabled={ aria.disabled }
      />
    </Group>
  );
}
