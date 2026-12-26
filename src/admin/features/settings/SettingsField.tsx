/** One option of a settings panel: its name and help beside the control its type asks for. */

import { __ } from '@wordpress/i18n';
import { ExternalLink } from 'lucide-react';
import { useId } from 'react';
import type { JSX } from 'react';

import type { Field, Value } from '@/stores/settings';

import { Advice } from './Advice';
import { ProvidersControl } from './AiControls';
import { Info } from './Info';
import { ChoicesControl, OrderControl, PostsControl } from './ListControls';
import { PageCheck } from './PageCheck';
import { ColorControl, ColorsControl, ImageControl } from './RichControls';
import {
  NumberControl,
  PageControl,
  SecretControl,
  SelectControl,
  SwitchControl,
  TextControl,
} from './SimpleControls';
import { TemplateControl } from './TemplateControl';

interface SettingsFieldProps {
  readonly field: Field;
  /** The change on screen, or else what is stored. Undefined for an untouched secret. */
  readonly value: Value | undefined;
  /** For a secret: whether the site has one. */
  readonly isSet: boolean;
  readonly error?: string;
  readonly onChange: ( value: Value | undefined ) => void;
  /** The control under its name, where there is no room beside it. */
  readonly stacked?: boolean;
}

export interface ControlProps
  extends Omit< SettingsFieldProps, 'error' | 'stacked' > {
  /** What ties the control to its label, help and error. */
  readonly aria: {
    readonly id: string;
    readonly 'aria-describedby': string;
    readonly 'aria-invalid'?: true;
    readonly 'data-testid': string;
    readonly disabled: boolean;
  };
}

export function SettingsField( {
  error,
  stacked = false,
  ...props
}: SettingsFieldProps ): JSX.Element {
  const { field } = props;
  const id = useId();
  const Control = CONTROLS[ field.type ] ?? TextControl;
  // A group of controls takes its name from the text; a label names one control.
  const isGroup = GROUPS.includes( field.type );

  // A switch has its explanation behind a sign; others have it under the control.
  const isSwitch = field.type === 'switch';
  const help = (
    <p
      id={ `${ id }-help` }
      className={
        isSwitch && ! stacked
          ? 'sr-only'
          : 'mt-1.5 break-words text-sm leading-5.5 text-muted-foreground empty:hidden'
      }
    >
      { field.description }
    </p>
  );

  return (
    <div
      className={
        stacked
          ? `grid items-start gap-x-4 gap-y-2 py-3 ${
              isSwitch
                ? 'grid-cols-[minmax(0,1fr)_auto]'
                : '@lg/options:grid-cols-[minmax(0,1fr)_17rem]'
            }`
          : `grid items-start gap-x-6 gap-y-2 py-3 ${
              // Its cards need all the room.
              field.type === 'providers'
                ? ''
                : 'md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]'
            }`
      }
    >
      <div className={ `min-w-0 ${ stacked || isSwitch ? '' : 'md:pt-2' }` }>
        <div className="flex items-center gap-2">
          { isGroup ? (
            <span id={ `${ id }-label` } className={ LABEL }>
              { field.label }
            </span>
          ) : (
            <label htmlFor={ id } className={ LABEL }>
              { field.label }
            </label>
          ) }
          { isSwitch && ! stacked && field.description ? (
            <Info text={ field.description } />
          ) : null }
        </div>
        { stacked || isSwitch ? help : null }
        { field.link ? (
          <a
            href={ field.link }
            target="_blank"
            rel="noreferrer"
            className="mt-1.5 inline-flex items-center gap-1.5 rounded-sm text-sm text-primary outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring"
          >
            { __( 'Get your API key', 'wedocs' ) }
            <ExternalLink aria-hidden="true" className="size-3.5" />
          </a>
        ) : null }
      </div>
      <div className="min-w-0">
        <Control
          { ...props }
          aria={ {
            id,
            'aria-describedby': `${ id }-help ${ id }-error`,
            'aria-invalid': error ? true : undefined,
            'data-testid': `wedocs-setting-${ field.key }`,
            disabled: field.readonly,
          } }
        />
        { stacked || isSwitch ? null : help }
        <p
          id={ `${ id }-error` }
          className="mt-1.5 text-sm text-destructive empty:hidden"
        >
          { error }
        </p>
        <Advice
          field={ field }
          value={ props.value }
          onChange={ props.onChange }
        />
        { field.shortcode ? (
          <PageCheck
            field={ field }
            value={ props.value }
            onChange={ props.onChange }
          />
        ) : null }
      </div>
    </div>
  );
}

const LABEL = 'text-sm font-medium leading-6 text-card-foreground';

const CONTROLS: Readonly<
  Record< Field[ 'type' ], ( props: ControlProps ) => JSX.Element >
> = {
  switch: SwitchControl,
  select: SelectControl,
  text: TextControl,
  number: NumberControl,
  page: PageControl,
  providers: ProvidersControl,
  secret: SecretControl,
  color: ColorControl,
  colors: ColorsControl,
  image: ImageControl,
  choices: ChoicesControl,
  order: OrderControl,
  posts: PostsControl,
  template: TemplateControl,
};

const GROUPS: readonly Field[ 'type' ][] = [
  'colors',
  'choices',
  'order',
  'posts',
  'providers',
  'template',
];
