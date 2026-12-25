/**
 * Publishes the app's shared layer as `window.wedocs`.
 *
 * weDocs Pro renders inside this app: its screens are routes this router
 * mounts. That only works when both plugins run the same instance of the
 * design system, the router, the `wedocs/me` store and the request layer. A
 * second bundled copy fails quietly: toasts go to a toaster nothing mounted,
 * `useCan` reads an empty store, `request()` loses its middlewares and router
 * hooks throw outside a router. So free publishes one instance of each and
 * Pro builds against it with webpack externals.
 *
 * This is a published contract, pinned by `tests/js/runtime.test.ts`. Adding
 * to it is free; renaming or removing a key breaks installed add-ons.
 */

import * as ui from '@wedevs/plugin-ui';

// An add-on reads the docs by the name of their store, also on a screen that
// opens before the one of the docs has loaded.
import '@/stores/docs';

import * as components from './components';
import * as filters from './filters';
import * as hooks from './hooks';
import * as icons from './icons';
import * as router from './router';
import * as utils from './utils';

/**
 * One key per module beside this file, `ui` being the design system, already
 * themed by this app. Pro imports each as `@wedocs/<key>` and gets its types
 * from the module.
 */
const runtime = { ui, components, filters, hooks, icons, router, utils };

export type WedocsRuntime = typeof runtime;

export function exposeRuntime(): void {
  window.wedocs = runtime;
}
