/** Without weDocs Pro each of its settings panels shows what it looks like. */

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
