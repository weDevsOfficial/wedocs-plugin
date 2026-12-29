/**
 * Settings: the list of panels beside the open panel.
 *
 * On a phone the two do not fit side by side, so `/settings` shows the list
 * and a panel's own address shows the panel, with a link back to the list.
 */

import { Card } from '@wedevs/plugin-ui';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { ArrowLeft } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { JSX } from 'react';
import { Outlet, useLocation } from 'react-router-dom';

import { ProLocked } from '@/features/pro-preview/ProLocked';
import { SettingsSample } from '@/features/pro-preview/settings-samples';
import { HEADER_PILL } from '@/shared/components/HeaderMenu';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { ProBadge } from '@/shared/components/ProBadge';
import { useBoot } from '@/shared/hooks/useBoot';
import { NavMenu } from '@/shared/nav/NavMenu';
import { settingsStore } from '@/stores/settings';

import { DEFAULT_PANEL } from './panels';
import type { SettingsGroup, SettingsPanel } from './panels';
import { SettingsForm } from './SettingsForm';
import { SettingsSearch } from './SettingsSearch';
import { ShortcodeHelp } from './ShortcodeHelp';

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
        description={ __(
          'Set up your docs, the assistant widget and how it all looks.',
          'wedocs'
        ) }
      />
      <PageBody>
        { /* One card holds the list and the open panel. plugin-ui's card cuts off what is outside it, and Save could not stay in view. */ }
        <Card className="gap-0 overflow-visible py-0 shadow-card ring-0 lg:flex-row">
          <aside
            className={ `border-border p-2 lg:block lg:w-72 lg:shrink-0 lg:border-e ${
              onList ? '' : 'hidden'
            }` }
          >
            <div
              ref={ showCurrent }
              // It stays beside a long panel. 4rem: the admin bar, and the space above and below.
              className="lg:sticky lg:top-0 lg:max-h-[calc(100dvh-4rem)] lg:overflow-y-auto"
            >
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
              </SettingsSearch>
            </div>
          </aside>
          <div
            className={ `min-w-0 flex-1 ${ onList ? 'hidden lg:block' : '' }` }
          >
            <LinkButton
              data-testid="wedocs-settings-back"
              variant="ghost"
              className={ `mx-4 mt-4 lg:hidden ${ HEADER_PILL }` }
              to="/settings"
            >
              <ArrowLeft aria-hidden="true" className="rtl:rotate-180" />
              { __( 'All settings', 'wedocs' ) }
            </LinkButton>
            <Outlet />
          </div>
        </Card>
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

  const pane = useRef< HTMLDivElement >( null );
  const wanted = ( useLocation().state as { field?: string } | null )?.field;

  // The list stays beside a long panel, so another one can be opened from far down in it.
  useEffect( () => {
    const area = pane.current?.closest( '[data-scroll-area]' );

    // An option from the search is brought into view by the form.
    if ( area && ! wanted ) {
      area.scrollTop = 0;
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps -- only when another panel opens.
  }, [ panel.id ] );

  return (
    <div ref={ pane }>
      <div className="px-4 pt-5 sm:px-6">
        <h2 className="flex flex-wrap items-center gap-2.5 text-lg font-semibold leading-7 text-foreground">
          { panel.label }
          { locked ? <ProBadge /> : null }
        </h2>
        <p className="mt-0.5 text-sm leading-6 text-muted-foreground">
          { panel.description }
        </p>
      </div>
      { locked ? (
        <div className="px-4 py-5 sm:px-6">
          <Card className="gap-0 border border-border py-0 shadow-none ring-0">
            <ProLocked label={ panel.label }>
              <SettingsSample id={ panel.id } />
            </ProLocked>
          </Card>
        </div>
      ) : (
        body
      ) }
    </div>
  );
}
