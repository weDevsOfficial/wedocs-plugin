/** The pill that says how a screen draws its columns: as a board, a list or cards. */

import { ToggleGroup, ToggleGroupItem } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import type { JSX } from 'react';

import { HEADER_PILL } from './HeaderMenu';

export type View = 'board' | 'list' | 'cards';

const VIEWS: readonly ( readonly [ View, string ] )[] = [
  [ 'board', __( 'Board', 'wedocs' ) ],
  [ 'list', __( 'List', 'wedocs' ) ],
  [ 'cards', __( 'Cards', 'wedocs' ) ],
];

/**
 * The view of a screen. The browser remembers what was chosen last.
 * @param screen
 */
export function useView( screen: string ): [ View, ( view: View ) => void ] {
  const key = `wedocs-view-${ screen }`;
  const [ view, setView ] = useState< View >( () => {
    try {
      const stored = window.localStorage.getItem( key );
      return VIEWS.find( ( [ value ] ) => value === stored )?.[ 0 ] ?? 'board';
    } catch {
      // A browser that stores nothing.
      return 'board';
    }
  } );

  return [
    view,
    ( next ) => {
      setView( next );
      try {
        window.localStorage.setItem( key, next );
      } catch {}
    },
  ];
}

interface ViewSwitchProps {
  readonly view: View;
  readonly onChange: ( view: View ) => void;
}

export function ViewSwitch( { view, onChange }: ViewSwitchProps ): JSX.Element {
  return (
    <ToggleGroup
      aria-label={ __( 'View', 'wedocs' ) }
      value={ [ view ] }
      // Pressing the open view again would leave none.
      onValueChange={ ( [ next ] ) => next && onChange( next as View ) }
      spacing={ 1 }
      className={ `${ HEADER_PILL } shrink-0 px-1.5 hover:bg-muted` }
    >
      { VIEWS.map( ( [ value, name ] ) => (
        <ToggleGroupItem
          data-testid={ `wedocs-view-${ value }` }
          key={ value }
          value={ value }
          className="h-9 rounded-sm px-3.5 text-[15px] text-muted-foreground aria-pressed:bg-card aria-pressed:text-foreground aria-pressed:shadow-card"
        >
          { name }
        </ToggleGroupItem>
      ) ) }
    </ToggleGroup>
  );
}
