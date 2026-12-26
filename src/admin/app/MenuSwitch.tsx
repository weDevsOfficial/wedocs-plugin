/** The switch in the navigation between weDocs' own menu and the WordPress one. */

import { ToggleGroup, ToggleGroupItem } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { PanelLeft, PanelTop } from 'lucide-react';
import type { JSX } from 'react';

import type { MenuMode } from './useMenuMode';

const MODES = [
  [ 'wedocs', __( 'weDocs menu', 'wedocs' ), PanelTop ],
  [ 'wordpress', __( 'WordPress menu', 'wedocs' ), PanelLeft ],
] as const;

export interface MenuSwitchProps {
  readonly mode: MenuMode;
  readonly onChange: ( mode: MenuMode ) => void;
}

export function MenuSwitch( { mode, onChange }: MenuSwitchProps ): JSX.Element {
  return (
    <ToggleGroup
      aria-label={ __( 'Menu', 'wedocs' ) }
      orientation={ mode === 'wordpress' ? 'vertical' : 'horizontal' }
      value={ [ mode ] }
      // Pressing the open one again would leave none.
      onValueChange={ ( [ next ] ) => next && onChange( next as MenuMode ) }
      spacing={ 1 }
      // Under 783px there is no WordPress menu to switch to.
      className="shrink-0 rounded-md bg-sidebar-accent p-1 max-[782px]:hidden"
    >
      { MODES.map( ( [ value, name, Icon ] ) => (
        <ToggleGroupItem
          key={ value }
          value={ value }
          aria-label={ name }
          title={ name }
          data-testid={ `wedocs-admin-menu-${ value }` }
          className="size-8 min-w-0 rounded-sm p-0 text-sidebar-foreground hover:bg-white/10 hover:text-white focus-visible:ring-sidebar-ring aria-pressed:bg-white/15 aria-pressed:text-white"
        >
          <Icon aria-hidden="true" className="size-4 rtl:-scale-x-100" />
        </ToggleGroupItem>
      ) ) }
    </ToggleGroup>
  );
}
