/** Without weDocs Pro each of its settings panels shows what it looks like. */

import { lockedFields } from '@/features/pro-preview/locked-fields';
import { SettingsSample } from '@/features/pro-preview/settings-samples';
import { SETTINGS_PANELS } from '@/features/settings/panels';

import { render } from './render';

const panels = SETTINGS_PANELS.flatMap( ( { items } ) => items );

test.each( panels.filter( ( { pro } ) => pro ).map( ( { id } ) => id ) )(
  'the panel %s has a picture that nobody can use',
  async ( id ) => {
    const app = await render( <SettingsSample id={ id } /> );

    expect( app.textContent ).not.toBe( '' );
    expect( app.querySelector( '[aria-hidden="true"]' ) ).not.toBeNull();
    expect(
      app.querySelector( 'a, button, input, select, textarea, [tabindex]' )
    ).toBeNull();
  }
);

test.each( [
  [ 'general.docs_home', 7, [ 'general.docs_url_structure' ] ],
  [
    'ai.providers.google.selected_model',
    'gemini-2.5-flash',
    [ 'ai.image_analysis.enabled' ],
  ],
  [
    'templates.home',
    'cards',
    [ 'layout.column', 'general.collapse_articles' ],
  ],
  [ 'templates.home', 'directory', [] ],
  [
    'templates.article',
    'classic',
    [
      'templates.copy_page',
      'templates.ask_ai',
      'templates.font_size',
      'templates.ai_summary',
      'templates.contributors',
      'templates.progress',
    ],
  ],
  [ 'templates', undefined, [ 'templates.scheme', 'templates.scheme_switch' ] ],
  [ 'general.print', 'on', [] ],
] )(
  'after %s with %s stand the options of Pro, and all one can do is ask for them',
  async ( after, value, keys ) => {
    const app = await render( <>{ lockedFields( after, value ) }</> );

    expect(
      [ ...app.querySelectorAll( '[data-testid]' ) ].map( ( row ) =>
        row.getAttribute( 'data-testid' )
      )
    ).toEqual(
      keys.flatMap( ( key ) => [
        `wedocs-setting-${ key }-locked`,
        `wedocs-setting-${ key }-upgrade`,
      ] )
    );
    expect(
      app.querySelectorAll( 'a, button, input, select, textarea, [tabindex]' )
    ).toHaveLength( keys.length );
  }
);
