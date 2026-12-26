/**
 * Every JS filter and slot name of the admin app.
 *
 * A name used with `applyFilters` or `addFilter` anywhere in `src/admin`
 * comes from here; `tests/js/source-rules.test.ts` fails on a string literal.
 * These names are a published contract with the Pro add-on: adding one is
 * free, renaming or removing one breaks installed add-ons.
 */

export const FILTERS = {
  /** `AppRoute[]`: the route table, applied once when the router is built. */
  ROUTES: 'wedocs.routes',
  /** `NavGroup[]`: the sidebar navigation. */
  NAV_GROUPS: 'wedocs.nav.groups',
  /** `SettingsGroup[]`: the panels of the Settings screen. */
  SETTINGS_PANELS: 'wedocs.settings.panels',
  /** `ReactNode[]`, with the id of a settings panel: what goes under its form. */
  SETTINGS_PANEL_AFTER: 'wedocs.settings.panel_after',
  /** `ReactNode`, with the id of a settings panel: a picture of what its options do, beside them. */
  SETTINGS_PANEL_PREVIEW: 'wedocs.settings.panel_preview',
  /** `Shortcode[]`: what the Shortcodes panel explains. */
  SHORTCODES: 'wedocs.settings.shortcodes',
  /** `DocAction[]`, with a `DocItem`: the menu of a doc, a section or an article. Applied by the docs screen. */
  DOC_ROW_ACTIONS: 'wedocs.docs.row_actions',
  /** `ReactNode[]`, with a `DocItem`: marks beside its title. Applied by the docs screen. */
  DOC_TREE_BADGES: 'wedocs.docs.tree_badges',
  /** Sections of the dashboard. Applied by the dashboard screen. */
  DASHBOARD_SECTIONS: 'wedocs.dashboard.sections',
} as const;
