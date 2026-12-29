/** One option of a settings panel: its name and help beside the control its type asks for. */

import { __ } from '@wordpress/i18n';
import { ExternalLink } from 'lucide-react';
import { useId } from 'react';
import type { JSX } from 'react';
import { Link } from 'react-router-dom';

import type { Field, Value } from '@/stores/settings';

import { Advice } from './Advice';
import { ProvidersControl } from './AiControls';
import { ChoicesControl, OrderControl, PostsControl } from './ListControls';
import { PageCheck } from './PageCheck';
import { ColorControl, ColorsControl, ImageControl } from './RichControls';
import { SettingsRow } from './SettingsRow';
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
  // Pictures, lists and rows of colours need all the room.
  const isWide = isGroup || field.type === 'image';

  return (
    <SettingsRow
      field={ field.key }
      kind={
        field.type === 'switch' ? 'switch' : ( isWide && 'wide' ) || 'field'
      }
      stacked={ stacked }
      text={
        <>
          { isGroup ? (
            <span id={ `${ id }-label` } className={ LABEL }>
              { field.label }
            </span>
          ) : (
            <label htmlFor={ id } className={ LABEL }>
              { field.label }
            </label>
          ) }
          <p id={ `${ id }-help` } className={ `${ HELP } empty:hidden` }>
            { field.description }
          </p>
          { field.needs ? (
            <p
              id={ `${ id }-needs` }
              className="mt-1 text-[13px] leading-5"
              data-testid={ `wedocs-needs-${ field.key }` }
            >
              { field.needs.text }{ ' ' }
              { field.needs.to ? (
                <Link
                  data-testid={ `wedocs-needs-go-${ field.key }` }
                  to={ field.needs.to }
                  className="rounded-sm text-primary outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring"
                >
                  { field.needs.label }
                </Link>
              ) : null }
            </p>
          ) : null }
          { field.link ? (
            <a
              data-testid={ `wedocs-setting-link-${ field.key }` }
              href={ field.link }
              target="_blank"
              rel="noreferrer"
              className="mt-1.5 inline-flex items-center gap-1.5 rounded-sm text-sm text-primary outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring"
            >
              { __( 'Get your API key', 'wedocs' ) }
              <ExternalLink aria-hidden="true" className="size-3.5" />
            </a>
          ) : null }
        </>
      }
      below={
        <>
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
        </>
      }
    >
      <Control
        { ...props }
        aria={ {
          id,
          'aria-describedby': `${ id }-help ${ id }-error${
            field.needs ? ` ${ id }-needs` : ''
          }`,
          'aria-invalid': error ? true : undefined,
          'data-testid': `wedocs-setting-${ field.key }`,
          disabled: field.readonly || Boolean( field.needs ),
        } }
      />
    </SettingsRow>
  );
}

const LABEL = 'text-sm font-medium leading-6 text-foreground';
/** The text under a name. */
export const HELP =
  'mt-0.5 break-words text-[13px] leading-5 text-muted-foreground';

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
