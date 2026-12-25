/**
 * The frame around every screen: a near-black surface that fills the window
 * under the WordPress admin bar, with the navigation on its start side and the
 * open screen in a rounded panel inset in it.
 *
 * Under 768px the navigation is a sheet that a button in the top bar opens,
 * and the panel fills the width.
 */

import {
  Layout,
  LayoutMain,
  LayoutSidebar,
  Sheet,
  SheetContent,
  SheetTitle,
  SidebarContent,
  SidebarTrigger,
  useSidebar,
} from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowLeft } from 'lucide-react';
import type { JSX } from 'react';
import { Outlet, useLocation } from 'react-router-dom';

import { useBoot } from '@/shared/hooks/useBoot';
import { useNav } from '@/shared/nav';
import { NavMenu } from '@/shared/nav/NavMenu';

import { ErrorBoundary } from './ErrorBoundary';
import { SiteSwitcher } from './SiteSwitcher';
import { useFullScreen } from './useFullScreen';

function Logo(): JSX.Element {
  const { urls } = useBoot();

  return (
    <span className="flex items-center gap-2.5 text-lg font-medium text-white">
      <img
        src={ `${ urls.assets }/img/wedocs-logo.svg` }
        alt=""
        className="size-7.5 rounded-sm"
      />
      { __( 'weDocs', 'wedocs' ) }
    </span>
  );
}

function Navigation(): JSX.Element {
  const { urls, version } = useBoot();
  const groups = useNav();
  const { setOpenMobile } = useSidebar();

  return (
    <SidebarContent className="gap-0 px-5 pt-8 pb-5">
      <Logo />
      <div className="mt-7.5 mb-12 flex">
        <SiteSwitcher />
      </div>
      { /* A user with no weDocs capability has no entry to show, only the way out. */ }
      { groups.length ? (
        <NavMenu
          label={ __( 'weDocs', 'wedocs' ) }
          groups={ groups }
          // On a phone the navigation is a sheet: choosing a screen closes it.
          onNavigate={ () => setOpenMobile( false ) }
        />
      ) : null }
      <div className="mt-auto pt-8 text-[13px]">
        <a
          href={ urls.admin }
          className="flex min-h-9.5 items-center gap-2.5 rounded-sm px-3.5 outline-none hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring"
        >
          <ArrowLeft aria-hidden="true" className="size-4 rtl:rotate-180" />
          { __( 'Back to WordPress', 'wedocs' ) }
        </a>
        <p className="mt-1 px-3.5 text-sidebar-foreground/75">
          { sprintf(
            /* translators: %s: version number of the plugin. */
            __( 'Version %s', 'wedocs' ),
            version
          ) }
        </p>
      </div>
    </SidebarContent>
  );
}

function Sidebar(): JSX.Element {
  const { isMobile, openMobile, setOpenMobile } = useSidebar();

  if ( ! isMobile ) {
    return (
      <LayoutSidebar
        collapsible="none"
        className="w-66 shrink-0 bg-transparent"
      >
        <Navigation />
      </LayoutSidebar>
    );
  }

  return (
    <>
      <div className="flex h-14 shrink-0 items-center gap-2 px-3">
        <SidebarTrigger
          aria-label={ __( 'Open navigation', 'wedocs' ) }
          aria-expanded={ openMobile }
          className="size-10 text-white hover:bg-sidebar-accent hover:text-white focus-visible:border-sidebar-ring focus-visible:ring-sidebar-ring"
        />
        <Logo />
      </div>
      <Sheet open={ openMobile } onOpenChange={ setOpenMobile }>
        <SheetContent
          side="left"
          showCloseButton={ false }
          // The WordPress admin bar covers the top of the window.
          className="bg-sidebar pt-(--wp-admin--admin-bar--height,0px) text-sidebar-foreground data-[side=left]:w-72 data-[side=left]:border-0"
        >
          <SheetTitle className="sr-only">
            { __( 'Navigation', 'wedocs' ) }
          </SheetTitle>
          <Navigation />
        </SheetContent>
      </Sheet>
    </>
  );
}

export function AppShell(): JSX.Element {
  const { pathname } = useLocation();
  // A new screen replays the entrance; a panel inside Settings does not.
  const screen = pathname.split( '/' )[ 1 ];

  useFullScreen();

  return (
    <Layout
      namespace="wedocs"
      className="fixed inset-x-0 top-(--wp-admin--admin-bar--height,0px) bottom-0 min-h-0 bg-sidebar text-sm text-foreground md:flex-row"
    >
      <Sidebar />
      <LayoutMain className="min-h-0 overflow-hidden md:my-3.5 md:me-3.5 md:rounded-3xl">
        <ErrorBoundary>
          <div
            key={ screen }
            className="wedocs-screen flex min-h-0 flex-1 flex-col"
          >
            <Outlet />
          </div>
        </ErrorBoundary>
      </LayoutMain>
    </Layout>
  );
}
