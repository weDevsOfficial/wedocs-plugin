/**
 * Every JS filter and slot name of the admin app.
 *
 * A name used with `applyFilters` or `addFilter` anywhere in `src/admin`
 * comes from here; `tests/js/filters.test.ts` fails on a string literal.
 * These names are a published contract with the Pro add-on: adding one is
 * free, renaming or removing one breaks installed add-ons.
 */

export const FILTERS = {
  /** `AppRoute[]`: the route table, applied once when the router is built. */
  ROUTES: 'wedocs.routes',
  /** `NavGroup[]`: the sidebar navigation. */
  NAV_GROUPS: 'wedocs.nav.groups',
  /** `SettingsPanel[]`: the panels of the Settings screen. */
  SETTINGS_PANELS: 'wedocs.settings.panels',
  /** `Shortcode[]`: what the Shortcodes panel explains. */
  SHORTCODES: 'wedocs.settings.shortcodes',
  /** Actions in a doc row's menu. Applied by the docs screen. */
  DOC_ROW_ACTIONS: 'wedocs.docs.row_actions',
  /** Badges beside a title in the docs tree. Applied by the docs screen. */
  DOC_TREE_BADGES: 'wedocs.docs.tree_badges',
  /** Sections of the dashboard. Applied by the dashboard screen. */
  DASHBOARD_SECTIONS: 'wedocs.dashboard.sections',
} as const;
