/**
 * What every screen renders inside: plugin-ui's theme, which writes the
 * design tokens on its `.pui-root` element, and the toaster.
 */

import { ThemeProvider, Toaster } from '@wedevs/plugin-ui';
import type { ThemeTokens } from '@wedevs/plugin-ui';
import type { JSX, ReactNode } from 'react';

/** weDocs on top of plugin-ui's default light theme: the brand colour and its tints. */
const tokens: ThemeTokens = {
  primary: 'oklch(0.5106 0.2301 276.97)',
  primaryForeground: 'oklch(1 0 0)',
  accent: 'oklch(0.962 0.018 272.31)',
  accentForeground: 'oklch(0.4568 0.2146 277.02)',
  ring: 'oklch(0.5106 0.2301 276.97)',
  // 4.8:1 on the wp-admin grey and 5.5:1 on white.
  mutedForeground: 'oklch(0.52 0 0)',
  sidebar: 'oklch(1 0 0)',
  sidebarAccent: 'oklch(0.962 0.018 272.31)',
  sidebarAccentForeground: 'oklch(0.4568 0.2146 277.02)',
  sidebarRing: 'oklch(0.5106 0.2301 276.97)',
  // wp-admin's own font, so the app reads as part of the dashboard.
  fontSans:
    '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif',
  radius: '0.5rem',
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
      { children }
      <Toaster position="bottom-right" />
    </ThemeProvider>
  );
}
