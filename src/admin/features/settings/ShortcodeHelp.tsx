/** The Shortcodes panel: choose what a shortcode shows, put it on a page, and see where it is. */

import { Badge, Button, toast } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';
import { ChevronDown, Copy, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { JSX } from 'react';

import { HELP, HelpLink } from '@/shared/components/HelpLink';
import { ProBadge } from '@/shared/components/ProBadge';
import { FILTERS } from '@/shared/filters';
import { useBoot } from '@/shared/hooks/useBoot';
import { settingsStore } from '@/stores/settings';
import type { Field } from '@/stores/settings';

import { AddToPage } from './AddToPage';
import { SettingsField } from './SettingsField';
import { SettingsGroup } from './SettingsRow';
import { FREE, PRO, writeShortcode } from './shortcodes';
import type { Chosen, Shortcode, ShortcodeAttribute } from './shortcodes';
import { UsedOn } from './UsedOn';

export type { Shortcode } from './shortcodes';

async function copy( text: string ): Promise< void > {
  // A site on plain http has no clipboard, so there the text is selected and copied.
  if ( window.navigator.clipboard ) {
    return window.navigator.clipboard.writeText( text );
  }

  const field = document.createElement( 'textarea' );
  field.value = text;
  field.style.position = 'fixed';
  document.body.append( field );
  field.select();
  const done = document.execCommand( 'copy' );
  field.remove();

  if ( ! done ) {
    throw new Error( 'copy' );
  }
}

export function ShortcodeHelp(): JSX.Element {
  const { isPro } = useBoot();
  const { load, loadShortcodePages } = useDispatch( settingsStore );
  const hasSettings = useSelect(
    ( select ) => Boolean( select( settingsStore ).getSettings() ),
    []
  );
  const shortcodes = applyFilters(
    FILTERS.SHORTCODES,
    isPro ? [ ...FREE, PRO ] : [ ...FREE ]
  ) as Shortcode[];

  useEffect( () => {
    // Without them the panel still copies and adds.
    loadShortcodePages().catch( () => undefined );
  }, [ loadShortcodePages ] );

  useEffect( () => {
    if ( ! hasSettings ) {
      void load();
    }
  }, [ hasSettings, load ] );

  return (
    <div className="flex flex-col gap-5 px-4 py-5 sm:px-6">
      <p className="text-sm leading-6 text-muted-foreground">
        { __(
          'Add one to a page with a click. What it shows is chosen here, and nothing has to be typed.',
          'wedocs'
        ) }{ ' ' }
        <HelpLink to={ HELP.shortcodes } />
      </p>
      { shortcodes.map( ( shortcode ) => (
        <ShortcodeCard key={ shortcode.tag } shortcode={ shortcode } />
      ) ) }
    </div>
  );
}

function ShortcodeCard( {
  shortcode,
}: {
  readonly shortcode: Shortcode;
} ): JSX.Element {
  const { tag, plan, title, description, page, attributes = [] } = shortcode;
  const [ chosen, setChosen ] = useState< Chosen >( {} );
  const [ isAdding, setAdding ] = useState( false );
  const pages = useSelect(
    ( select ) => select( settingsStore ).getShortcodePages()?.pages[ tag ],
    [ tag ]
  );
  const text = writeShortcode( shortcode, chosen );

  return (
    <section data-testid={ `wedocs-shortcode-${ tag }` }>
      <SettingsGroup
        title={ title }
        action={
          plan === 'pro' ? (
            <ProBadge />
          ) : (
            <Badge variant="secondary">{ __( 'Free', 'wedocs' ) }</Badge>
          )
        }
      >
        <p className="text-sm leading-6 text-muted-foreground">
          { description }
        </p>
        <div className="flex flex-wrap items-start gap-2">
          <code
            dir="ltr"
            className="min-w-0 flex-1 basis-64 break-words rounded-xl bg-muted px-3.5 py-2.5 text-sm leading-6 text-foreground"
          >
            { text }
          </code>
          <Button
            data-testid={ `wedocs-shortcode-copy-${ tag }` }
            type="button"
            variant="outline"
            className="h-11"
            aria-label={
              /* translators: %s: name of a shortcode. */
              sprintf( __( 'Copy the shortcode %s', 'wedocs' ), tag )
            }
            onClick={ () =>
              copy( text )
                .then( () => toast.success( __( 'Copied.', 'wedocs' ) ) )
                .catch( () =>
                  toast.error(
                    __(
                      'Your browser did not allow it. Select the text and copy it.',
                      'wedocs'
                    )
                  )
                )
            }
          >
            <Copy aria-hidden="true" />
            { __( 'Copy', 'wedocs' ) }
          </Button>
          <Button
            data-testid={ `wedocs-shortcode-add-${ tag }` }
            type="button"
            className="h-11"
            onClick={ () => setAdding( true ) }
          >
            <Plus aria-hidden="true" />
            { __( 'Add to a page', 'wedocs' ) }
          </Button>
        </div>
        { attributes.length ? (
          <details className="group">
            <summary
              data-testid={ `wedocs-shortcode-options-${ tag }` }
              className="inline-flex cursor-pointer list-none items-center gap-1.5 rounded-sm text-sm font-medium text-primary outline-none focus-visible:ring-2 focus-visible:ring-ring [&::-webkit-details-marker]:hidden"
            >
              { __( 'Choose what it shows', 'wedocs' ) }
              <ChevronDown
                aria-hidden="true"
                className="size-4 transition-transform group-open:rotate-180"
              />
            </summary>
            <div className="mt-3 flex flex-col gap-3">
              { attributes.map( ( attribute ) => (
                <Option
                  key={ attribute.name }
                  tag={ tag }
                  attribute={ attribute }
                  value={ chosen[ attribute.name ] }
                  onChange={ ( value ) =>
                    setChosen( { ...chosen, [ attribute.name ]: value } )
                  }
                />
              ) ) }
            </div>
          </details>
        ) : null }
        { pages ? <UsedOn tag={ tag } pages={ pages } /> : null }
        { isAdding ? (
          <AddToPage
            open
            shortcode={ text }
            pageTitle={ page ?? title }
            onClose={ () => setAdding( false ) }
          />
        ) : null }
      </SettingsGroup>
    </section>
  );
}

const NO_CHOICES: Field[ 'choices' ] = [];

// One attribute, drawn as an option of the settings.
function Option( {
  tag,
  attribute,
  value,
  onChange,
}: {
  readonly tag: string;
  readonly attribute: ShortcodeAttribute;
  readonly value: Chosen[ string ];
  readonly onChange: ( value: Chosen[ string ] ) => void;
} ): JSX.Element {
  const { name, type = 'text', source, choicesOf } = attribute;
  const { findTerms } = useDispatch( settingsStore );
  const [ terms, setTerms ] = useState( NO_CHOICES );
  const others = useSelect(
    ( select ) =>
      select( settingsStore )
        .getSettings()
        ?.groups.flatMap( ( { fields } ) => fields )
        .find( ( { key } ) => key === choicesOf )?.choices ?? NO_CHOICES,
    [ choicesOf ]
  );
  const taxonomy = type === 'posts' ? undefined : source;

  useEffect( () => {
    if ( taxonomy ) {
      findTerms( taxonomy ).then( setTerms, () => undefined );
    }
  }, [ taxonomy, findTerms ] );

  const field: Field = {
    key: `shortcode.${ tag }.${ name }`,
    type,
    label: attribute.label ?? name,
    description: attribute.description,
    schema: type === 'number' ? { minimum: 1 } : { maxLength: 120 },
    default: '',
    placeholder: attribute.default,
    choices: [ ...( attribute.choices ?? NO_CHOICES ), ...others, ...terms ],
    readonly: false,
    source: type === 'posts' ? source : undefined,
  };

  return (
    <div data-testid={ `wedocs-shortcode-${ tag }-${ name }` }>
      <SettingsField
        field={ field }
        value={ value }
        isSet={ false }
        onChange={ onChange }
      />
    </div>
  );
}
