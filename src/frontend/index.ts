/**
 * The runtime of the site frontend. It finds the parts PHP has printed and
 * loads the file of each; dialogs load when they are first opened.
 *
 * `window.wedocs.frontend` is a published contract: weDocs Pro draws its parts
 * with this kit. Adding to it is free; renaming or removing a key breaks
 * installed add-ons.
 */
import './publicPath';
import './styles/site.css';

import { openHelp, openSearch } from './dialogs/open';
import * as kit from './kit';
import { SearchField, target, useDocsHome } from './parts/home/shared';
import { mount, register } from './mount';
import { usePartPages } from './pages';
import { request } from './request';
import { useSearch } from './search';

const frontend = {
  kit,
  mount,
  register,
  request,
  useSearch,
  usePartPages,
  openSearch,
  openHelp,
  /** For a template of the docs home. */
  home: { SearchField, target, useDocsHome },
};

export type WedocsFrontend = typeof frontend;

const scope = window as unknown as {
  wedocs?: { frontend?: WedocsFrontend };
};

scope.wedocs = { ...scope.wedocs, frontend };

// The script is deferred. A plugin that moves it into the head can still run it early.
if ( document.readyState === 'loading' ) {
  document.addEventListener( 'DOMContentLoaded', () => mount() );
} else {
  mount();
}
