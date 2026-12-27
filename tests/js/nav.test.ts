/**
 * The navigation filter: what an add-on can add through `wedocs.nav.groups`,
 * and what the app drops before anything is shown.
 */

import { dispatch } from '@wordpress/data';
import { addFilter, removeAllFilters } from '@wordpress/hooks';
import { createElement } from 'react';

import { FILTERS } from '@/shared/filters';
import { CAPS } from '@/shared/hooks/useCan';
import { isNavItemActive, useNav, visibleGroups } from '@/shared/nav';
import type { NavGroup } from '@/shared/nav';
import { meStore } from '@/stores/me';

import { render } from './render';

const base: readonly NavGroup[] = [
  {
    id: 'main',
    items: [
      {
        id: 'docs',
        label: 'Docs',
        path: '/docs',
        match: [ '/trash' ],
        caps: [ CAPS.MANAGE_DOCS ],
      },
      {
        id: 'settings',
        label: 'Settings',
        path: '/settings',
        caps: [ CAPS.MANAGE_SETTINGS ],
      },
    ],
  },
];

const all = () => true;
const ids = ( groups: NavGroup[] ) =>
  groups.map( ( group ) => group.items.map( ( item ) => item.id ) );

afterEach( () => removeAllFilters( FILTERS.NAV_GROUPS ) );

test( 'an add-on adds an entry and a group through the filter', () => {
  addFilter( FILTERS.NAV_GROUPS, 'test', ( groups: NavGroup[] ) => [
    {
      ...groups[ 0 ],
      items: [
        ...groups[ 0 ]!.items,
        { id: 'changelogs', label: 'Changelogs', path: '/changelogs' },
      ],
    },
    {
      id: 'pro',
      label: 'Pro',
      items: [ { id: 'licence', label: 'Licence', path: '/licence' } ],
    },
  ] );

  expect( ids( visibleGroups( FILTERS.NAV_GROUPS, base, all ) ) ).toEqual( [
    [ 'docs', 'settings', 'changelogs' ],
    [ 'licence' ],
  ] );
} );

test( 'an entry the user has no capability for is hidden, and a group left empty goes with it', () => {
  const docsOnly = ( caps: readonly string[] ) =>
    caps.every( ( cap ) => cap === CAPS.MANAGE_DOCS );

  expect( ids( visibleGroups( FILTERS.NAV_GROUPS, base, docsOnly ) ) ).toEqual(
    [ [ 'docs' ] ]
  );
  expect( visibleGroups( FILTERS.NAV_GROUPS, base, () => false ) ).toEqual(
    []
  );
} );

test( 'a malformed entry from an add-on is dropped instead of breaking the menu', () => {
  addFilter( FILTERS.NAV_GROUPS, 'test', ( groups: NavGroup[] ) => [
    {
      ...groups[ 0 ],
      items: [
        ...groups[ 0 ]!.items,
        null,
        { id: 'no-path', label: 'No path' },
      ],
    },
  ] );

  expect( ids( visibleGroups( FILTERS.NAV_GROUPS, base, all ) ) ).toEqual( [
    [ 'docs', 'settings' ],
  ] );
} );

test( 'a callback that mutates what it is given cannot change the base list', () => {
  addFilter( FILTERS.NAV_GROUPS, 'test', ( groups: { items: unknown[] }[] ) => {
    groups[ 0 ]!.items.length = 0;
    return groups;
  } );

  visibleGroups( FILTERS.NAV_GROUPS, base, all );

  expect( base[ 0 ]!.items ).toHaveLength( 2 );
} );

test( 'an entry is lit on its own route, on a screen below it and on its match routes', () => {
  const [ docs, settings ] = base[ 0 ]!.items;

  expect( isNavItemActive( docs!, '/docs' ) ).toBe( true );
  expect( isNavItemActive( docs!, '/docs/12' ) ).toBe( true );
  expect( isNavItemActive( docs!, '/settings' ) ).toBe( false );
  expect( isNavItemActive( settings!, '/settings/assistant/ai-chat' ) ).toBe(
    true
  );
  expect( isNavItemActive( settings!, '/settings-export' ) ).toBe( false );
} );

test( 'the menu goes from what is written to what runs the site, and an entry nobody knows comes last', async () => {
  dispatch( meStore ).setMe( {
    id: 1,
    name: 'Admin',
    caps: Object.values( CAPS ),
  } );
  addFilter( FILTERS.NAV_GROUPS, 'test', ( [ main ]: [ NavGroup ] ) => [
    {
      ...main,
      items: [ { id: 'other', label: 'Other', path: '/other' }, ...main.items ],
    },
  ] );
  // Migration is in the menu only where there is something to bring over.
  const boot = window.wedocsBoot!;
  window.wedocsBoot = { ...boot, canMigrate: true };
  const Order = () =>
    createElement( 'i', null, ids( useNav() ).flat().join( ' ' ) );

  expect( ( await render( createElement( Order ) ) ).textContent ).toBe(
    'dashboard docs faq glossaries changelogs permissions migration settings premium other'
  );

  window.wedocsBoot = boot;
  expect(
    ( await render( createElement( Order ) ) ).textContent
  ).not.toContain( 'migration' );
} );
