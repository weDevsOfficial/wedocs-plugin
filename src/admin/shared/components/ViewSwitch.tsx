/** The pill that says how a screen draws its columns: as a board, a list or cards. */

import { ToggleGroup, ToggleGroupItem } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import type { JSX } from 'react';

import { HEADER_PILL } from './HeaderMenu';

export type View = 'board' | 'list' | 'cards';

const VIEWS: readonly ( readonly [ View, string ] )[] = [
  [ 'cards', __( 'Cards', 'wedocs' ) ],
  [ 'list', __( 'List', 'wedocs' ) ],
  [ 'board', __( 'Board', 'wedocs' ) ],
];

/**
 * The view of a screen. The browser remembers what was chosen last.
 * @param screen
 * @param first  The one it opens with before anybody chose.
 */
export function useView(
  screen: string,
  first: View
): [ View, ( view: View ) => void ] {
  const key = `wedocs-view-${ screen }`;
  const [ view, setView ] = useState< View >( () => {
    try {
      const stored = window.localStorage.getItem( key );
      return VIEWS.find( ( [ value ] ) => value === stored )?.[ 0 ] ?? first;
    } catch {
      // A browser that stores nothing.
      return first;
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
      className={ `${ HEADER_PILL } shrink-0 px-1 hover:bg-card` }
    >
      { VIEWS.map( ( [ value, name ] ) => (
        <ToggleGroupItem
          data-testid={ `wedocs-view-${ value }` }
          key={ value }
          value={ value }
          className="h-7.5 rounded-sm px-3 text-sm text-muted-foreground aria-pressed:bg-accent aria-pressed:text-accent-foreground"
        >
          { name }
        </ToggleGroupItem>
      ) ) }
    </ToggleGroup>
  );
}
