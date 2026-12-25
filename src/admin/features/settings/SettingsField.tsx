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
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import { ExternalLink } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { JSX } from 'react';

import { SEARCH_FROM, SearchSelect } from '@/shared/components/SearchSelect';
import { settingsStore } from '@/stores/settings';
import type { Field, Post, Value, Values } from '@/stores/settings';

import { AskProvider, ProvidersControl } from './AiControls';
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
              field.type === 'switch'
                ? 'grid-cols-[minmax(0,1fr)_auto]'
                : '@lg/options:grid-cols-[minmax(0,1fr)_17rem]'
            }`
          : `grid items-start gap-x-8 gap-y-3 py-5 ${
              // Its cards need all the room.
              field.type === 'providers'
                ? ''
                : 'md:grid-cols-[minmax(0,1fr)_20rem]'
            }`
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
  if ( choices.length > SEARCH_FROM ) {
    return (
      <SearchSelect
        aria={ aria }
        options={ choices }
        value={ value }
        onChange={ onChange }
      />
    );
  }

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

// The first of the colours a choice brings, without white and those nobody sees.
const coloursOf = ( values: Values = {} ): readonly string[] =>
  [ ...new Set( Object.values( values ).map( String ) ) ]
    .filter( ( color ) => /^#(?!f{6}$)([0-9a-f]{6})(?!00$)/i.test( color ) )
    .slice( 0, 4 );

function PaletteControl( {
  aria: { id, disabled, ...aria },
  palettes,
  value,
  onChange,
}: Pick< ControlProps, 'aria' > & {
  readonly palettes: readonly ( Choice & {
    readonly colors: readonly string[];
  } )[];
  readonly value: string;
  readonly onChange: ( value: string ) => void;
} ): JSX.Element {
  return (
    <div
      { ...aria }
      id={ id }
      role="radiogroup"
      tabIndex={ -1 }
      className="flex flex-col gap-2 rounded-xl outline-none"
    >
      { palettes.map( ( { value: name, label, colors } ) => (
        <label
          key={ name }
          htmlFor={ `${ id }-${ name }` }
          className="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-border px-3.5 py-2 text-sm hover:bg-muted/50 has-[:checked]:border-primary has-[:checked]:ring-1 has-[:checked]:ring-primary has-[:disabled]:cursor-default has-[:disabled]:opacity-60 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring"
        >
          <input
            id={ `${ id }-${ name }` }
            type="radio"
            name={ id }
            className="m-0! size-4 shrink-0 accent-primary"
            data-testid={ `${ aria[ 'data-testid' ] }-${ name }` }
            value={ name }
            checked={ value === name }
            disabled={ disabled }
            onChange={ () => onChange( name ) }
          />
          <span className="min-w-0 flex-1">{ label }</span>
          <span aria-hidden="true" className="flex shrink-0 gap-1">
            { colors.map( ( color, index ) => (
              <span
                key={ color }
                className={ `h-4 rounded-full ring-1 ring-black/10 ${
                  index ? 'w-4' : 'w-8'
                }` }
                style={ { background: color } }
              />
            ) ) }
          </span>
        </label>
      ) ) }
    </div>
  );
}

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
  const palettes = field.choices.map( ( choice ) => ( {
    ...choice,
    colors: coloursOf( field.sets?.[ choice.value ] ),
  } ) );

  // A choice that fills in colours shows them.
  if ( palettes.length && palettes.every( ( { colors } ) => colors.length ) ) {
    return (
      <PaletteControl
        aria={ aria }
        palettes={ palettes }
        value={ current }
        onChange={ onChange }
      />
    );
  }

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
  const current = Number( value ) || 0;
  const [ found, setFound ] = useState< readonly Post[] >( [] );
  // The chosen page keeps its name while a search shows others.
  const [ chosen, setChosen ] = useState< Post >();
  const [ nothing, setNothing ] = useState< string >( '' );
  const last = useRef( '' );
  const { findPosts, findPost } = useDispatch( settingsStore );

  const search = ( words: string ) => {
    const show = ( pages: readonly Post[], message: string ) => {
      // An answer that comes after the next letter is an old one.
      if ( last.current === words ) {
        setFound( pages );
        setNothing( message );
      }
    };

    last.current = words;
    setNothing( __( 'Searching…', 'wedocs' ) );
    findPosts( 'pages', words.trim() ).then(
      ( pages ) => show( pages, __( 'No pages found.', 'wedocs' ) ),
      () => show( [], __( 'The search failed. Please try again.', 'wedocs' ) )
    );
  };

  useEffect( () => {
    if ( current ) {
      findPost( 'pages', current ).then(
        ( page ) => page && setChosen( page ),
        // Without its name the field still shows and keeps the stored page.
        () => undefined
      );
    }
  }, [ findPost, current ] );

  const nameOf = ( { title }: Post ) =>
    decodeEntities( title ) || __( '(no title)', 'wedocs' );
  const name =
    chosen?.id === current
      ? nameOf( chosen )
      : sprintf(
          /* translators: %s: id of a page. */
          __( 'Page %s', 'wedocs' ),
          String( current )
        );

  return (
    <SearchSelect
      aria={ aria }
      options={ found.map( ( page ) => ( {
        value: String( page.id ),
        label: nameOf( page ),
      } ) ) }
      value={ current ? String( current ) : '' }
      chosen={ current ? name : undefined }
      onChange={ ( next ) => {
        setChosen( found.find( ( { id } ) => String( id ) === next ) );
        onChange( Number( next ) );
      } }
      onSearch={ search }
      nothing={ nothing }
      placeholder={ __( 'No page chosen', 'wedocs' ) }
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
      { field.source && isSet && ! clearing ? (
        <AskProvider
          provider={ field.source }
          testId={ `${ aria[ 'data-testid' ] }-test` }
          disabled={ value ? __( 'Save the new key first.', 'wedocs' ) : '' }
        />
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
