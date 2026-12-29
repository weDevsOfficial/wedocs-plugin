/** Finds an option in every panel of the settings, by its name, its explanation or its choices. */

import {
  InputGroup,
  InputGroupAddon,
  InputGroupInput,
} from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Search } from 'lucide-react';
import type { JSX, ReactNode } from 'react';
import { useState } from 'react';
import { Link } from 'react-router-dom';

import { count } from '@/shared/utils/numbers';
import type { Field, Settings } from '@/stores/settings';

import type { SettingsGroup } from './panels';

interface Hit {
  readonly id: string;
  readonly label: string;
  /** Name of the panel. The hit is the panel itself while it has no field. */
  readonly panel: string;
  readonly path: string;
  readonly field?: string;
}

const MOST = 12;

/**
 * What the words are in: first the names that have them, then the explanations.
 * @param words
 * @param panels   The groups of panels this user sees.
 * @param settings What the server says about the options.
 */
export function findSettings(
  words: string,
  panels: readonly SettingsGroup[],
  settings?: Settings
): readonly Hit[] {
  const parts = words.toLocaleLowerCase().split( /\s+/ ).filter( Boolean );
  const has = ( ...texts: readonly string[] ) => {
    const text = texts.join( ' ' ).toLocaleLowerCase();

    return parts.every( ( part ) => text.includes( part ) );
  };
  const byName: Hit[] = [];
  const byText: Hit[] = [];
  // The switch of the widget is in each of its panels.
  const seen = new Set< string >();

  if ( ! parts.length ) {
    return [];
  }

  for ( const { id, label, path, description } of panels.flatMap(
    ( { items } ) => items
  ) ) {
    if ( has( label ) ) {
      byName.push( { id, label, panel: label, path } );
    } else if ( has( label, description ) ) {
      byText.push( { id, label, panel: label, path } );
    }

    const fields = settings?.groups.find( ( group ) => group.id === id );

    for ( const field of fields?.fields ?? [] ) {
      const hit = {
        id: field.key,
        label: field.label,
        panel: label,
        path,
        field: field.key,
      };

      if ( field.readonly || seen.has( field.key ) ) {
        continue;
      }

      seen.add( field.key );

      if ( has( field.label ) ) {
        byName.push( hit );
      } else if (
        has(
          field.label,
          field.description,
          label,
          field.section ?? '',
          ...field.choices.map( ( choice ) => choice.label )
        )
      ) {
        byText.push( hit );
      }
    }
  }

  return [ ...byName, ...byText ];
}

/**
 * Brings an option into view. One that another option hides now is not
 * there: then it is that other one.
 * @param form
 * @param key
 * @param groups
 */
export function showField(
  form: HTMLElement,
  key: string,
  groups: readonly { readonly fields: readonly Field[] }[]
): void {
  const fields = groups.flatMap( ( group ) => group.fields );
  let wanted: string | undefined = key;
  let element: HTMLElement | undefined;

  for ( let step = 0; wanted && ! element && step < 5; step++ ) {
    const name: string = wanted;

    element = [
      ...form.querySelectorAll< HTMLElement >( '[data-field]' ),
    ].find( ( { dataset } ) => dataset.field === name );
    wanted = Object.keys(
      fields.find( ( field ) => field.key === name )?.show_if ?? {}
    ).at( -1 );
  }

  if ( ! element ) {
    return;
  }

  element.scrollIntoView( { block: 'center' } );
  element
    .querySelector< HTMLElement >(
      'button:not(:disabled), input:not(:disabled), select, textarea, a[href]'
    )
    ?.focus( { preventScroll: true } );
}

export function SettingsSearch( {
  panels,
  settings,
  children,
}: {
  readonly panels: readonly SettingsGroup[];
  readonly settings?: Settings;
  /** The list of panels, while nothing is searched for. */
  readonly children: ReactNode;
} ): JSX.Element {
  const [ words, setWords ] = useState( '' );
  const label = __( 'Search settings', 'wedocs' );
  const hits = findSettings( words, panels, settings );
  const shown = hits.slice( 0, MOST );
  let result: string = __( 'No setting matches. Try another word.', 'wedocs' );

  if ( hits.length > MOST ) {
    result = sprintf(
      /* translators: 1: number of settings in the list, 2: number of settings that match. */
      __( 'The first %1$s of %2$s settings', 'wedocs' ),
      count( MOST ),
      count( hits.length )
    );
  } else if ( hits.length ) {
    result = sprintf(
      /* translators: %s: number of settings. */
      _n( '%s setting', '%s settings', hits.length, 'wedocs' ),
      count( hits.length )
    );
  }

  return (
    <>
      <InputGroup className="mb-2 h-10 bg-card shadow-none">
        <InputGroupInput
          data-testid="wedocs-settings-search"
          type="search"
          aria-label={ label }
          placeholder={ label }
          value={ words }
          onChange={ ( event ) => setWords( event.target.value ) }
          className="h-full ps-3 text-sm"
        />
        <InputGroupAddon align="inline-end" className="pe-3">
          <Search aria-hidden="true" className="size-4.5" />
        </InputGroupAddon>
      </InputGroup>
      <p
        role="status"
        data-testid="wedocs-settings-found"
        className="px-3 pb-2 text-[13px] text-muted-foreground empty:hidden"
      >
        { words.trim() ? result : null }
      </p>
      { words.trim() ? (
        <ul>
          { shown.map( ( { id, label: name, panel, path, field } ) => (
            <li key={ `${ path } ${ id }` }>
              <Link
                data-testid={ `wedocs-settings-hit-${ id }` }
                to={ path }
                state={ field ? { field } : null }
                onClick={ () => setWords( '' ) }
                className="block rounded-md px-3 py-2 outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
              >
                <span className="block text-sm font-medium leading-5.5">
                  { name }
                </span>
                { field ? (
                  <span className="block text-[13px] text-muted-foreground">
                    { panel }
                  </span>
                ) : null }
              </Link>
            </li>
          ) ) }
        </ul>
      ) : (
        children
      ) }
    </>
  );
}
