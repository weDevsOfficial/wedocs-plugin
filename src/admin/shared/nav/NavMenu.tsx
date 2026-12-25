/**
 * A list of navigation groups drawn with plugin-ui's sidebar parts: the app
 * sidebar and the Settings panel list are both one of these.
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
import type { JSX } from 'react';
import { Link, useLocation } from 'react-router-dom';

import { ProBadge } from '@/shared/components/ProBadge';
import { useBoot } from '@/shared/hooks/useBoot';

import { isNavItemActive } from './index';
import type { NavGroup } from './index';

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

  return (
    <nav aria-label={ label }>
      { groups.map( ( group ) => (
        // Folded to icons, the sidebar is 3rem wide: less padding keeps the icons centred.
        <SidebarGroup
          key={ group.id }
          className="group-data-[collapsible=icon]:px-2"
        >
          { group.label ? (
            <SidebarGroupLabel>{ group.label }</SidebarGroupLabel>
          ) : null }
          <SidebarGroupContent>
            <SidebarMenu>
              { group.items.map(
                ( { id, label: text, path, icon: Icon, pro } ) => (
                  <SidebarMenuItem key={ id }>
                    <SidebarMenuButton
                      isActive={ id === activeId }
                      render={
                        <Link
                          to={ path }
                          title={ text }
                          aria-current={ id === activeId ? 'page' : undefined }
                          onClick={ onNavigate }
                        />
                      }
                    >
                      { Icon ? <Icon aria-hidden="true" /> : null }
                      <span className="min-w-0 flex-1 truncate">{ text }</span>
                      { pro && ! isPro ? <ProBadge /> : null }
                    </SidebarMenuButton>
                  </SidebarMenuItem>
                )
              ) }
            </SidebarMenu>
          </SidebarGroupContent>
        </SidebarGroup>
      ) ) }
    </nav>
  );
}
