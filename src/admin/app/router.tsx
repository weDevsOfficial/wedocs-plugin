/**
 * The route table of the admin app.
 *
 * Every route is wrapped in a capability gate, an error boundary and
 * suspense, and its screen is a chunk of its own that loads when the route
 * opens. Pro adds routes through the `wedocs.routes` filter and gets the same
 * wrapping, so a Pro screen does not add its own.
 *
 * To add a screen: a folder in `features/` with a default export, a lazy
 * import here and one entry in `routes`.
 */

import { Card, Skeleton } from '@wedevs/plugin-ui';
import { select } from '@wordpress/data';
import { applyFilters } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';
import { FileQuestion } from 'lucide-react';
import { Suspense, lazy, useEffect } from 'react';
import type { ComponentType, JSX, ReactNode } from 'react';
import { createHashRouter, Navigate, useParams } from 'react-router-dom';
import type { RouteObject } from 'react-router-dom';

import { DEFAULT_PANEL, SETTINGS_PANELS } from '@/features/settings/panels';
import { CapabilityGate } from '@/shared/components/CapabilityGate';
import { EmptyState } from '@/shared/components/EmptyState';
import { PageBody } from '@/shared/components/PageBody';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { UpgradeProvider } from '@/shared/components/Upgrade';
import { FILTERS } from '@/shared/filters';
import { readBoot, showsPro } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';
import { PREMIUM, PRO_PREVIEWS, useNav, visibleGroups } from '@/shared/nav';
import { startWaiting } from '@/shared/utils/busy';
import { meStore } from '@/stores/me';

import { AppShell } from './AppShell';
import { ErrorBoundary } from './ErrorBoundary';

export interface AppRoute {
  /** Hash path, for example `/dashboard`. Left out, the route is its parent's index. */
  readonly path?: string;
  readonly element: ComponentType;
  /** The route shows "no access" unless the user holds every one. */
  readonly caps?: readonly string[];
  readonly children?: readonly AppRoute[];
}

const DocsPage = lazy(
  () => import( /* webpackChunkName: "docs" */ '@/features/docs' )
);
const DashboardPage = lazy(
  () => import( /* webpackChunkName: "dashboard" */ '@/features/dashboard' )
);
const FaqPage = lazy(
  () => import( /* webpackChunkName: "faq" */ '@/features/faq' )
);
const MigrationPage = lazy(
  () => import( /* webpackChunkName: "migration" */ '@/features/migration' )
);
const TrashPage = lazy(
  () => import( /* webpackChunkName: "trash" */ '@/features/trash' )
);
const PremiumPage = lazy(
  () => import( /* webpackChunkName: "premium" */ '@/features/premium' )
);
const ProPreviewPage = lazy(
  () => import( /* webpackChunkName: "pro-preview" */ '@/features/pro-preview' )
);
const SettingsPage = lazy(
  () => import( /* webpackChunkName: "settings" */ '@/features/settings' )
);
const SettingsPanelPage = lazy( () =>
  import( /* webpackChunkName: "settings" */ '@/features/settings' ).then(
    ( module ) => ( { default: module.SettingsPanelPage } )
  )
);

/** The loading state of a screen: shown while its chunk arrives. */
function ScreenSkeleton(): JSX.Element {
  useEffect( startWaiting, [] );

  return (
    <>
      <div className="flex shrink-0 items-center px-5 pt-7 pb-1 md:px-6.5">
        <Skeleton className="h-8 w-48" />
      </div>
      <PageBody>
        <Card className="shadow-card ring-0">
          <TableSkeleton />
        </Card>
      </PageBody>
    </>
  );
}

function NotFound(): JSX.Element {
  return (
    <EmptyState
      icon={ FileQuestion }
      title={ __( 'Page not found', 'wedocs' ) }
      description={ __(
        'This address does not open a weDocs screen. Pick one from the menu.',
        'wedocs'
      ) }
    />
  );
}

/** The Settings screen with one child route per panel the user may see. */
function settingsRoute(): AppRoute {
  // Every panel gets a route; the gate on the route decides who sees it.
  const panels = visibleGroups(
    FILTERS.SETTINGS_PANELS,
    SETTINGS_PANELS,
    () => true
  );
  const children = panels
    .flatMap( ( group ) => group.items )
    .map( ( panel ) => ( {
      path: panel.path,
      caps: panel.caps,
      element:
        panel.element ??
        ( () => (
          <>
            <SettingsPanelPage panel={ panel } />
            <div className="flex flex-col gap-5 px-4 py-5 empty:hidden sm:px-6">
              {
                applyFilters(
                  FILTERS.SETTINGS_PANEL_AFTER,
                  [],
                  panel.id
                ) as ReactNode[]
              }
            </div>
          </>
        ) ),
    } ) );
  const first = children.find(
    ( child ) => child.path === `/settings/${ DEFAULT_PANEL }`
  );

  return {
    path: '/settings',
    caps: [ CAPS.MANAGE_SETTINGS ],
    element: () => (
      <SettingsPage
        groups={ visibleGroups(
          FILTERS.SETTINGS_PANELS,
          SETTINGS_PANELS,
          select( meStore ).hasCap
        ) }
      />
    ),
    // `/settings` itself shows the first panel.
    children: [
      ...( first ? [ { element: first.element, caps: first.caps } ] : [] ),
      ...children,
    ],
  };
}

