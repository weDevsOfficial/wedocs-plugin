/**
 * The sidebar navigation: what free shows, what Pro adds and who sees which
 * entry.
 *
 * Pro adds its entries through the `wedocs.nav.groups` filter. While Pro is
 * absent, the screens Pro brings are listed here as previews: each shows with
 * a "Pro" badge and opens a page that says what the screen does.
 */

import { select, useSelect } from '@wordpress/data';
import { applyFilters } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';
import {
  ArrowRightLeft,
  BookOpen,
  CircleHelp,
  Crown,
  History,
  LayoutDashboard,
  LibraryBig,
  Settings,
  ShieldCheck,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useMemo } from 'react';

import { FILTERS } from '@/shared/filters';
import { readBoot, showsPro, useBoot } from '@/shared/hooks/useBoot';
import { CAPS } from '@/shared/hooks/useCan';
import { meStore } from '@/stores/me';

export interface NavItem {
  readonly id: string;
  readonly label: string;
  /** Hash route, for example `/settings`. */
  readonly path: string;
  readonly icon?: LucideIcon;
  /** The entry is hidden unless the user holds every one. */
  readonly caps?: readonly string[];
  /** Other routes that light this entry, for example `/section` for Docs. */
  readonly match?: readonly string[];
  /** Needs weDocs Pro: shown with a "Pro" badge while Pro is absent. */
  readonly pro?: boolean;
  /** One line about the screen. The Pro preview page shows it. */
  readonly description?: string;
}

export interface NavGroup {
  readonly id: string;
  /** Heading above the entries. Left out, the group has none. */
  readonly label?: string;
  readonly items: readonly NavItem[];
}

/**
 * First what is written, then what runs the site. An entry that is not here
 * comes last. The menu of WordPress has the same order, in `Admin\Menu`.
 */
const ORDER: readonly string[] = [
  'dashboard',
  'docs',
  'faq',
  'glossaries',
  'changelogs',
  'permissions',
  'migration',
  'settings',
  'premium',
  'license',
];

const placeOf = ( { id }: NavItem ) =>
  ORDER.includes( id ) ? ORDER.indexOf( id ) : ORDER.length;

const MAIN: NavGroup = {
  id: 'main',
  items: [
    {
      id: 'docs',
      label: __( 'Docs', 'wedocs' ),
      path: '/',
      match: [ '/section', '/trash' ],
      icon: BookOpen,
      caps: [ CAPS.MANAGE_DOCS ],
    },
    {
      id: 'dashboard',
      label: __( 'Dashboard', 'wedocs' ),
      path: '/dashboard',
      icon: LayoutDashboard,
      caps: [ CAPS.VIEW_DASHBOARD ],
    },
    {
      id: 'settings',
      label: __( 'Settings', 'wedocs' ),
      path: '/settings',
      icon: Settings,
      caps: [ CAPS.MANAGE_SETTINGS ],
    },
    {
      id: 'faq',
      label: __( 'FAQ', 'wedocs' ),
      path: '/faq',
      icon: CircleHelp,
      caps: [ CAPS.EDIT_DOCS ],
    },
    {
      id: 'migration',
      label: __( 'Migration', 'wedocs' ),
      path: '/migrate',
      icon: ArrowRightLeft,
      caps: [ CAPS.MANAGE_MIGRATION ],
    },
  ],
};

/** The screens weDocs Pro adds, previewed while Pro is absent. */
export const PRO_PREVIEWS: readonly NavItem[] = [
  {
    id: 'changelogs',
    label: __( 'Changelogs', 'wedocs' ),
    path: '/changelogs',
    icon: History,
    caps: [ CAPS.MANAGE_DOCS ],
    pro: true,
    description: __(
      'Publish release notes with versions and labels, on a changelog page of their own.',
      'wedocs'
    ),
  },
  {
    id: 'glossaries',
    label: __( 'Glossaries', 'wedocs' ),
    path: '/glossaries',
    icon: LibraryBig,
    caps: [ CAPS.MANAGE_DOCS ],
    pro: true,
    description: __(
      'Define the terms your docs use once, and explain them wherever they appear.',
      'wedocs'
    ),
  },
  {
    id: 'permissions',
    label: __( 'Permissions', 'wedocs' ),
    path: '/permissions',
    icon: ShieldCheck,
    caps: [ CAPS.MANAGE_SETTINGS ],
    pro: true,
    description: __(
      'Decide which roles can read, write and manage each doc.',
      'wedocs'
    ),
  },
];

/** What weDocs Pro has and what it costs. */
export const PREMIUM: NavItem = {
  id: 'premium',
  label: __( 'Premium', 'wedocs' ),
  path: '/premium',
  icon: Crown,
  caps: [ CAPS.MANAGE_DOCS ],
};

// Whether `pathname` is the entry's route, a screen below it or one of its
// `match` routes.
export function isNavItemActive( item: NavItem, pathname: string ): boolean {
  return [ item.path, ...( item.match ?? [] ) ].some( ( path ) =>
    path === '/'
      ? pathname === '/'
      : pathname === path || pathname.startsWith( `${ path }/` )
  );
}

/**
 * Run a list of groups through its filter and drop what the user may not
 * see: an entry without the capability, a malformed entry an add-on sent, a
 * group left empty.
 *
 * @param filter The filter name, from `FILTERS`.
 * @param groups The groups before any add-on has touched them.
 * @param can    Whether the user holds every capability in the list.
 */
export function visibleGroups< Group extends NavGroup >(
  filter: string,
  groups: readonly Group[],
  can: ( caps: readonly string[] ) => boolean
): Group[] {
  // Part of a weDocs Pro without a license, for somebody who cannot enter one.
  const isHidden = readBoot().proLock === 'hidden';
  // The filter gets a copy, so a callback that mutates cannot change the base list.
  const filtered = applyFilters(
    filter,
    groups.map( ( group ) => ( { ...group, items: [ ...group.items ] } ) )
  ) as Group[];

  return filtered
    .map( ( group ) => ( {
      ...group,
      items: group.items.filter(
        ( item ) =>
          item?.id &&
          item.label &&
          item.path &&
          can( item.caps ?? [] ) &&
          ! ( item.pro && isHidden )
      ),
    } ) )
    .filter( ( group ) => group.items.length > 0 );
}

/** The sidebar navigation for the current user. */
export function useNav(): NavGroup[] {
  const { isPro, proLock, canMigrate } = useBoot();
  const me = useSelect( ( data ) => data( meStore ).getMe(), [] );

  return useMemo(
    () =>
      visibleGroups(
        FILTERS.NAV_GROUPS,
        [
          ! showsPro( { isPro, proLock } )
            ? MAIN
            : {
                ...MAIN,
                items: [
                  ...MAIN.items,
                  ...PRO_PREVIEWS,
                  ...( proLock ? [] : [ PREMIUM ] ),
                ],
              },
        ],
        select( meStore ).hasCap
      ).map( ( group ) => ( {
        ...group,
        items: group.items
          // Settings has a link to it while there is nothing to bring over.
          .filter( ( { id } ) => id !== 'migration' || canMigrate )
          .sort( ( a, b ) => placeOf( a ) - placeOf( b ) ),
      } ) ),
    // `me` is what `hasCap` reads: a new user object means new answers.
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [ isPro, proLock, canMigrate, me ]
  );
}
