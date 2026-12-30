/** Title, address and place of a doc, a section or an article: a new one, or one that is there. */

import { Button, Input, Switch, toast } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { useId, useState } from 'react';
import type { JSX, ReactNode } from 'react';

import { FormDialog } from '@/shared/components/FormDialog';
import { SearchSelect } from '@/shared/components/SearchSelect';
import { useUpgrade } from '@/shared/components/Upgrade';
import { useBoot } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';

import { SECOND_VENDOR_DOC } from './EntryMenu';
import { MAX_LEVELS } from './model';
import type {
  Article,
  Doc,
  DocStatus,
  Entry,
  EntryActions,
  EntryType,
  EntryValues,
} from './types';

interface EntryDialogProps {
  readonly open: boolean;
  readonly type: EntryType;
  /** Left out for a new one. */
  readonly entry?: Entry;
  /** Where a new one goes, 0 for a doc. */
  readonly parent: number;
  readonly docs: readonly Doc[];
  readonly onSave: EntryActions[ 'save' ];
  readonly onClose: () => void;
}

const HEADINGS: Readonly<
  Record< EntryType, { readonly create: string; readonly edit: string } >
> = {
  doc: {
    create: __( 'New doc', 'wedocs' ),
    edit: __( 'Quick edit doc', 'wedocs' ),
  },
  section: {
    create: __( 'New section', 'wedocs' ),
    edit: __( 'Quick edit section', 'wedocs' ),
  },
  article: {
    create: __( 'New article', 'wedocs' ),
    edit: __( 'Quick edit article', 'wedocs' ),
  },
};

function Field( {
  id,
  label,
  help,
  children,
}: {
  readonly id: string;
  readonly label: string;
  readonly help?: string;
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <div>
      <label htmlFor={ id } className="font-medium">
        { label }
      </label>
      <div className="mt-2">{ children }</div>
      { help ? (
        <p
          id={ `${ id }-help` }
          className="mt-1.5 text-sm text-muted-foreground"
        >
          { help }
        </p>
      ) : null }
    </div>
  );
}

const FIELD = 'h-11 rounded-xl px-3.5 text-sm';

interface Place {
  readonly id: number;
  /** With the ones above it: "Doc / Section / Article". */
  readonly name: string;
  readonly usable: boolean;
}

const levelsBelow = ( id: number, articles: readonly Article[] ): number =>
  Math.max(
    0,
    ...articles
      .filter( ( { parent } ) => parent === id )
      .map( ( one ) => 1 + levelsBelow( one.id, articles ) )
  );

/**
 * Where an article can go: every section, and the articles of its own doc when
 * it is given. Not itself, not what is inside it, and not where it or what is
 * inside it would be too deep.
 * @param docs
 * @param entry
 */
export function placesFor(
  docs: readonly Doc[],
  entry?: Entry
): readonly Place[] {
  const own = docs
    .flatMap( ( { sections } ) => sections )
    .find( ( { articles } ) =>
      articles.some( ( { id } ) => id === entry?.id )
    );
  const height = entry && own ? levelsBelow( entry.id, own.articles ) : 0;

  return docs.flatMap( ( doc ) => {
    const isOwn = doc.sections.some( ( section ) => section === own );

    return doc.sections.flatMap( ( section ) => {
      const inside: ( Place & { readonly level: number } )[] = [
        {
          id: section.id,
          name: `${ doc.title } / ${ section.title }`,
          usable: section.editUrl !== null,
          level: 1,
        },
      ];

      // An article comes after the one it is in, so what is left out leaves out its own.
      for ( const article of isOwn ? section.articles : [] ) {
        const above = inside.find( ( { id } ) => id === article.parent );

        if ( above && article.id !== entry?.id ) {
          inside.push( {
            id: article.id,
            name: `${ above.name } / ${ article.title }`,
            usable: article.editUrl !== null,
            level: above.level + 1,
          } );
        }
      }

      return inside
        .filter(
          ( { id, level } ) =>
            level === 1 ||
            id === entry?.parent ||
            level + 1 + height <= MAX_LEVELS
        )
        .map( ( { id, name, usable } ) => ( { id, name, usable } ) );
    } );
  } );
}

