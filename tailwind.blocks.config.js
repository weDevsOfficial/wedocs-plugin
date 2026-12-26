/** @type {import('tailwindcss').Config} */

// Config for the four block stylesheets that carry Tailwind utilities
// (Breadcrumb, Sidebar, DocNavigation, QuickSearch). Loaded through `@config`
// from each of them.
//
// `important` scopes every utility to the weDocs container. `darkMode` gates
// `dark:` behind a `.dark` class that weDocs never sets, so a system in dark
// mode does not turn the blocks dark. The stylesheets are meant to scan the
// block sources and the front-end templates only, never the admin app under src/, so
// a block ships the utilities the blocks use instead of every class the admin
// app uses. Tailwind 4 still auto-detects sources project-wide on top of this
// list, so each stylesheet also carries `@source not` exclusions for the admin
// app; the globs here keep the JS config truthful for tooling.
const rootClass = '.wedocs-document';

module.exports = {
  important: rootClass,
  darkMode: 'class',
  content: [
    './src/blocks/**/*.{js,jsx,php,html}',
    './templates/block-templates/**/*.html',
    './templates/*.php',
    './templates/modals/**/*.php',
  ],
  theme: {
    extend: {},
  },
};
