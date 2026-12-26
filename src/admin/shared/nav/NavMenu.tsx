/**
 * The list of the Settings panels, drawn with plugin-ui's sidebar parts. A group
 * with a label folds; it is a native `<details>`, which brings the keyboard and the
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
import { __ } from '@wordpress/i18n';
import { ChevronsUpDown, Folder } from 'lucide-react';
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

const ENTRY = 'min-h-11 gap-3.5 rounded-md px-4 text-sm font-medium';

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
      <SidebarMenu className={ `gap-1 ${ group.label ? 'mt-1 ps-8' : '' }` }>
        { group.items.map( ( { id, label: text, path, icon: Icon, pro } ) => (
          <SidebarMenuItem key={ id }>
            <SidebarMenuButton
              data-testid={ `wedocs-nav-${ id }` }
              isActive={ id === activeId }
              className={ `${ ENTRY } data-active:bg-sidebar-accent data-active:font-medium data-active:text-sidebar-accent-foreground` }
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
                  className="shrink-0 text-muted-foreground [&_svg]:size-5 [&_svg]:stroke-[1.75]"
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
              { pro && ! isPro ? <ProBadge /> : null }
            </SidebarMenuButton>
          </SidebarMenuItem>
        ) ) }
      </SidebarMenu>
    </SidebarGroupContent>
  );

  return (
    <nav aria-label={ label } className="flex flex-col gap-1">
      { groups.map( ( group ) => (
        <SidebarGroup key={ group.id } className="p-0">
          { group.label ? (
            <details open>
              <SidebarGroupLabel
                className={ `${ ENTRY } h-11 cursor-pointer text-sidebar-foreground hover:bg-sidebar-accent` }
                render={ <summary /> }
              >
                <Folder
                  aria-hidden="true"
                  className="size-5! stroke-[1.75] text-muted-foreground"
                />
                <span className="flex-1">{ group.label }</span>
                <ChevronsUpDown
                  aria-hidden="true"
                  className="text-muted-foreground"
                />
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
