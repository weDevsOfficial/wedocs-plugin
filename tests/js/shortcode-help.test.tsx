/** The Shortcodes panel: what it lists, how an add-on adds to it, and copying. */

import { addFilter, removeFilter } from '@wordpress/hooks';
import { act } from 'react';

import { Providers } from '@/app/Providers';
import { ShortcodeHelp } from '@/features/settings/ShortcodeHelp';
import { FREE, writeShortcode } from '@/features/settings/shortcodes';
import type { Shortcode } from '@/features/settings/ShortcodeHelp';
import { FILTERS } from '@/shared/filters';

import { render, waitForText } from './render';

const open = () =>
  render(
    <Providers>
      <ShortcodeHelp />
    </Providers>
  );

const setClipboard = ( clipboard?: { writeText: jest.Mock } ) =>
  Object.defineProperty( window.navigator, 'clipboard', {
    configurable: true,
    value: clipboard,
  } );

test( 'lists what is registered: the one of Pro only while Pro runs', async () => {
  expect( ( await open() ).textContent ).not.toContain( 'wedocs_changelog' );

  window.wedocsBoot = { ...window.wedocsBoot!, isPro: true };
  expect( ( await open() ).textContent ).toContain( '[wedocs_changelog' );
  window.wedocsBoot = { ...window.wedocsBoot!, isPro: false };
} );

test( 'an add-on adds its own through the filter', async () => {
  addFilter( FILTERS.SHORTCODES, 'test', ( list: Shortcode[] ) => [
    ...list,
    {
      tag: 'extra',
      plan: 'pro',
      title: 'Extra',
      description: 'More',
      example: '[extra]',
    },
  ] );
  expect( ( await open() ).textContent ).toContain( '[extra]' );
  removeFilter( FILTERS.SHORTCODES, 'test' );
} );

test( 'copies the example, also on a site without https, and says when it could not', async () => {
  const app = await open();
  const copy = () =>
    act( async () =>
      app
        .querySelector< HTMLElement >(
          '[aria-label="Copy the shortcode wedocs"]'
        )!
        .click()
    );

  const writeText = jest.fn().mockResolvedValue( undefined );
  setClipboard( { writeText } );
  await copy();
  expect( writeText ).toHaveBeenCalledWith( '[wedocs]' );

  setClipboard();
  document.execCommand = jest.fn( () => {
    const field = document.querySelector( 'textarea' )!;
    return field.value === '[wedocs]';
  } );
  await copy();
  expect( document.execCommand ).toHaveBeenCalledWith( 'copy' );
  expect( document.querySelector( 'textarea' ) ).toBeNull();

  document.execCommand = jest.fn( () => false );
  await copy();
  await waitForText( document.body, 'Your browser did not allow it.' );
} );

test( 'the shortcode has what was chosen, and nothing that could end it', () => {
  const [ docs, faq ] = FREE;

  expect( writeShortcode( docs, {} ) ).toBe( '[wedocs]' );
  expect(
    writeShortcode( docs, {
      template: 'tiles',
      heading: ' "Hi" [b]<i> ',
      include: [
        { id: 4, title: 'A' },
        { id: 7, title: 'B' },
      ],
      exclude: [],
      items: 5,
      col: '',
      more: undefined,
    } )
  ).toBe( '[wedocs template="tiles" heading="Hi bi" include="4,7" items="5"]' );
  expect( writeShortcode( faq, { group: [ 'a', 'b' ] } ) ).toBe(
    '[wedocs_faq group="a,b"]'
  );
  expect(
    writeShortcode( { ...docs, tag: 'x', example: '[x y="1"]' }, {} )
  ).toBe( '[x y="1"]' );
} );
