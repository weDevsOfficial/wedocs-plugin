/** The search over all settings, and the way from a hit to its option. */

import { findSettings, showField } from '@/features/settings/SettingsSearch';
import type { SettingsGroup } from '@/features/settings/panels';
import type { Field, Settings } from '@/stores/settings';

const field = ( key: string, label: string, more: object = {} ) =>
  ( {
    key,
    label,
    type: 'switch',
    description: '',
    choices: [],
    schema: {},
    default: 'on',
    readonly: false,
    ...more,
  } ) as unknown as Field;

const panel = ( id: string, label: string ) => ( {
  id,
  label,
  path: `/settings/${ id }`,
  description: '',
} );

const PANELS = [
  { id: 'a', items: [ panel( 'general', 'General' ), panel( 'w', 'Widget' ) ] },
] as unknown as readonly SettingsGroup[];

const settings = {
  groups: [
    {
      id: 'general',
      fields: [
        field( 'print', 'Printing', { description: 'A button on articles.' } ),
        field( 'mail', 'Email address' ),
        field( 'secret', 'Email of the owner', { readonly: true } ),
      ],
    },
    {
      id: 'w',
      fields: [
        field( 'on', 'Assistant' ),
        field( 'size', 'Font size', {
          show_if: { on: [ 'on' ] },
          choices: [ { value: 'lg', label: '18 px' } ],
        } ),
      ],
    },
    { id: 'hidden', fields: [ field( 'x', 'Email for nobody' ) ] },
  ],
} as unknown as Settings;

const keys = ( words: string ) =>
  findSettings( words, PANELS, settings ).map( ( { id } ) => id );

test( 'it finds names, explanations, choices and panels, names first', () => {
  expect( keys( '  ' ) ).toEqual( [] );
  expect( keys( 'widget' )[ 0 ] ).toBe( 'w' );
  expect( keys( 'BUTTON articles' ) ).toEqual( [ 'print' ] );
  expect( keys( '18 px' ) ).toEqual( [ 'size' ] );
  expect( keys( 'nothing like it' ) ).toEqual( [] );
} );

test( 'it does not name what this user may not see', () => {
  expect( keys( 'email' ) ).toEqual( [ 'mail' ] );
} );

test( 'an option that is hidden now leads to the one that hides it', () => {
  const form = document.createElement( 'form' );
  form.innerHTML =
    '<div data-field="on"><button type="button">On</button></div>';
  document.body.append( form );
  const seen = jest.fn();
  Element.prototype.scrollIntoView = seen;

  showField( form, 'size', settings.groups );

  expect( seen ).toHaveBeenCalledTimes( 1 );
  expect( form.querySelector( 'button' )!.matches( ':focus' ) ).toBe( true );
} );
