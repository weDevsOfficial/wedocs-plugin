/**
 * The list of the Settings panels, drawn with plugin-ui's sidebar parts.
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
import { __ } from '@wordpress/i18n';
import type { JSX } from 'react';
import { Link, useLocation } from 'react-router-dom';

import { ProBadge } from '@/shared/components/ProBadge';
import { Dot } from '@/shared/components/StatusDot';
import { useBoot } from '@/shared/hooks/useBoot';

import { isNavItemActive } from './index';
import type { NavGroup } from './index';

interface NavMenuProps {
  /** Names the landmark, for example "weDocs" or "Settings". */
  readonly label: string;
  readonly groups: readonly NavGroup[];
  /** The entry that is lit when no entry matches the route. */
  readonly fallbackId?: string;
  /** The entries with something in them that is not saved. */
  readonly unsaved?: readonly string[];
}

export function NavMenu( {
  label,
  groups,
  fallbackId,
  unsaved = [],
}: NavMenuProps ): JSX.Element {
  const { pathname } = useLocation();
  const { isPro } = useBoot();
  const items = groups.flatMap( ( group ) => group.items );
  const activeId =
    items.find( ( item ) => isNavItemActive( item, pathname ) )?.id ??
    fallbackId;

  const entries = ( group: NavGroup ): JSX.Element => (
    <SidebarGroupContent>
      <SidebarMenu className="gap-1">
        { group.items.map( ( { id, label: text, path, icon: Icon, pro } ) => (
          <SidebarMenuItem key={ id }>
            <SidebarMenuButton
              data-testid={ `wedocs-nav-${ id }` }
              isActive={ id === activeId }
              className="min-h-10 gap-3 rounded-md px-3 text-sm font-medium data-active:bg-primary data-active:font-medium data-active:text-primary-foreground"
              render={
                <Link
                  to={ path }
                  title={ text }
                  aria-current={ id === activeId ? 'page' : undefined }
                />
              }
            >
              { Icon ? (
                <span
                  aria-hidden="true"
                  className="shrink-0 [&_svg]:size-4 [&_svg]:stroke-[1.75]"
                >
                  <Icon />
                </span>
              ) : null }
              <span className="min-w-0 flex-1 truncate">{ text }</span>
              { unsaved.includes( id ) ? (
                <Dot
                  testId={ `wedocs-unsaved-${ id }` }
                  label={ __( 'Unsaved changes', 'wedocs' ) }
                  className="bg-status-pending"
                />
              ) : null }
              { pro && ! isPro ? <ProBadge compact /> : null }
            </SidebarMenuButton>
          </SidebarMenuItem>
        ) ) }
      </SidebarMenu>
    </SidebarGroupContent>
  );

  return (
    <nav aria-label={ label }>
      { groups.map( ( group ) => (
        <SidebarGroup
          key={ group.id }
          className="border-border p-0 not-first:mt-2 not-first:border-t not-first:pt-2"
        >
          { group.label ? (
            <SidebarGroupLabel className="h-7 px-3 text-xs font-medium tracking-wide text-muted-foreground uppercase">
              { group.label }
            </SidebarGroupLabel>
          ) : null }
          { entries( group ) }
        </SidebarGroup>
      ) ) }
    </nav>
  );
}
