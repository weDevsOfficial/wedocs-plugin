/** Templates to choose from, each with a small drawing. Those only Pro has open the window about it. */

import { cn } from '@wedevs/plugin-ui';
import { useSelect } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';
import type { JSX } from 'react';

import { ProBadge } from '@/shared/components/ProBadge';
import { useUpgrade } from '@/shared/components/Upgrade';
import { showsPro, useBoot } from '@/shared/hooks/useBoot';
import { settingsStore } from '@/stores/settings';

import type { ControlProps } from './SettingsField';
import { TemplateThumb } from './TemplateThumb';

/** Light, dark, or as the device of the reader. */
export type Look = 'light' | 'dark' | 'auto';

const CARD =
  'relative block overflow-hidden rounded-xl border bg-card text-start transition-shadow';
const NAME = 'block px-3 py-2.5 text-sm font-medium leading-5 text-foreground';

export function TemplateControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  const kind = field.key.replace( 'templates.', '' );
  const { id, disabled, ...rest } = aria;
  const upgrade = useUpgrade();
  const hasOffers = showsPro( useBoot() );
  // An option of weDocs Pro. The pictures show the templates as they will look.
  const scheme = useSelect( ( select ) => {
    const store = select( settingsStore );
    const key = 'templates.scheme';

    return ( store.getDraft()[ key ] ??
      store.getSettings()?.values[ key ] ??
      'light' ) as Look;
  }, [] );

  return (
    <div
      { ...rest }
      id={ id }
      role="radiogroup"
      aria-labelledby={ `${ id }-label` }
      className="grid grid-cols-[repeat(auto-fill,minmax(7.25rem,1fr))] gap-3"
    >
      { field.choices.map( ( choice ) => (
        <label
          key={ choice.value }
          htmlFor={ `${ id }-${ choice.value }` }
          className={ cn(
            CARD,
            'cursor-pointer border-border hover:shadow-card has-[:checked]:border-primary has-[:checked]:ring-2 has-[:checked]:ring-primary/25 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring',
            disabled && 'cursor-default opacity-60'
          ) }
        >
          <input
            id={ `${ id }-${ choice.value }` }
            type="radio"
            name={ id }
            className="sr-only"
            data-testid={ `${ aria[ 'data-testid' ] }-${ choice.value }` }
            value={ choice.value }
            checked={ value === choice.value }
            disabled={ disabled }
            onChange={ () => onChange( choice.value ) }
          />
          <TemplateThumb
            kind={ kind }
            name={ choice.value }
            look={
              field.light_only?.includes( choice.value ) ? 'light' : scheme
            }
          />
          <span className={ NAME }>{ choice.label }</span>
          { scheme !== 'light' && field.light_only?.includes( choice.value ) ? (
            <span className="absolute end-1.5 top-1.5 rounded-full bg-card px-2 py-0.5 text-xs font-medium text-muted-foreground shadow-sm">
              { __( 'Light only', 'wedocs' ) }
            </span>
          ) : null }
        </label>
      ) ) }
      { Object.entries( ( hasOffers && field.locked ) || {} ).map(
        ( [ name, label ] ) => (
          <button
            key={ name }
            type="button"
            onClick={ () => upgrade( label ) }
            data-testid={ `${ aria[ 'data-testid' ] }-${ name }-locked` }
            className={ cn(
              CARD,
              'border-dashed border-border hover:shadow-card focus-visible:outline-2 focus-visible:outline-ring'
            ) }
            aria-label={ sprintf(
              /* translators: %s: name of a template. */
              __( '%s is part of weDocs Pro', 'wedocs' ),
              label
            ) }
          >
            <TemplateThumb kind={ kind } name={ name } />
            <span className={ NAME }>{ label }</span>
            <span className="absolute end-1.5 top-1.5">
              <ProBadge />
            </span>
          </button>
        )
      ) }
    </div>
  );
}