/** Docs, or the first screen of the menu for who has no docs to work on. */
function HomePage(): JSX.Element {
  const hasDocs = useCan( CAPS.MANAGE_DOCS );
  const first = useNav()[ 0 ]?.items[ 0 ];

  return <Navigate to={ hasDocs || ! first ? '/docs' : first.path } replace />;
}

/** The addresses of a doc before 3.0, in bookmarks and in the history of the browser. */
function OldDocAddress(): JSX.Element {
  return <Navigate to={ `/docs/${ useParams().id }` } replace />;
}

function baseRoutes(): AppRoute[] {
  const routes: AppRoute[] = [
    { path: '/', element: HomePage },
    {
      path: '/docs',
      element: DocsPage,
      caps: [ CAPS.MANAGE_DOCS ],
      // The same screen on one doc or one section. A child, so going there and back does not start it again.
      children: [ { path: '/docs/:id', element: () => null } ],
    },
    { path: '/section/:id', element: OldDocAddress },
    { path: '/manager/:id', element: OldDocAddress },
    { path: '/trash', element: TrashPage, caps: [ CAPS.EDIT_DOCS ] },
    {
      path: '/dashboard',
      element: DashboardPage,
      caps: [ CAPS.VIEW_DASHBOARD ],
    },
    settingsRoute(),
    {
      path: '/faq',
      element: FaqPage,
      caps: [ CAPS.EDIT_DOCS ],
      // The same screen with one question open.
      children: [ { path: '/faq/question/:id', element: () => null } ],
    },
    {
      path: '/migrate',
      element: MigrationPage,
      caps: [ CAPS.MANAGE_MIGRATION ],
    },
  ];

  // With Pro present, Pro registers these paths itself; two routes on one
  // path would leave Pro's unreachable.
  if ( showsPro( readBoot() ) ) {
    for ( const item of PRO_PREVIEWS ) {
      routes.push( {
        path: item.path,
        caps: item.caps,
        element: () => <ProPreviewPage item={ item } />,
      } );
    }

    // Who has Pro already does not have to buy it.
    if ( ! readBoot().proLock ) {
      routes.push( {
        path: PREMIUM.path,
        caps: PREMIUM.caps,
        element: PremiumPage,
      } );
    }
  }

  return routes;
}

function wrap( route: AppRoute ): RouteObject {
  const Screen = route.element;
  const element = (
    <CapabilityGate caps={ route.caps ?? [] }>
      { /* Keyed, so a screen that failed does not leave the next one on the error state. */ }
      <ErrorBoundary key={ route.path }>
        <Suspense fallback={ <ScreenSkeleton /> }>
          <Screen />
        </Suspense>
      </ErrorBoundary>
    </CapabilityGate>
  );

  return route.path === undefined
    ? { index: true, element }
    : { path: route.path, element, children: route.children?.map( wrap ) };
}

/**
 * The routes under the shell. The filters run here and not at module scope,
 * so an add-on script that loads after this one and registers before the app
 * mounts is included.
 */
export function buildRoutes(): RouteObject[] {
  const routes = applyFilters( FILTERS.ROUTES, baseRoutes() ) as AppRoute[];

  return [
    {
      element: (
        <UpgradeProvider>
          <AppShell />
        </UpgradeProvider>
      ),
      children: [ ...routes.map( wrap ), { path: '*', element: <NotFound /> } ],
    },
  ];
}

/**
 * A hash router that can stop every way out of a screen. It stops a step in the
 * history by going back as many entries, and counts only the ones it made
 * itself: a link of the WordPress menu or an address typed by hand makes one
 * without a number. This gives it one, before the router looks.
 * @param routes Routes of the app.
 */
export function createCountedRouter(
  routes: RouteObject[]
): ReturnType< typeof createHashRouter > {
  let index = 0;
  let address = '';
  const remember = () => {
    index = window.history.state?.idx ?? 0;
    address = window.location.href;
  };

  window.addEventListener( 'popstate', ( event ) => {
    if ( event.state?.idx === undefined ) {
      // The browser adds no entry for the address that is open already.
      const isSame = window.location.href === address;

      window.history.replaceState(
        { ...window.history.state, idx: isSame ? index : index + 1 },
        ''
      );

      if ( isSame ) {
        // No step to take back. As a link of the app to its own screen.
        event.stopImmediatePropagation();
        void counted.navigate( counted.state.location, { replace: true } );
        return;
      }
    }

    remember();
  } );

  const counted = createHashRouter( routes );
  remember();
  counted.subscribe( remember );

  return counted;
}

let router: ReturnType< typeof createHashRouter > | undefined;

/** The hash router, built once. */
export function getRouter(): ReturnType< typeof createHashRouter > {
  router ??= createCountedRouter( buildRoutes() );

  return router;
}
