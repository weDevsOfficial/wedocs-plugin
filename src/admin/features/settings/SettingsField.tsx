/** One option of a settings panel: its name and help beside the control its type asks for. */

import {
  Button,
  Input,
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
  Switch,
} from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useId } from 'react';
import type { JSX } from 'react';

import { settingsStore } from '@/stores/settings';
import type { Field, Value } from '@/stores/settings';

import {
  ChoicesControl,
  ColorControl,
  ColorsControl,
  ImageControl,
  OrderControl,
  PostsControl,
} from './RichControls';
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

  return (
    <div
      className={
        stacked
          ? `grid items-start gap-x-4 gap-y-3 py-4 ${
              field.type === 'switch' ? 'grid-cols-[minmax(0,1fr)_auto]' : ''
            }`
          : 'grid items-start gap-x-8 gap-y-3 py-5 md:grid-cols-[minmax(0,1fr)_20rem]'
      }
    >
      <div className="min-w-0">
        { isGroup ? (
          <span id={ `${ id }-label` } className={ LABEL }>
            { field.label }
          </span>
        ) : (
          <label htmlFor={ id } className={ LABEL }>
            { field.label }
          </label>
        ) }
        <p
          id={ `${ id }-help` }
          className="mt-0.5 break-words text-sm leading-6 text-muted-foreground empty:hidden"
        >
          { field.description }
        </p>
      </div>
      <div className="min-w-0 md:justify-self-stretch">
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
        <p
          id={ `${ id }-error` }
          className="mt-1.5 text-sm text-destructive empty:hidden"
        >
          { error }
        </p>
      </div>
    </div>
  );
}

const LABEL = 'text-[15px] font-medium leading-6 text-foreground';
export const INPUT = 'h-11 w-full rounded-xl px-3.5 text-sm';

function SwitchControl( { value, aria, onChange }: ControlProps ): JSX.Element {
  return (
    <div className="flex md:justify-end">
      <Switch
        { ...aria }
        checked={ value === true || value === 'on' }
        onCheckedChange={ ( checked ) => {
          // Stored as on and off, except for the few that are true and false.
          const word = checked ? 'on' : 'off';
          onChange( typeof value === 'boolean' ? checked : word );
        } }
      />
    </div>
  );
}

function TextControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  return (
    <Input
      { ...aria }
      type="text"
      className={ INPUT }
      maxLength={ field.schema.maxLength }
      placeholder={ field.placeholder }
      value={ String( value ?? '' ) }
      onChange={ ( event ) => onChange( event.target.value ) }
    />
  );
}

function NumberControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  return (
    <Input
      { ...aria }
      type="number"
      className={ INPUT }
      min={ field.schema.minimum }
      max={ field.schema.maximum }
      value={ String( value ?? '' ) }
      onChange={ ( { target } ) =>
        onChange( target.value === '' ? '' : target.valueAsNumber )
      }
    />
  );
}

interface Choice {
  readonly value: string;
  readonly label: string;
}

function ChoiceControl( {
  aria,
  choices,
  value,
  onChange,
}: Pick< ControlProps, 'aria' > & {
  readonly choices: readonly Choice[];
  readonly value: string;
  readonly onChange: ( value: string ) => void;
} ): JSX.Element {
  return (
    <Select
      items={ choices }
      value={ value }
      onValueChange={ ( next ) => next !== null && onChange( next ) }
      disabled={ aria.disabled }
    >
      <SelectTrigger
        { ...aria }
        className={ `${ INPUT } data-[size=default]:h-11` }
      >
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        { choices.map( ( choice ) => (
          <SelectItem key={ choice.value } value={ choice.value }>
            { choice.label }
          </SelectItem>
        ) ) }
      </SelectContent>
    </Select>
  );
}

// The choices, and the stored value when it is not one of them.
const withCurrent = (
  choices: readonly Choice[],
  value: string,
  label: string
): readonly Choice[] =>
  choices.some( ( choice ) => choice.value === value )
    ? choices
    : [ { value, label }, ...choices ];

function SelectControl( {
  field,
  value,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  const { source = '' } = field;
  const models = useSelect(
    ( select ) => select( settingsStore ).getModels( source ),
    [ source ]
  );
  const { loadModels } = useDispatch( settingsStore );

  useEffect( () => {
    if ( source ) {
      // Without the answer the choices that come with weDocs stay.
      loadModels( source ).catch( () => undefined );
    }
  }, [ source, loadModels ] );

  const current = String( value ?? '' );
  const choices = models?.length ? models : field.choices;

  return (
    <ChoiceControl
      aria={ aria }
      choices={ withCurrent( choices, current, current ) }
      value={ current }
      onChange={ onChange }
    />
  );
}

function PageControl( { value, aria, onChange }: ControlProps ): JSX.Element {
  const pages = useSelect(
    ( select ) => select( settingsStore ).getPages(),
    []
  );
  const { loadPages } = useDispatch( settingsStore );

  useEffect( () => {
    // Without the list the field still shows and keeps the stored page.
    loadPages().catch( () => undefined );
  }, [ loadPages ] );

  const current = String( value || 0 );
  const choices = ( pages ?? [] ).map( ( { id, title } ) => ( {
    value: String( id ),
    label: title || __( '(no title)', 'wedocs' ),
  } ) );

  return (
    <ChoiceControl
      aria={ aria }
      choices={ withCurrent(
        choices,
        current,
        current === '0'
          ? __( 'No page chosen', 'wedocs' )
          : /* translators: %s: id of a page. */
            sprintf( __( 'Page %s', 'wedocs' ), current )
      ) }
      value={ current }
      onChange={ ( next ) => onChange( Number( next ) ) }
    />
  );
}

function SecretControl( {
  field,
  value,
  isSet,
  aria,
  onChange,
}: ControlProps ): JSX.Element {
  // `null` clears the stored one, undefined leaves it alone.
  const clearing = value === null;

  return (
    <>
      <Input
        { ...aria }
        type="password"
        autoComplete="new-password"
        className={ INPUT }
        maxLength={ field.schema.maxLength }
        placeholder={
          isSet && ! clearing
            ? __( 'A key is saved. Type to replace it.', 'wedocs' )
            : __( 'Paste your key', 'wedocs' )
        }
        value={ String( value ?? '' ) }
        onChange={ ( event ) => onChange( event.target.value || undefined ) }
      />
      { isSet && ! field.readonly ? (
        <Button
          data-testid={ `${ aria[ 'data-testid' ] }-remove` }
          type="button"
          variant="link"
          size="sm"
          className="mt-1 px-0"
          onClick={ () => onChange( clearing ? undefined : null ) }
        >
          { clearing
            ? __( 'Keep the saved key', 'wedocs' )
            : __( 'Remove the saved key', 'wedocs' ) }
        </Button>
      ) : null }
      { clearing ? (
        <p role="status" className="mt-1 text-sm text-muted-foreground">
          { __( 'The key is removed when you save.', 'wedocs' ) }
        </p>
      ) : null }
    </>
  );
}

const CONTROLS: Readonly<
  Record< Field[ 'type' ], ( props: ControlProps ) => JSX.Element >
> = {
  switch: SwitchControl,
  select: SelectControl,
  text: TextControl,
  number: NumberControl,
  page: PageControl,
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
  'template',
];
