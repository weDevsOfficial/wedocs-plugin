/**
 * The frame around every screen: a near-black surface that fills the window
 * under the WordPress admin bar, with the navigation on its start side and the
 * open screen in a rounded panel inset in it.
 *
 * With the WordPress menu shown (`MenuSwitch`) the frame starts beside it and
 * the navigation is a strip of icons.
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
import { useSelect } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';
import { ArrowLeft, LifeBuoy, MessageSquareMore } from 'lucide-react';
import type { JSX } from 'react';
import { Outlet, useLocation } from 'react-router-dom';

import { Notices } from '@/features/notices/Notices';
import { WhatsNew } from '@/shared/components/WhatsNew';
import { HELP } from '@/shared/components/HelpLink';
import { useBoot } from '@/shared/hooks/useBoot';
import { useUnloadGuard } from '@/shared/hooks/useUnloadGuard';
import { PREMIUM, useNav } from '@/shared/nav';
import { NavMenu } from '@/shared/nav/NavMenu';
import { settingsStore } from '@/stores/settings';

import { ErrorBoundary } from './ErrorBoundary';
import { MenuSwitch } from './MenuSwitch';
import type { MenuSwitchProps } from './MenuSwitch';
import { ProCard } from './ProCard';
import { SiteSwitcher } from './SiteSwitcher';
import { TopLine } from './TopLine';
import { useMenuMode } from './useMenuMode';

const FEEDBACK = 'https://feedback.wedevs.com/b/wedocs';

// An entry at the foot of the strip of icons.
const SLIM_ENTRY =
  'flex size-10 shrink-0 items-center justify-center rounded-sm outline-none hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring';

function Logo( { slim = false }: { readonly slim?: boolean } ): JSX.Element {
  const { urls } = useBoot();

  return (
    <span className="flex items-center gap-2.5 text-lg font-medium text-white">
      <img
        src={ `${ urls.assets }/img/wedocs-logo.svg` }
        alt=""
        className="size-7.5 rounded-sm"
      />
      <span className={ slim ? 'sr-only' : undefined }>
        { __( 'weDocs', 'wedocs' ) }
      </span>
    </span>
  );
}

/** Changes in Settings stay while other screens are open; only leaving the page loses them. */
const useUnsavedSettings = (): boolean =>
  useSelect(
    ( select ) => Object.keys( select( settingsStore ).getDraft() ).length > 0,
    []
  );

// The entries of the menu with something in them that is not saved.
const useUnsaved = (): readonly string[] =>
  useUnsavedSettings() ? [ 'settings' ] : [];

// The navigation as a strip of icons, for beside the WordPress menu.
function SlimNavigation( props: MenuSwitchProps ): JSX.Element {
  const groups = useNav();
  const unsaved = useUnsaved();

  return (
    <SidebarContent className="items-center gap-6 px-2 pt-8 pb-5">
      <Logo slim />
      <MenuSwitch { ...props } />
      { groups.length ? (
        <NavMenu
          slim
          label={ __( 'weDocs', 'wedocs' ) }
          groups={ groups }
          unsaved={ unsaved }
        />
      ) : null }
      <div className="mt-auto flex flex-col gap-1">
        <WhatsNew slim side="right" className={ SLIM_ENTRY } />
        <a
          data-testid="wedocs-admin-feedback"
          href={ FEEDBACK }
          target="_blank"
          rel="noreferrer"
          title={ __( 'Feedback', 'wedocs' ) }
          className={ SLIM_ENTRY }
        >
          <MessageSquareMore aria-hidden="true" className="size-5" />
          <span className="sr-only">{ __( 'Feedback', 'wedocs' ) }</span>
        </a>
      </div>
    </SidebarContent>
  );
}

