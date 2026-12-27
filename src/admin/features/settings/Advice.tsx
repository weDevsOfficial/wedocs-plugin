/** Under a setting: what suits this site better than the choice made, with the button for it. */

import { Button } from '@wedevs/plugin-ui';
import { ExternalLink, Lightbulb } from 'lucide-react';
import type { JSX } from 'react';

import type { Field, Value } from '@/stores/settings';

const NONE: Partial< NonNullable< Field[ 'advice' ] >[ string ] > = {};

export function Advice( {
  field,
  value,
  onChange,
}: {
  readonly field: Field;
  readonly value: Value | undefined;
  readonly onChange: ( value: Value | undefined ) => void;
} ): JSX.Element | null {
  if ( ! field.advice ) {
    return null;
  }

  const { title, text, label, set, open } =
    field.advice[ String( value ?? '' ) ] ?? NONE;

  return (
    // Always there, so that a screen reader hears what a choice brings.
    <div role="status" className="mt-3 empty:hidden">
      { title ? (
        // The look of the notices above the screens.
        <div
          className="flex items-start gap-3 rounded-lg border border-border bg-accent px-4 py-3"
          data-testid={ `wedocs-advice-${ field.key }` }
        >
          <Lightbulb
            aria-hidden="true"
            className="mt-0.5 size-5 shrink-0 text-primary"
          />
          <div className="min-w-0 flex-1">
            <p className="text-sm leading-6">
              <span className="font-semibold">{ title }.</span> { text }
            </p>
            { undefined === set || field.readonly ? null : (
              <Button
                data-testid={ `wedocs-advice-use-${ field.key }` }
                size="sm"
                className="mt-2"
                onClick={ () => onChange( set ) }
              >
                { label }
              </Button>
            ) }
          </div>
        </div>
      ) : null }
      { open ? (
        <a
          href={ open }
          target="_blank"
          rel="noreferrer"
          className="inline-flex items-center gap-1.5 rounded-sm text-sm text-primary outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring"
          data-testid={ `wedocs-advice-${ field.key }-link` }
        >
          { label }
          <ExternalLink aria-hidden="true" className="size-3.5" />
        </a>
      ) : null }
    </div>
  );
}
