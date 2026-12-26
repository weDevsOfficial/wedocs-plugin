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
  background: '#F6F7F8',
  foreground: '#111111',
  card: '#FFFFFF',
  cardForeground: '#111111',
  popover: '#FFFFFF',
  popoverForeground: '#111111',
  primary: '#413DFA',
  primaryForeground: '#FFFFFF',
  // The dark pills.
  secondary: '#282727',
  secondaryForeground: '#FFFFFF',
  // The soft grey of the search field and the header pills.
  muted: '#F2F2F2',
  mutedForeground: '#626262',
  accent: '#ECEBFF',
  accentForeground: '#2D29C7',
  border: '#E9E9EB',
  input: '#E9E9EB',
  ring: '#413DFA',
  // Numbers that matter. Darker than a status dot: it has to read as text on white.
  success: '#0B7F1F',

  // The frame around the content panel and the navigation in it.
  sidebar: '#111111',
  sidebarForeground: '#C2C2C2',
  sidebarAccent: '#282727',
  sidebarAccentForeground: '#FFFFFF',
  sidebarBorder: '#2D2D2D',
  // The brand blue is too dark to see as a focus ring on the frame.
  sidebarRing: '#9C99FF',

  // A card while it is dragged, and the dashes of where it can land.
  lifted: '#D3D2FF',
  dashes: '#B6B6B6',

  statusPublish: '#55CA2E',
  statusDraft: '#BF3DF8',
  statusPrivate: '#3C40F4',
  statusPending: '#F5A623',

  // The one place that names the font; its files are in `styles/fonts.css`.
  // After it the system fonts, for the scripts it does not cover.
  fontSans:
    '"Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", "Noto Sans", sans-serif',
  radius: '12px',
};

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
      <Toaster position="top-center" />
    </ThemeProvider>
  );
}
