/** Templates to choose from, each with a small drawing. Those only Pro has lead to what Pro is. */

import { cn } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import type { JSX } from 'react';
import { Link } from 'react-router-dom';

import { ProBadge } from '@/shared/components/ProBadge';

import type { ControlProps } from './SettingsField';
import { TemplateThumb } from './TemplateThumb';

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
          <TemplateThumb kind={ kind } name={ choice.value } />
          <span className={ NAME }>{ choice.label }</span>
        </label>
      ) ) }
      { Object.entries( field.locked ?? {} ).map( ( [ name, label ] ) => (
        <Link
          key={ name }
          to="/premium"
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
        </Link>
      ) ) }
    </div>
  );
}
