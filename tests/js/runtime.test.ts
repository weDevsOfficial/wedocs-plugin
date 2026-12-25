/**
 * `window.wedocs` is what the Pro add-on builds against. Its key set is a
 * published contract: this test fails when a key is renamed or removed, and
 * a key added on purpose is added here too.
 */

import { exposeRuntime } from '@/shared/runtime/expose';

const keys = ( value: object ) => Object.keys( value ).sort();

test( 'window.wedocs keeps its key set', () => {
  exposeRuntime();
  const runtime = window.wedocs!;

  expect( keys( runtime ) ).toEqual( [
    'components',
    'hooks',
    'router',
    'ui',
    'utils',
  ] );
  expect( keys( runtime.components ) ).toEqual( [
    'CapabilityGate',
    'EmptyState',
    'LinkButton',
    'PageBody',
    'PageHeader',
    'ProBadge',
    'TableSkeleton',
  ] );
  expect( keys( runtime.hooks ) ).toEqual( [ 'useBoot', 'useCan' ] );
  expect( keys( runtime.utils ) ).toEqual( [ 'request', 'restPath' ] );
  expect( keys( runtime.router ) ).toEqual( [
    'Link',
    'useNavigate',
    'useParams',
    'useSearchParams',
  ] );
} );

test( 'window.wedocs.ui is the design system', () => {
  exposeRuntime();

  for ( const part of [
    'Button',
    'DataViews',
    'Dialog',
    'Settings',
    'Sortable',
    'ThemeProvider',
    'toast',
  ] ) {
    expect( window.wedocs!.ui ).toHaveProperty( part );
  }
} );