export function EntryDialog( {
  open,
  type,
  entry,
  parent,
  docs,
  onSave,
  onClose,
}: EntryDialogProps ): JSX.Element {
  const { isDokan, isPro, proLock, urls } = useBoot();
  const upgrade = useUpgrade();
  const canPublish = useCan( CAPS.PUBLISH_DOCS );
  const storedTitle = entry && ! entry.isUntitled ? entry.title : '';
  const [ title, setTitle ] = useState( storedTitle );
  const [ slug, setSlug ] = useState( entry?.slug ?? '' );
  const [ place, setPlace ] = useState( entry?.parent ?? parent );
  const [ isVendor, setIsVendor ] = useState( false );
  const field = useId();

  const places = placesFor( docs, isPro ? entry : undefined );
  // Without weDocs Pro an article inside another one keeps its place.
  const hasPlace = places.some( ( { id } ) => id === place );
  const vendorDocs = docs.filter( ( doc ) => doc.isVendor ).length;

  const newLabel = canPublish
    ? __( 'Publish', 'wedocs' )
    : __( 'Save as draft', 'wedocs' );
  // One that never had a title can go without, for example for a new address.
  const hasTitle = title.trim() !== '';

  const save = async ( status?: DocStatus ): Promise< void > => {
    const values: EntryValues = entry
      ? {
          // Only what changed: a title with HTML in it loses that with a save from here.
          ...( hasTitle && title !== storedTitle ? { title } : {} ),
          ...( slug === entry.slug ? {} : { slug } ),
          ...( place === entry.parent ? {} : { parent: place } ),
        }
      : {
          title,
          status,
          parent: place,
          ...( isVendor ? { isVendor } : {} ),
        };

    const id = await onSave( entry?.id, values );

    if ( entry ) {
      toast.success( __( 'Changes saved.', 'wedocs' ) );
    } else {
      toast.success(
        status === 'publish'
          ? __( 'Created and published.', 'wedocs' )
          : __( 'Created as a draft.', 'wedocs' ),
        {
          action: {
            label: __( 'Write it', 'wedocs' ),
            onClick: () =>
              window.location.assign(
                `${ urls.admin }post.php?post=${ id }&action=edit`
              ),
          },
        }
      );
    }
  };
  const newStatus = canPublish ? 'publish' : 'draft';

  return (
    <FormDialog
      open={ open }
      title={ HEADINGS[ type ][ entry ? 'edit' : 'create' ] }
      submitLabel={ entry ? __( 'Save changes', 'wedocs' ) : newLabel }
      hasProblemText
      values={ { title, slug, place, isVendor } }
      validate={ (): Record< string, string > =>
        hasTitle || entry?.isUntitled
          ? {}
          : { title: __( 'A title is required.', 'wedocs' ) }
      }
      onSubmit={ () => save( entry ? undefined : newStatus ) }
      onClose={ onClose }
      buttons={ ( cancel, submit, { name, run } ) => (
        <>
          { cancel }
          { entry || ! canPublish ? null : (
            <Button
              data-testid="wedocs-form-draft"
              type="button"
              variant="outline"
              disabled={ name !== undefined }
              onClick={ () => run( 'draft', () => save( 'draft' ) ) }
            >
              { name === 'draft'
                ? __( 'Saving…', 'wedocs' )
                : __( 'Save as draft', 'wedocs' ) }
            </Button>
          ) }
          { submit }
        </>
      ) }
    >
      { ( errors, problemId ) => (
        <>
          <Field id={ `${ field }-title` } label={ __( 'Title', 'wedocs' ) }>
            <Input
              data-testid="wedocs-form-title"
              id={ `${ field }-title` }
              type="text"
              required
              aria-invalid={ errors.title ? true : undefined }
              aria-describedby={ problemId }
              value={ title }
              onChange={ ( event ) => setTitle( event.target.value ) }
              className={ FIELD }
            />
          </Field>
          { entry ? (
            <Field
              id={ `${ field }-slug` }
              label={ __( 'Address', 'wedocs' ) }
              help={ __(
                'The last part of its link. Links that readers saved before may stop working.',
                'wedocs'
              ) }
            >
              <Input
                data-testid="wedocs-form-slug"
                id={ `${ field }-slug` }
                type="text"
                maxLength={ 200 }
                dir="ltr"
                aria-describedby={ `${ field }-slug-help` }
                value={ slug }
                onChange={ ( event ) => setSlug( event.target.value ) }
                className={ FIELD }
              />
            </Field>
          ) : null }
          { type === 'article' && hasPlace ? (
            <Field
              id={ `${ field }-place` }
              label={
                entry && isPro
                  ? __( 'Section or article it is in', 'wedocs' )
                  : __( 'Section', 'wedocs' )
              }
            >
              <SearchSelect
                aria={ {
                  id: `${ field }-place`,
                  'data-testid': 'wedocs-form-section',
                } }
                options={ places.map( ( { id, name, usable } ) => ( {
                  value: String( id ),
                  label: name,
                  disabled: ! usable,
                } ) ) }
                value={ String( place ) }
                onChange={ ( value ) => setPlace( Number( value ) ) }
              />
            </Field>
          ) : null }
          { type === 'doc' && ! entry && isDokan ? (
            <div className="flex items-start justify-between gap-4">
              <div>
                <label htmlFor={ `${ field }-vendor` } className="font-medium">
                  { __( 'For Dokan vendors only', 'wedocs' ) }
                </label>
                <p
                  id={ `${ field }-vendor-help` }
                  className="mt-1 text-sm text-muted-foreground"
                >
                  { ! isPro && vendorDocs && proLock !== 'hidden'
                    ? __(
                        'More than one vendor doc needs weDocs Pro.',
                        'wedocs'
                      )
                    : __(
                        'It shows in the vendor dashboard and not on the site.',
                        'wedocs'
                      ) }
                </p>
              </div>
              <Switch
                data-testid="wedocs-form-vendor"
                id={ `${ field }-vendor` }
                aria-describedby={ `${ field }-vendor-help` }
                checked={ isVendor }
                // Nobody here can do something about it.
                disabled={ proLock === 'hidden' && Boolean( vendorDocs ) }
                onCheckedChange={ ( next ) =>
                  ! isPro && vendorDocs
                    ? upgrade( SECOND_VENDOR_DOC )
                    : setIsVendor( next )
                }
              />
            </div>
          ) : null }
        </>
      ) }
    </FormDialog>
  );
}
