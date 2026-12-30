/** Under a page setting: says when the page does not show its shortcode, and puts it there. */

import { Button, toast } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';
import { Lightbulb } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { JSX } from 'react';

import type { ApiError } from '@/shared/utils/request';
import { settingsStore } from '@/stores/settings';
import type { Field, Value } from '@/stores/settings';

import { FREE } from './shortcodes';

export function PageCheck( {
  field,
  value,
  onChange,
}: {
  readonly field: Field;
  readonly value: Value | undefined;
  readonly onChange: ( value: Value | undefined ) => void;
} ): JSX.Element | null {
  const { shortcode: tag, readonly } = field;
  const [ isBusy, setBusy ] = useState( false );
  const { loadShortcodePages, addToPage } = useDispatch( settingsStore );
  const known = useSelect(
    ( select ) => select( settingsStore ).getShortcodePages(),
    []
  );
  const page = Number( value ) || 0;

  useEffect( () => {
    if ( tag && ! readonly ) {
      // Without the list there is nothing to say.
      loadShortcodePages().catch( () => undefined );
    }
  }, [ tag, readonly, loadShortcodePages ] );

  if ( ! tag || readonly || ! known ) {
    return null;
  }

  const has =
    known.elsewhere.includes( page ) ||
    known.pages[ tag ]?.some( ( { id } ) => id === page );
  const shortcode = `[${ tag }]`;

  const add = () => {
    const title = FREE.find( ( one ) => one.tag === tag )?.page ?? tag;

    setBusy( true );
    addToPage( shortcode, page || title )
      .then( ( { id } ) => {
        if ( ! page ) {
          onChange( id );
        }

        toast.success(
          page
            ? __( 'Added at the end of the page.', 'wedocs' )
            : __(
                'The page is published. Save the settings to use it.',
                'wedocs'
              )
        );
      } )
      .catch( ( { message }: ApiError ) => toast.error( message ) )
      .finally( () => setBusy( false ) );
  };

  return (
    // Always there, so that a screen reader hears what a choice brings.
    <div role="status" className="mt-3 empty:hidden">
      { has ? null : (
        <div
          className="flex items-start gap-3 rounded-lg border border-border bg-accent px-4 py-3"
          data-testid={ `wedocs-page-check-${ field.key }` }
        >
          <Lightbulb
            aria-hidden="true"
            className="mt-0.5 size-5 shrink-0 text-primary"
          />
          <div className="min-w-0 flex-1">
            <p className="text-sm leading-6">
              { page
                ? sprintf(
                    /* translators: %s: a shortcode. */
                    __(
                      'This page does not have %s, so readers do not see your docs on it.',
                      'wedocs'
                    ),
                    shortcode
                  )
                : __( 'Your docs have no home page yet.', 'wedocs' ) }
            </p>
            <Button
              type="button"
              size="sm"
              className="mt-2"
              disabled={ isBusy }
              onClick={ add }
            >
              { page
                ? sprintf(
                    /* translators: %s: a shortcode. */
                    __( 'Add %s to the page', 'wedocs' ),
                    shortcode
                  )
                : __( 'Create the page', 'wedocs' ) }
            </Button>
          </div>
        </div>
      ) }
    </div>
  );
}
