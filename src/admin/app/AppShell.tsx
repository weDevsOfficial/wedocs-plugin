/**
 * The frame around every screen, built from plugin-ui's `Layout`: the top bar
 * across the top, the navigation in a sidebar and the open screen beside it.
 *
 * At desktop width the sidebar toggle folds the sidebar to its icons. Under
 * 768px the sidebar is a sheet the same toggle opens.
 */

import {
  Layout,
  LayoutBody,
  LayoutHeader,
  LayoutMain,
  LayoutSidebar,
  SidebarContent,
  SidebarTrigger,
  TopBar,
  useSidebar,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { ExternalLink } from 'lucide-react';
import type { JSX } from 'react';
import { Outlet, useLocation } from 'react-router-dom';

import { LinkButton } from '@/shared/components/LinkButton';
import { UPGRADE_URL } from '@/shared/components/ProBadge';
import { useBoot } from '@/shared/hooks/useBoot';
import { useNav } from '@/shared/nav';
import type { NavGroup } from '@/shared/nav';
import { NavMenu } from '@/shared/nav/NavMenu';

import { ErrorBoundary } from './ErrorBoundary';

// The app sits under the WordPress admin bar, which is sticky on desktop.
const BELOW_ADMIN_BAR = 'top-(--wp-admin--admin-bar--height,0px)';

function ShellNav( {
  groups,
}: {
  readonly groups: readonly NavGroup[];
} ): JSX.Element {
  const { setOpenMobile } = useSidebar();

  return (
    <SidebarContent className="py-2">
      { /* On a phone the navigation is a sheet: choosing a screen closes it. */ }
      <NavMenu
        label={ __( 'weDocs', 'wedocs' ) }
        groups={ groups }
        onNavigate={ () => setOpenMobile( false ) }
      />
    </SidebarContent>
  );
}

export function AppShell(): JSX.Element {
  const boot = useBoot();
  const groups = useNav();
  const { pathname } = useLocation();
  // A new screen replays the entrance; a panel inside Settings does not.
  const screen = pathname.split( '/' )[ 1 ];

  return (
    <Layout
      namespace="wedocs"
      defaultSidebarOpen
      className="min-h-[calc(100svh-var(--wp-admin--admin-bar--height,0px))] text-sm text-foreground"
    >
      <LayoutHeader
        showSidebarToggle={ false }
        className={ `sticky z-20 flex h-14 gap-1 ps-3 ${ BELOW_ADMIN_BAR }` }
      >
        { groups.length ? (
          <SidebarTrigger aria-label={ __( 'Toggle navigation', 'wedocs' ) } />
        ) : null }
        <TopBar
          className="h-full items-center px-3 py-0 md:py-0"
          logo={
            <span className="flex h-full items-center gap-2 text-sm font-semibold text-foreground md:text-base">
              <img
                src={ `${ boot.urls.assets }/img/wedocs-logo.svg` }
                alt=""
                className="size-5 rounded-sm md:size-7 md:rounded-md"
              />
              { __( 'weDocs', 'wedocs' ) }
            </span>
          }
          versions={ [ { version: `v${ boot.version }`, isPro: false } ] }
          rightSideComponents={
            <>
              <LinkButton
                variant="ghost"
                size="sm"
                href={ boot.urls.docsHome }
                external
              >
                <ExternalLink aria-hidden="true" />
                { /* Icon only on a phone; the name stays for screen readers. */ }
                <span className="max-sm:sr-only">
                  { __( 'View docs', 'wedocs' ) }
                </span>
              </LinkButton>
              { boot.isPro ? null : (
                <TopBar.UpgradeBtn
                  size="sm"
                  className="border-[#F2A200]"
                  upgradeText={ __( 'Upgrade', 'wedocs' ) }
                  nativeButton={ false }
                  role={ undefined }
                  render={
                    // eslint-disable-next-line jsx-a11y/anchor-has-content -- the button renders its label inside this link.
                    <a
                      href={ UPGRADE_URL }
                      target="_blank"
                      rel="noreferrer noopener"
                    />
                  }
                />
              ) }
            </>
          }
        />
      </LayoutHeader>
      <LayoutBody>
        { /* A user with no weDocs capability has no entry to show: no empty sidebar. */ }
        { groups.length ? (
          <LayoutSidebar
            // plugin-ui pins its sidebar to the viewport edge, which in wp-admin
            // is where the WordPress menu is. In the page flow it sits beside
            // that menu and follows the scroll.
            className={ `sticky h-full max-h-[calc(100svh-var(--wp-admin--admin-bar--height,0px))] ${ BELOW_ADMIN_BAR }` }
          >
            <ShellNav groups={ groups } />
          </LayoutSidebar>
        ) : null }
        <LayoutMain className="bg-transparent p-4 md:p-8">
          <ErrorBoundary>
            <div
              key={ screen }
              className="wedocs-screen mx-auto w-full max-w-6xl"
            >
              <Outlet />
            </div>
          </ErrorBoundary>
        </LayoutMain>
      </LayoutBody>
    </Layout>
  );
}
