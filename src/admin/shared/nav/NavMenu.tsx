/**
 * A list of navigation groups drawn with plugin-ui's sidebar parts: the app
 * navigation and the Settings panel list are both one of these. A group with a
 * label folds; it is a native `<details>`, which brings the keyboard and the
 * open state with it.
 *
 * Every entry is a real link, so it opens in a new tab, takes keyboard focus
 * and says `aria-current` on the open screen.
 */

import {
  SidebarGroup,
  SidebarGroupContent,
  SidebarGroupLabel,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@wedevs/plugin-ui';
import { ChevronUp } from 'lucide-react';
import type { JSX } from 'react';
import { Link, useLocation } from 'react-router-dom';

import { ProBadge } from '@/shared/components/ProBadge';
import { useBoot } from '@/shared/hooks/useBoot';

import { isNavItemActive } from './index';
import type { NavGroup } from './index';

/** The outline icons of the entries, in turn, so an add-on's entry gets one too. */
const ICON_COLOURS = [
  'text-orange-400',
  'text-violet-400',
  'text-pink-400',
  'text-green-500',
  'text-red-400',
] as const;

interface NavMenuProps {
  /** Names the landmark, for example "weDocs" or "Settings". */
  readonly label: string;
  readonly groups: readonly NavGroup[];
  /** The entry that is lit when no entry matches the route. */
  readonly fallbackId?: string;
  readonly onNavigate?: () => void;
}

export function NavMenu( {
  label,
  groups,
  fallbackId,
  onNavigate,
}: NavMenuProps ): JSX.Element {
  const { pathname } = useLocation();
  const { isPro } = useBoot();
  const items = groups.flatMap( ( group ) => group.items );
  const activeId =
    items.find( ( item ) => isNavItemActive( item, pathname ) )?.id ??
    fallbackId;

  const entries = ( group: NavGroup ): JSX.Element => (
    <SidebarGroupContent>
      <SidebarMenu className="gap-0.5">
        { group.items.map(
          ( { id, label: text, path, icon: Icon, pro }, index ) => (
            <SidebarMenuItem key={ id }>
              <SidebarMenuButton
                isActive={ id === activeId }
                className={ `min-h-9.5 gap-2.5 rounded-sm text-[15px] data-active:bg-sidebar-accent data-active:font-normal data-active:text-sidebar-accent-foreground ${
                  group.label ? 'py-1 ps-1' : 'px-3.5'
                }` }
                render={
                  <Link
                    to={ path }
                    title={ text }
                    aria-current={ id === activeId ? 'page' : undefined }
                    onClick={ onNavigate }
                  />
                }
              >
                { Icon ? (
                  // Under a label the icons sit in tiles, as a second level.
                  <span
                    aria-hidden="true"
                    className={ `${
                      ICON_COLOURS[ index % ICON_COLOURS.length ]
                    } ${
                      group.label
                        ? 'flex size-7.5 shrink-0 items-center justify-center rounded-sm bg-sidebar-accent'
                        : 'shrink-0'
                    }` }
                  >
                    <Icon />
                  </span>
                ) : null }
                <span className="min-w-0 flex-1 truncate">{ text }</span>
                { pro && ! isPro ? <ProBadge /> : null }
              </SidebarMenuButton>
            </SidebarMenuItem>
          )
        ) }
      </SidebarMenu>
    </SidebarGroupContent>
  );

  return (
    <nav aria-label={ label }>
      { groups.map( ( group, index ) => (
        <SidebarGroup
          key={ group.id }
          className={ `p-0 ${
            index ? 'mt-7 border-t border-sidebar-border pt-6' : ''
          }` }
        >
          { group.label ? (
            <details open className="group/fold">
              <SidebarGroupLabel
                className="mb-1.5 h-9 cursor-pointer gap-2.5 text-[15px] font-normal tracking-wide text-sidebar-foreground uppercase"
                render={ <summary /> }
              >
                <ChevronUp
                  aria-hidden="true"
                  className="transition-transform group-not-open/fold:rotate-180"
                />
                { group.label }
              </SidebarGroupLabel>
              { entries( group ) }
            </details>
          ) : (
            entries( group )
          ) }
        </SidebarGroup>
      ) ) }
    </nav>
  );
}