function Navigation( {
  menuSwitch,
}: {
  readonly menuSwitch?: JSX.Element;
} ): JSX.Element {
  const { urls, version } = useBoot();
  const all = useNav();
  const isPremium = ( { id }: { readonly id: string } ) => id === PREMIUM.id;
  // Its card says more than an entry. The strip of icons has the entry.
  const hasCard = all.some( ( { items } ) => items.some( isPremium ) );
  const groups = all
    .map( ( group ) => ( {
      ...group,
      items: group.items.filter( ( item ) => ! isPremium( item ) ),
    } ) )
    .filter( ( { items } ) => items.length );
  const unsaved = useUnsaved();
  const { setOpenMobile } = useSidebar();
  // On a phone the navigation is a sheet: choosing a screen closes it.
  const close = () => setOpenMobile( false );

  return (
    <SidebarContent className="gap-0 px-5 pt-8 pb-5">
      <div className="flex items-center justify-between gap-2">
        <Logo />
        { menuSwitch }
      </div>
      <div className="mt-7.5 mb-12 flex">
        <SiteSwitcher />
      </div>
      { /* A user with no weDocs capability has no entry to show, only the way out. */ }
      { groups.length ? (
        <NavMenu
          label={ __( 'weDocs', 'wedocs' ) }
          groups={ groups }
          unsaved={ unsaved }
          onNavigate={ close }
        />
      ) : null }
      <div className={ `mt-auto text-[13px] ${ hasCard ? 'pt-5' : 'pt-8' }` }>
        { hasCard ? (
          <div className="mb-4">
            <ProCard onNavigate={ close } />
          </div>
        ) : null }
        <a
          data-testid="wedocs-admin-exit"
          href={ urls.admin }
          className="flex min-h-9.5 items-center gap-2.5 rounded-sm px-3.5 outline-none hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring"
        >
          <ArrowLeft aria-hidden="true" className="size-4 rtl:rotate-180" />
          { __( 'Back to WordPress', 'wedocs' ) }
        </a>
        <a
          data-testid="wedocs-admin-help"
          href={ HELP.docs }
          target="_blank"
          rel="noreferrer"
          className="flex min-h-9.5 items-center gap-2.5 rounded-sm px-3.5 outline-none hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring"
        >
          <LifeBuoy aria-hidden="true" className="size-4" />
          { __( 'Help', 'wedocs' ) }
        </a>
        <div className="flex flex-wrap justify-between whitespace-nowrap">
          <WhatsNew
            side="right"
            className="flex min-h-9.5 items-center gap-2 rounded-sm ps-3.5 pe-2 outline-none hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring"
          />
          <a
            data-testid="wedocs-admin-feedback"
            href={ FEEDBACK }
            target="_blank"
            rel="noreferrer"
            className="flex min-h-9.5 items-center gap-2 rounded-sm px-2 outline-none hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring"
          >
            <MessageSquareMore aria-hidden="true" className="size-4" />
            { __( 'Feedback', 'wedocs' ) }
          </a>
        </div>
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

function Sidebar( props: MenuSwitchProps ): JSX.Element {
  const { isMobile, openMobile, setOpenMobile } = useSidebar();

  if ( ! isMobile ) {
    const slim = props.mode === 'wordpress';

    return (
      <LayoutSidebar
        collapsible="none"
        className={ `${ slim ? 'w-17' : 'w-66' } shrink-0 bg-transparent` }
      >
        { slim ? (
          <SlimNavigation { ...props } />
        ) : (
          <Navigation menuSwitch={ <MenuSwitch { ...props } /> } />
        ) }
      </LayoutSidebar>
    );
  }

  return (
    <>
      <div className="flex h-14 shrink-0 items-center gap-2 px-3">
        <SidebarTrigger
          data-testid="wedocs-admin-nav-open"
          aria-label={ __( 'Open navigation', 'wedocs' ) }
          aria-expanded={ openMobile }
          className="size-10 text-white hover:bg-sidebar-accent hover:text-white focus-visible:border-sidebar-ring focus-visible:ring-sidebar-ring"
        />
        <Logo />
      </div>
      <Sheet open={ openMobile } onOpenChange={ setOpenMobile }>
        <SheetContent
          data-testid="wedocs-admin-nav-sheet"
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
  const { offset, ...menu } = useMenuMode();
  useUnloadGuard( useUnsavedSettings() );

  return (
    <Layout
      namespace="wedocs"
      style={ { insetInlineStart: offset } }
      className="fixed end-0 w-auto top-(--wp-admin--admin-bar--height,0px) bottom-0 min-h-0 bg-sidebar text-sm text-foreground md:flex-row"
    >
      <TopLine />
      <Sidebar { ...menu } />
      <LayoutMain className="min-h-0 overflow-hidden md:my-3.5 md:me-3.5 md:rounded-3xl">
        <Notices />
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
