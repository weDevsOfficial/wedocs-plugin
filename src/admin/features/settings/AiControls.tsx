/** The controls of the panel AI Control: a card for each provider, and what checks its key. */

import { Badge, Button, cn } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __, _n, sprintf } from '@wordpress/i18n';
import { RefreshCw, Sparkles } from 'lucide-react';
import { useState } from 'react';
import type { ComponentProps, JSX } from 'react';

import { count } from '@/shared/utils/numbers';
import type { ApiError } from '@/shared/utils/request';
import { settingsStore } from '@/stores/settings';

import type { ControlProps } from './SettingsField';

/** Colour and path of each mark, in a box of 24. */
const MARKS: Readonly<
  Record< string, readonly ( readonly [ string, string ] )[] >
> = {
  openai: [
    [
      '#412991',
      'M22.28 9.82a5.98 5.98 0 0 0-.52-4.91 6.05 6.05 0 0 0-6.51-2.9A6.07 6.07 0 0 0 4.98 4.18a5.99 5.99 0 0 0-4 2.9 6.06 6.06 0 0 0 .75 7.1 5.98 5.98 0 0 0 .51 4.91 6.05 6.05 0 0 0 6.52 2.9 5.98 5.98 0 0 0 4.51 2.01 6.05 6.05 0 0 0 5.77-4.21 5.99 5.99 0 0 0 4-2.9 6.06 6.06 0 0 0-.76-7.07zM13.27 22.4a4.49 4.49 0 0 1-2.88-1.04l.14-.08 4.78-2.76a.79.79 0 0 0 .39-.68v-6.74l2.02 1.17a.07.07 0 0 1 .04.05v5.58a4.5 4.5 0 0 1-4.49 4.5zM3.6 18.27a4.47 4.47 0 0 1-.54-3.01l.14.08 4.78 2.76a.78.78 0 0 0 .78 0l5.84-3.37v2.33a.08.08 0 0 1-.03.06l-4.83 2.79a4.5 4.5 0 0 1-6.14-1.64zM2.34 7.9a4.49 4.49 0 0 1 2.34-1.97v5.68a.78.78 0 0 0 .39.68l5.81 3.35-2.02 1.17a.07.07 0 0 1-.07 0l-4.83-2.79A4.5 4.5 0 0 1 2.34 7.9zm16.6 3.86l-5.84-3.37 2.02-1.17a.07.07 0 0 1 .07 0l4.83 2.79a4.49 4.49 0 0 1-.68 8.1v-5.68a.78.78 0 0 0-.4-.67zm2.01-3.03l-.14-.08-4.78-2.76a.78.78 0 0 0-.78 0L9.41 9.26V6.93a.07.07 0 0 1 .03-.06l4.83-2.79a4.49 4.49 0 0 1 6.68 4.65zM8.31 12.86l-2.02-1.17a.07.07 0 0 1-.04-.05V6.06a4.49 4.49 0 0 1 7.37-3.45l-.14.08L8.7 5.45a.79.79 0 0 0-.39.68v6.73zm1.1-2.36L12 9.01l2.6 1.5v3l-2.6 1.5-2.6-1.5v-3z',
    ],
  ],
  anthropic: [
    [
      '#D97757',
      'M15.5 4h-3.06l5.5 16h3.06L15.5 4zM7.56 4L2 20h3.12l1.13-3.36h5.84L13.25 20h3.12L10.81 4H7.56zm-.32 9.86l1.9-5.66 1.92 5.66H7.24z',
    ],
  ],
  google: [
    [
      '#4285F4',
      'M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1z',
    ],
    [
      '#34A853',
      'M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23z',
    ],
    [
      '#FBBC05',
      'M5.84 14.1a6.6 6.6 0 0 1 0-4.2V7.06H2.18a11 11 0 0 0 0 9.88l3.66-2.84z',
    ],
    [
      '#EA4335',
      'M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1A11 11 0 0 0 2.18 7.06l3.66 2.84C6.71 7.3 9.14 5.38 12 5.38z',
    ],
  ],
};

function Mark( { provider }: { readonly provider: string } ): JSX.Element {
  const paths = MARKS[ provider ];

  // One that another plugin has added.
  return paths ? (
    <svg aria-hidden="true" viewBox="0 0 24 24" className="size-7">
      { paths.map( ( [ fill, d ] ) => (
        <path key={ fill } fill={ fill } d={ d } />
      ) ) }
    </svg>
  ) : (
    <Sparkles aria-hidden="true" className="size-7 text-muted-foreground" />
  );
}

