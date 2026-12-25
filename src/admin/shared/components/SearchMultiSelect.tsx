/**
 * Several of a long list: what is picked stands in the field, and a search with
 * boxes to tick opens below it. For a few fixed choices, checkboxes stay the
 * right ones.
 */

import { SmartMultiSelect } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { useLayoutEffect, useRef } from 'react';
import type { JSX } from 'react';

import { LIST } from './SearchSelect';
import type { SearchOption } from './SearchSelect';

// Boxes to tick, not the circles that mean one of all. A search that finds
// nothing is no error.
const TICKS =
  '[&_[role=option]>.border]:rounded-[4px] [&_.text-destructive]:text-muted-foreground';

interface SearchMultiSelectProps {
  /** Name for tests. */
  readonly testId: string;
  readonly label: string;
  /** Ids of what describes it. */
  readonly describedBy?: string;
  /** With `onSearch`, what the last search found and, without words, what is picked. */
  readonly options: readonly SearchOption[];
  readonly value: readonly string[];
  readonly onChange: ( value: string[] ) => void;
  /** Called with '' on closing. Left out, the search looks through the options. */
  readonly onSearch?: ( search: string ) => void;
  /** What to say instead of the options, when a search failed or found nothing. */
  readonly message?: string;
  readonly placeholder?: string;
  readonly invalid?: boolean;
  readonly disabled?: boolean;
}

const isField = ( target: EventTarget ): target is HTMLElement =>
  target instanceof HTMLElement &&
  target.dataset.slot === 'smart-multi-select-trigger';

export function SearchMultiSelect( {
  testId,
  label,
  describedBy,
  options,
  value,
  onChange,
  onSearch,
  message = '',
  placeholder = __( 'Choose some', 'wedocs' ),
  invalid = false,
  disabled = false,
}: SearchMultiSelectProps ): JSX.Element {
  const box = useRef< HTMLDivElement >( null );
  // What is picked keeps its name while a search shows others.
  const names = useRef( new Map< string, string >() );
  options.forEach( ( option ) =>
    names.current.set( option.value, option.label )
  );

  // shortcut: SmartMultiSelect passes no attributes on, so they are set on its field. Drop it when plugin-ui does.
  useLayoutEffect( () => {
    const field = box.current!.querySelector(
      '[data-slot="smart-multi-select-trigger"]'
    )!;

    field.setAttribute( 'data-testid', testId );
    // The label alone would hide from a screen reader what is picked.
    field.setAttribute(
      'aria-label',
      [ label, ...value.map( ( id ) => names.current.get( id ) ?? id ) ].join(
        ', '
      )
    );
    field.setAttribute( 'aria-disabled', String( disabled ) );

    if ( describedBy ) {
      field.setAttribute( 'aria-describedby', describedBy );
    }
  } );

  return (
    // Its field is a div, which no key opens. What comes from the list has another target.
    // eslint-disable-next-line jsx-a11y/no-static-element-interactions -- the field in it is the control.
    <div
      ref={ box }
      className="min-w-0"
      // Without options the list goes to its button "Clear", and Enter would take out all.
      onKeyDownCapture={ ( event ) => {
        if ( message && event.key === 'Enter' && ! isField( event.target ) ) {
          event.preventDefault();
          event.stopPropagation();
        }
      } }
      onKeyDown={ ( event ) => {
        if (
          isField( event.target ) &&
          [ 'Enter', ' ', 'ArrowDown' ].includes( event.key )
        ) {
          event.preventDefault();
          event.target.click();
        }
      } }
    >
      <SmartMultiSelect
        options={ options.map( ( { value: id, label: name } ) => ( {
          value: id,
          label: name,
        } ) ) }
        value={ [ ...value ] }
        onValueChange={ onChange }
        async={ Boolean( onSearch ) }
        onSearch={ onSearch }
        clearSearchOnClose
        error={ message ? new Error( message ) : null }
        hideSelectAll
        // All of them: the button of its "+2" would take those two out.
        maxCount={ 1000 }
        placeholder={ placeholder }
        searchPlaceholder={ __( 'Search…', 'wedocs' ) }
        clearText={ __( 'Clear', 'wedocs' ) }
        closeText={ __( 'Close', 'wedocs' ) }
        invalid={ invalid }
        disabled={ disabled }
        className="min-h-11 rounded-xl px-2.5 py-1.5 [&_[data-slot=badge]]:h-7 [&_[data-slot=badge]]:max-w-full [&_[data-slot=badge]]:text-[13px]"
        contentClassName={ `${ LIST } ${ TICKS }` }
      />
    </div>
  );
}
