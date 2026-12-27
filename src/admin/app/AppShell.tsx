/**
 * The frame around every screen: the grey page of wp-admin, beside the menu of
 * WordPress, which is the only menu there is.
 */

import { Layout, LayoutMain } from '@wedevs/plugin-ui';
import { useSelect } from '@wordpress/data';
import type { JSX } from 'react';
import { Outlet, useLocation } from 'react-router-dom';

import { Notices } from '@/features/notices/Notices';
import { useUnloadGuard } from '@/shared/hooks/useUnloadGuard';
import { settingsStore } from '@/stores/settings';

import { ErrorBoundary } from './ErrorBoundary';
import { TopLine } from './TopLine';
import { useMenuEntry } from './useMenuEntry';
import { useMenuWidth } from './useMenuWidth';

/** Changes in Settings stay while other screens are open; only leaving the page loses them. */
const useUnsavedSettings = (): boolean =>
  useSelect(
    ( select ) => Object.keys( select( settingsStore ).getDraft() ).length > 0,
    []
  );

export function AppShell(): JSX.Element {
  const { pathname } = useLocation();
  // A new screen replays the entrance; a panel inside Settings or a section of the docs does not.
  const screen = pathname.split( '/' )[ 1 ]?.replace( /^section$/, '' );
  const offset = useMenuWidth();
  useMenuEntry();
  useUnloadGuard( useUnsavedSettings() );

  return (
    <Layout
      namespace="wedocs"
      style={ { insetInlineStart: offset } }
      className="fixed end-0 w-auto top-(--wp-admin--admin-bar--height,0px) bottom-0 min-h-0 bg-background text-sm text-foreground"
    >
      <TopLine />
      <LayoutMain className="min-h-0 overflow-hidden bg-background">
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
