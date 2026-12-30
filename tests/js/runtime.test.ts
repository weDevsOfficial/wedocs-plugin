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
    'filters',
    'hooks',
    'icons',
    'router',
    'ui',
    'utils',
  ] );
  expect( keys( runtime.components ) ).toEqual( [
    'CapabilityGate',
    'ConfirmDialog',
    'EmptyState',
    'FormDialog',
    'HEADER_ACTION',
    'HEADER_PILL',
    'HeaderMenu',
    'LinkButton',
    'LoadError',
    'PageBody',
    'PageHeader',
    'PagePreview',
    'Pager',
    'ProBadge',
    'SEARCH_FROM',
    'STATUS_LABELS',
    'SearchMultiSelect',
    'SortableList',
    'StatusDot',
    'TableSkeleton',
    'moved',
    'slide',
    'usePages',
  ] );
  expect( keys( runtime.hooks ) ).toEqual( [
    'useBoot',
    'useCan',
    'useLeaveGuard',
  ] );
  expect( keys( runtime.utils ) ).toEqual( [
    'count',
    'createWrites',
    'dateTime',
    'day',
    'percent',
    'request',
    'restPath',
  ] );
  expect( keys( runtime.router ) ).toEqual( [
    'Link',
    'useMatch',
    'useNavigate',
    'useParams',
    'useSearchParams',
  ] );
} );

test( 'window.wedocs.ui is the design system', () => {
  exposeRuntime();

  for ( const part of [ 'Button', 'Dialog', 'License', 'Tabs', 'toast' ] ) {
    expect( window.wedocs!.ui ).toHaveProperty( part );
  }
} );