export function ProvidersControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  const { secrets, draft } = useSelect( ( select ) => {
    const store = select( settingsStore );
    return {
      secrets: store.getSettings()?.secrets ?? {},
      draft: store.getDraft(),
    };
  }, [] );
  const { id, disabled, ...rest } = aria;

  const statusOf = (
    provider: string
  ): readonly [ string, ComponentProps< typeof Badge >[ 'variant' ] ] => {
    const key = `ai.providers.${ provider }.api_key`;

    if ( draft[ key ] ) {
      return [ __( 'Not saved yet', 'wedocs' ), 'warning' ];
    }

    if ( secrets[ key ] && draft[ key ] !== null ) {
      return [ __( 'Key saved', 'wedocs' ), 'success' ];
    }

    return [
      __( 'Not set up', 'wedocs' ),
      provider === value ? 'warning' : 'outline',
    ];
  };

  return (
    <div
      { ...rest }
      id={ id }
      role="radiogroup"
      tabIndex={ -1 }
      aria-labelledby={ `${ id }-label` }
      className="grid grid-cols-[repeat(auto-fit,minmax(10.5rem,1fr))] gap-3 outline-none"
    >
      { field.choices.map( ( { value: provider, label } ) => {
        const [ status, variant ] = statusOf( provider );

        return (
          <label
            key={ provider }
            htmlFor={ `${ id }-${ provider }` }
            className={ cn(
              'relative flex cursor-pointer flex-col items-start gap-2.5 rounded-xl border border-border bg-card p-4 transition-shadow hover:shadow-card has-[:checked]:border-primary has-[:checked]:ring-1 has-[:checked]:ring-primary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring',
              disabled && 'cursor-default opacity-60'
            ) }
          >
            <input
              id={ `${ id }-${ provider }` }
              type="radio"
              name={ id }
              className="peer sr-only"
              data-testid={ `${ aria[ 'data-testid' ] }-${ provider }` }
              value={ provider }
              checked={ value === provider }
              disabled={ disabled }
              onChange={ () => onChange( provider ) }
            />
            <span
              aria-hidden="true"
              className="absolute end-3 top-3 flex size-4.5 items-center justify-center rounded-full border border-muted-foreground/50 peer-checked:border-primary peer-checked:[&>span]:bg-primary"
            >
              <span className="size-2.5 rounded-full" />
            </span>
            <Mark provider={ provider } />
            <span className="text-[15px] font-medium leading-6 text-foreground">
              { label }
            </span>
            <Badge
              data-testid={ `${ aria[ 'data-testid' ] }-${ provider }-status` }
              variant={ variant }
            >
              { status }
            </Badge>
          </label>
        );
      } ) }
    </div>
  );
}

/**
 * Asks the provider with the key that is saved: for its models, which no one
 * gets with a key that does not work.
 * @param root0
 * @param root0.provider Id of the provider.
 * @param root0.testId
 * @param root0.disabled Why it cannot ask now, '' when it can.
 */
export function AskProvider( {
  provider,
  testId,
  disabled,
}: {
  readonly provider: string;
  readonly testId: string;
  readonly disabled: string;
} ): JSX.Element {
  const { loadModels } = useDispatch( settingsStore );
  const [ asking, setAsking ] = useState( false );
  const [ answer, setAnswer ] = useState< {
    readonly ok: boolean;
    readonly text: string;
  } >();

  const ask = () => {
    setAsking( true );
    setAnswer( undefined );
    loadModels( provider, true )
      .then(
        ( models ) =>
          setAnswer(
            models
              ? {
                  ok: true,
                  text: sprintf(
                    /* translators: %s: number of models of an AI provider. */
                    _n(
                      'The key works. The list has %s model.',
                      'The key works. The list has %s models.',
                      models,
                      'wedocs'
                    ),
                    count( models )
                  ),
                }
              : {
                  ok: false,
                  text: __(
                    'The provider did not accept the key, or did not answer.',
                    'wedocs'
                  ),
                }
          ),
        ( { message }: ApiError ) => setAnswer( { ok: false, text: message } )
      )
      .finally( () => setAsking( false ) );
  };

  return (
    <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5">
      <Button
        data-testid={ testId }
        type="button"
        variant="outline"
        size="sm"
        disabled={ asking || Boolean( disabled ) }
        focusableWhenDisabled
        onClick={ ask }
      >
        <RefreshCw
          aria-hidden="true"
          className={ asking ? 'animate-spin motion-reduce:animate-none' : '' }
        />
        { __( 'Test the key and get its models', 'wedocs' ) }
      </Button>
      <span
        role="status"
        className={ `text-sm ${
          // Nothing was asked yet, or it went well.
          answer && ! answer.ok ? 'text-destructive' : 'text-muted-foreground'
        }` }
      >
        { answer && ! disabled ? answer.text : disabled }
      </span>
    </div>
  );
}
