/** Title, address and place of a doc, a section or an article: a new one, or one that is there. */

import {
  Button,
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  Input,
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
  Switch,
  toast,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { useId, useState } from 'react';
import type { FormEvent, JSX, ReactNode } from 'react';

import { useBoot } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';
import { useLeaveGuard } from '@/shared/hooks/useLeaveGuard';
import type { ApiError } from '@/shared/utils/request';

import type {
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

/**
 * Where an article can go: every section, and the articles of its own doc when
 * it is given. Not itself and not what is inside it.
 * @param docs
 * @param entry
 */
export function placesFor(
  docs: readonly Doc[],
  entry?: Entry
): readonly Place[] {
  return docs.flatMap( ( doc ) => {
    const isOwn = doc.sections.some( ( { articles } ) =>
      articles.some( ( { id } ) => id === entry?.id )
    );

    return doc.sections.flatMap( ( section ) => {
      const inside: Place[] = [
        {
          id: section.id,
          name: `${ doc.title } / ${ section.title }`,
          usable: section.editUrl !== null,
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
          } );
        }
      }

      return inside;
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
  const { isDokan, isPro, urls } = useBoot();
  const canPublish = useCan( CAPS.PUBLISH_DOCS );
  const [ title, setTitle ] = useState( entry?.title ?? '' );
  const [ slug, setSlug ] = useState( entry?.slug ?? '' );
  const [ place, setPlace ] = useState( entry?.parent ?? parent );
  const [ isVendor, setIsVendor ] = useState( false );
  // The button that was pressed, while its request runs.
  const [ saving, setSaving ] = useState< DocStatus | 'same' >();
  const [ error, setError ] = useState( '' );
  const field = useId();
  const [ question, leave ] = useLeaveGuard(
    open &&
      ( title !== ( entry?.title ?? '' ) ||
        slug !== ( entry?.slug ?? '' ) ||
        place !== ( entry?.parent ?? parent ) ||
        isVendor ),
    onClose
  );

  const places = placesFor( docs, isPro ? entry : undefined );
  // Without weDocs Pro an article inside another one keeps its place.
  const hasPlace = places.some( ( { id } ) => id === place );
  const vendorDocs = docs.filter( ( doc ) => doc.isVendor ).length;

  const newLabel = canPublish
    ? __( 'Publish', 'wedocs' )
    : __( 'Save as draft', 'wedocs' );
  const submitLabel = entry ? __( 'Save changes', 'wedocs' ) : newLabel;

  const save = ( status?: DocStatus ) => {
    if ( saving ) {
      return;
    }

    if ( ! title.trim() ) {
      setError( __( 'A title is required.', 'wedocs' ) );
      document.getElementById( `${ field }-title` )?.focus();
      return;
    }

    const values: EntryValues = entry
      ? {
          title,
          ...( slug === entry.slug ? {} : { slug } ),
          ...( place === entry.parent ? {} : { parent: place } ),
        }
      : {
          title,
          status,
          parent: place,
          ...( isVendor ? { isVendor } : {} ),
        };

    setSaving( status ?? 'same' );
    setError( '' );
    onSave( entry?.id, values )
      .then( ( id ) => {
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

        onClose();
      } )
      .catch( ( { message }: ApiError ) => setError( message ) )
      .finally( () => setSaving( undefined ) );
  };

  return (
    <Dialog
      open={ open }
      // A click beside a form must not throw away what was typed.
      disablePointerDismissal
      onOpenChange={ ( next ) => next || saving || leave() }
    >
      <DialogContent
        showCloseButton={ false }
        className="max-w-[calc(100%-2rem)] bg-card text-[15px] sm:max-w-lg"
      >
        <DialogHeader>
          <DialogTitle className="text-xl">
            { HEADINGS[ type ][ entry ? 'edit' : 'create' ] }
          </DialogTitle>
        </DialogHeader>
        <form
          data-testid="wedocs-form"
          noValidate
          onSubmit={ ( event: FormEvent ) => {
            event.preventDefault();
            // Enter: the button that is marked as the main one.
            const status = canPublish ? 'publish' : 'draft';
            save( entry ? undefined : status );
          } }
          className="flex flex-col gap-5"
        >
          <Field id={ `${ field }-title` } label={ __( 'Title', 'wedocs' ) }>
            <Input
              data-testid="wedocs-form-title"
              id={ `${ field }-title` }
              type="text"
              required
              aria-invalid={ error ? true : undefined }
              aria-describedby={ `${ field }-error` }
              value={ title }
              onChange={ ( event ) => {
                setError( '' );
                setTitle( event.target.value );
              } }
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
              <Select
                value={ String( place ) }
                onValueChange={ ( value ) => setPlace( Number( value ) ) }
                items={ places.map( ( { id, name } ) => ( {
                  value: String( id ),
                  label: name,
                } ) ) }
              >
                <SelectTrigger
                  data-testid="wedocs-form-section"
                  id={ `${ field }-place` }
                  className="h-11! w-full rounded-xl px-3.5 text-sm"
                >
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  { places.map( ( { id, name, usable } ) => (
                    <SelectItem
                      key={ id }
                      value={ String( id ) }
                      disabled={ ! usable }
                    >
                      { name }
                    </SelectItem>
                  ) ) }
                </SelectContent>
              </Select>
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
                  { ! isPro && vendorDocs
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
                disabled={ ! isPro && vendorDocs > 0 }
                checked={ isVendor }
                onCheckedChange={ setIsVendor }
              />
            </div>
          ) : null }
          <p
            id={ `${ field }-error` }
            role="alert"
            className="text-sm text-destructive empty:hidden"
          >
            { error }
          </p>
          <DialogFooter>
            <Button
              data-testid="wedocs-form-cancel"
              type="button"
              variant="outline"
              disabled={ Boolean( saving ) }
              onClick={ onClose }
            >
              { __( 'Cancel', 'wedocs' ) }
            </Button>
            { entry || ! canPublish ? null : (
              <Button
                data-testid="wedocs-form-draft"
                type="button"
                variant="outline"
                disabled={ Boolean( saving ) }
                onClick={ () => save( 'draft' ) }
              >
                { saving === 'draft'
                  ? __( 'Saving…', 'wedocs' )
                  : __( 'Save as draft', 'wedocs' ) }
              </Button>
            ) }
            <Button
              data-testid="wedocs-form-save"
              type="submit"
              disabled={ Boolean( saving ) }
            >
              { saving && ( saving !== 'draft' || ! canPublish )
                ? __( 'Saving…', 'wedocs' )
                : submitLabel }
            </Button>
          </DialogFooter>
        </form>
        { question }
      </DialogContent>
    </Dialog>
  );
}
