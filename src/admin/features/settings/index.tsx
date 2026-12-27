/**
 * Settings: the list of panels beside the open panel.
 *
 * On a phone the two do not fit side by side, so `/settings` shows the list
 * and a panel's own address shows the panel, with a link back to the list.
 */

import { Card } from '@wedevs/plugin-ui';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { ArrowLeft, ArrowRightLeft } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { JSX } from 'react';
import { Link, Outlet, useLocation } from 'react-router-dom';

import { ProLocked } from '@/features/pro-preview/ProLocked';
import { SettingsSample } from '@/features/pro-preview/settings-samples';
import { HEADER_PILL } from '@/shared/components/HeaderMenu';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { ProBadge } from '@/shared/components/ProBadge';
import { useBoot } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';
import { NavMenu } from '@/shared/nav/NavMenu';
import { settingsStore } from '@/stores/settings';

import { DEFAULT_PANEL } from './panels';
import type { SettingsGroup, SettingsPanel } from './panels';
import { SettingsForm } from './SettingsForm';
import { SettingsSearch } from './SettingsSearch';
import { ShortcodeHelp } from './ShortcodeHelp';

// `NavMenu` is drawn for the dark frame. On a card its colours are the light ones.
const ON_LIGHT =
  '[--sidebar-accent-foreground:var(--foreground)] [--sidebar-accent:var(--muted)] [--sidebar-border:var(--border)] [--sidebar-foreground:var(--foreground)] [--sidebar-ring:var(--ring)]';

// The list scrolls by itself when it is higher than the screen, and an address can open a panel far down in it.
const showCurrent = ( list: HTMLElement | null ): void =>
  list
    ?.querySelector( '[aria-current="page"]' )
    ?.scrollIntoView( { block: 'nearest' } );

export default function SettingsPage( {
  groups,
}: {
  readonly groups: readonly SettingsGroup[];
} ): JSX.Element {
  const { pathname } = useLocation();
  const { canMigrate } = useBoot();
  const canOpenMigration = useCan( CAPS.MANAGE_MIGRATION );
  const { settings, draft } = useSelect( ( select ) => {
    const store = select( settingsStore );
    return { settings: store.getSettings(), draft: store.getDraft() };
  }, [] );
  const onList = pathname.replace( /\/$/, '' ) === '/settings';
  // `/settings` shows the first panel beside the list at desktop width (Tailwind's
  // `lg`), so the list lights it there. On a phone it shows the list alone.
  const fallbackId = window.matchMedia( '(min-width: 64rem)' ).matches
    ? DEFAULT_PANEL
    : undefined;

  return (
    <>
      <PageHeader
        title={ __( 'Settings', 'wedocs' ) }
        description={ __( 'How weDocs works on this site.', 'wedocs' ) }
      />
      <PageBody>
        <div className="grid items-start gap-6 lg:grid-cols-[21rem_minmax(0,1fr)]">
          <Card
            // It stays beside a long panel. 14.25rem: the header, and the space above and below.
            className={ `gap-0 p-3 shadow-card ring-0 lg:sticky lg:top-0 lg:max-h-[calc(100dvh-14.25rem)] lg:overflow-y-auto ${ ON_LIGHT } ${
              onList ? '' : 'hidden lg:flex'
            }` }
          >
            <div ref={ showCurrent }>
              <SettingsSearch panels={ groups } settings={ settings }>
                <NavMenu
                  label={ __( 'Settings', 'wedocs' ) }
                  groups={ groups }
                  fallbackId={ fallbackId }
                  unsaved={ settings?.groups
                    .filter( ( { fields } ) =>
                      fields.some( ( { key } ) => key in draft )
                    )
                    .map( ( { id } ) => id ) }
                />
                { canOpenMigration && ! canMigrate ? (
                  <Link
                    data-testid="wedocs-settings-migration"
                    to="/migrate"
                    className="mt-5 flex min-h-9.5 items-center gap-2.5 rounded-sm border-t px-3.5 pt-3 text-sm text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
                  >
                    <ArrowRightLeft aria-hidden="true" className="size-4" />
                    { __( 'Migrate from another plugin', 'wedocs' ) }
                  </Link>
                ) : null }
              </SettingsSearch>
            </div>
          </Card>
          <div className={ `min-w-0 ${ onList ? 'hidden lg:block' : '' }` }>
            <LinkButton
              data-testid="wedocs-settings-back"
              variant="ghost"
              className={ `mb-4 lg:hidden ${ HEADER_PILL }` }
              to="/settings"
            >
              <ArrowLeft aria-hidden="true" className="rtl:rotate-180" />
              { __( 'All settings', 'wedocs' ) }
            </LinkButton>
            <Outlet />
          </div>
        </div>
      </PageBody>
    </>
  );
}

// One panel: its heading, then its options, or the Pro notice while the panel
// needs weDocs Pro.
export function SettingsPanelPage( {
  panel,
}: {
  readonly panel: SettingsPanel;
} ): JSX.Element {
  const { isPro } = useBoot();
  const locked = panel.pro && ! isPro;
  const body =
    panel.id === 'shortcodes' ? (
      <ShortcodeHelp />
    ) : (
      // Keyed, so the errors of one panel do not follow to the next.
      <SettingsForm key={ panel.id } group={ panel.id } title={ panel.label } />
    );

  const card = useRef< HTMLDivElement >( null );
  const wanted = ( useLocation().state as { field?: string } | null )?.field;

  // The list stays beside a long panel, so another one can be opened from far down in it.
  useEffect( () => {
    const area = card.current?.closest( '[data-scroll-area]' );

    // An option from the search is brought into view by the form.
    if ( area && ! wanted ) {
      area.scrollTop = 0;
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps -- only when another panel opens.
  }, [ panel.id ] );

  return (
    <div ref={ card }>
      { /* plugin-ui's card cuts off what is outside it, and Save could not stay in view. */ }
      <Card className="gap-0 overflow-visible py-0 shadow-card ring-0">
        <div className="flex flex-wrap items-start justify-between gap-4 border-b border-border px-6 py-5">
          <div className="min-w-0">
            <div className="flex flex-wrap items-center gap-2">
              <h2 className="text-lg font-semibold leading-7 text-foreground">
                { panel.label }
              </h2>
              { locked ? <ProBadge /> : null }
            </div>
            <p className="mt-1 text-sm leading-6 text-muted-foreground">
              { panel.description }
            </p>
          </div>
        </div>
        { locked ? (
          <ProLocked label={ panel.label }>
            <SettingsSample id={ panel.id } />
          </ProLocked>
        ) : (
          body
        ) }
      </Card>
    </div>
  );
}
