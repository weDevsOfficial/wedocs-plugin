/**
 * What every screen renders inside: plugin-ui's theme, which writes the
 * design tokens on its `.pui-root` element, and the toaster.
 */

import { ThemeProvider, Toaster } from '@wedevs/plugin-ui';
import type { ThemeTokens } from '@wedevs/plugin-ui';
import { isRTL } from '@wordpress/i18n';
import type { JSX, ReactNode } from 'react';

import { DirectionProvider } from './direction';

/**
 * The look of the app, on top of plugin-ui's default light theme. `app.css`
 * maps each token to a Tailwind colour (`bg-lifted`, `text-success`).
 */
const tokens: ThemeTokens = {
  // The grey of wp-admin, with white cards on it.
  background: '#F0F0F1',
  foreground: '#101828',
  card: '#FFFFFF',
  cardForeground: '#3B3F4A',
  popover: '#FFFFFF',
  popoverForeground: '#364153',
  primary: '#4F39F6',
  primaryForeground: '#FFFFFF',
  // Counts, initials and the page that is open: a tint of the primary colour.
  secondary: '#E0E7FF',
  secondaryForeground: '#432DD7',
  muted: '#F3F4F6',
  // A shade darker than it was: small text has to read on the grey page too.
  mutedForeground: '#596171',
  accent: '#EEF2FF',
  accentForeground: '#432DD7',
  border: '#E5E7EB',
  input: '#D1D5DC',
  ring: '#4F39F6',
  // Darker than a status dot: it has to read as text on white.
  success: '#0B7F1F',

  // The list of the settings is a sidebar of plugin-ui.
  sidebar: '#FFFFFF',
  sidebarForeground: '#101828',
  sidebarAccent: '#EEF2FF',
  sidebarAccentForeground: '#432DD7',
  sidebarBorder: '#E5E7EB',
  sidebarRing: '#4F39F6',

  // A card while it is dragged, the same where it cannot be dropped, and the dashes of where it can land.
  lifted: '#E0E7FF',
  refused: '#FFD9D9',
  dashes: '#99A1AF',

  statusPublish: '#55CA2E',
  statusDraft: '#BF3DF8',
  statusPrivate: '#3C40F4',
  statusPending: '#F5A623',

  // The one place that names the font; its files are in `styles/fonts.css`.
  // After it the system fonts, for the scripts it does not cover.
  fontSans:
    '"Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", "Noto Sans", sans-serif',
  radius: '6px',
};

// The bar with Save and the one with the pages are at the bottom of a screen.
const ABOVE_BOTTOM_BAR = { bottom: 80 };

export function Providers( {
  children,
}: {
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    // The app has one scheme. `storageKey` off keeps a scheme another
    // plugin-ui app saved from being read back here.
    <ThemeProvider
      pluginId="wedocs"
      tokens={ tokens }
      mode="light"
      storageKey={ false }
    >
      <DirectionProvider direction={ isRTL() ? 'rtl' : 'ltr' }>
        { children }
      </DirectionProvider>
      <Toaster
        position="bottom-right"
        offset={ ABOVE_BOTTOM_BAR }
        mobileOffset={ ABOVE_BOTTOM_BAR }
        toastOptions={ { classNames: { error: 'text-destructive!' } } }
      />
    </ThemeProvider>
  );
}
