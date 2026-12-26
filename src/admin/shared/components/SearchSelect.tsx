/**
 * A select with a search in it, for a list that can get long. For a few fixed
 * choices the plain Select stays the right one.
 */

import { SmartSelect } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { useLayoutEffect, useRef } from 'react';
import type { JSX } from 'react';

export interface SearchOption {
  readonly value: string;
  readonly label: string;
  readonly disabled?: boolean;
}

/** From this many choices on, looking through them takes longer than typing. */
export const SEARCH_FROM = 10;

// As wide as its button, low enough to open below a dialog's field in a low
// window, and the search without the box that WordPress draws around a field.
export const LIST = `min-w-(--anchor-width) rounded-xl
  [&_[data-slot=command]]:rounded-xl
  [&_[data-slot=command-list]]:max-h-[min(300px,calc(50vh-6rem))]
  [&_[data-slot=command-input-wrapper]]:h-11
  [&_[data-slot=command-input]]:border-0! [&_[data-slot=command-input]]:px-0! [&_[data-slot=command-input]]:shadow-none!`;

interface SearchSelectProps {
  /** Attributes of the button. Its `id` is the one the label names. */
  readonly aria: {
    readonly id: string;
    readonly 'data-testid': string;
    /** Where no label names it. */
    readonly 'aria-label'?: string;
    readonly 'aria-describedby'?: string;
    readonly 'aria-invalid'?: true;
    readonly disabled?: boolean;
  };
  /** With `onSearch`, what the last search found. */
  readonly options: readonly SearchOption[];
  readonly value: string;
  readonly onChange: ( value: string ) => void;
  /** Name of the value, for when it is not among the options. */
  readonly chosen?: string;
  /** Called with '' on opening. Left out, the search looks through the options. */
  readonly onSearch?: ( search: string ) => void;
  /** What to say when a search finds nothing. */
  readonly nothing?: string;
  /** Shown while none is chosen. */
  readonly placeholder?: string;
  /** Its look, where it is not a field of a form. */
  readonly className?: string;
}

export function SearchSelect( {
  aria: { disabled, 'aria-invalid': invalid, ...attributes },
  options,
  value,
  onChange,
  chosen,
  onSearch,
  nothing = __( 'Nothing found.', 'wedocs' ),
  placeholder = __( 'Choose one', 'wedocs' ),
  className = 'h-11 rounded-xl px-3.5 text-sm',
}: SearchSelectProps ): JSX.Element {
  const box = useRef< HTMLDivElement >( null );
  const { id } = attributes;
  const isOption = options.some( ( option ) => option.value === value );

  // shortcut: SmartSelect passes no attributes on, so they are set on its button. Drop it when plugin-ui does.
  useLayoutEffect( () => {
    const button = box.current!.querySelector< HTMLButtonElement >(
      '[data-slot="smart-select-trigger"]'
    )!;
    const shown = button.querySelector( ':scope > span' )!;

    Object.entries( attributes ).forEach(
      ( [ name, text ] ) => text && button.setAttribute( name, text )
    );

    // Its label alone would hide from a screen reader what is chosen.
    const [ label ] = button.labels;
    shown.id = `${ id }-chosen`;

    if ( label ) {
      label.id ||= `${ id }-name`;
      button.setAttribute( 'aria-labelledby', `${ label.id } ${ shown.id }` );
    }
  } );

  return (
    // eslint-disable-next-line jsx-a11y/no-static-element-interactions, jsx-a11y/click-events-have-key-events -- it hears its button, which has both.
    <div
      ref={ box }
      className="min-w-0"
      onClick={ ( { target } ) => {
        // Not a click in the list: React hands those on, too.
        if ( box.current!.contains( target as Node ) ) {
          onSearch?.( '' );
        }
      } }
    >
      <SmartSelect
        options={ [ ...options ] }
        // One that is not among the options would show as its id.
        value={ isOption ? value : '' }
        // Pressing the chosen one again would leave none.
        onValueChange={ ( next ) => next && onChange( next ) }
        onSearch={ onSearch }
        placeholder={ ( ! isOption && chosen ) || placeholder }
        searchPlaceholder={ __( 'Search…', 'wedocs' ) }
        emptyMessage={ nothing }
        idleMessage={ nothing }
        disabled={ disabled }
        invalid={ invalid }
        contentClassName={ LIST }
        className={ `min-w-0 ${ className } ${
          ! isOption && chosen ? '[&>span]:text-foreground' : ''
        }` }
      />
    </div>
  );
}
