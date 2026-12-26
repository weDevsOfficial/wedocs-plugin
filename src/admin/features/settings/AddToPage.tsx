/** The dialog that puts a shortcode on a page, a new one or one of the site. */

import { Input, RadioGroup, RadioGroupItem, toast } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { useId, useState } from 'react';
import type { JSX } from 'react';

import { FormDialog } from '@/shared/components/FormDialog';
import { settingsStore } from '@/stores/settings';

import { INPUT, PageControl } from './SimpleControls';

const NEW = 'new';
const LABEL = 'mb-1.5 block text-sm font-medium text-foreground';

export function AddToPage( {
  shortcode,
  pageTitle,
  open,
  onClose,
}: {
  readonly shortcode: string;
  /** For a new page. */
  readonly pageTitle: string;
  readonly open: boolean;
  readonly onClose: () => void;
} ): JSX.Element {
  const id = useId();
  const [ where, setWhere ] = useState( NEW );
  const [ title, setTitle ] = useState( pageTitle );
  const [ page, setPage ] = useState( 0 );
  const { addToPage } = useDispatch( settingsStore );
  const elsewhere = useSelect(
    ( select ) => select( settingsStore ).getShortcodePages()?.elsewhere ?? [],
    []
  );
  const isNew = where === NEW;

  const validate = (): Record< string, string > => {
    if ( isNew ) {
      return title.trim()
        ? {}
        : { title: __( 'Give the page a title.', 'wedocs' ) };
    }

    if ( ! page ) {
      return { page: __( 'Choose a page.', 'wedocs' ) };
    }

    return elsewhere.includes( page )
      ? {
          page: __(
            'This page is made with Elementor. Open it there and add the shortcode or a weDocs widget.',
            'wedocs'
          ),
        }
      : {};
  };

  return (
    <FormDialog
      open={ open }
      title={ __( 'Add to a page', 'wedocs' ) }
      description={ shortcode }
      submitLabel={
        isNew
          ? __( 'Create and publish', 'wedocs' )
          : __( 'Add to the page', 'wedocs' )
      }
      values={ { where, title, page } }
      validate={ validate }
      hasProblemText
      onSubmit={ () =>
        addToPage( shortcode, isNew ? title.trim() : page ).then(
          ( { link } ) =>
            toast.success(
              isNew
                ? __( 'The page is published.', 'wedocs' )
                : __( 'Added at the end of the page.', 'wedocs' ),
              {
                action: {
                  label: __( 'View page', 'wedocs' ),
                  onClick: () => window.open( link, '_blank', 'noopener' ),
                },
              }
            )
        )
      }
      onClose={ onClose }
    >
      { ( errors, problemId ) => (
        <>
          <RadioGroup
            aria-label={ __( 'Which page', 'wedocs' ) }
            value={ where }
            onValueChange={ ( next ) => setWhere( String( next ) ) }
            className="gap-3"
          >
            { [
              [ NEW, __( 'A new page', 'wedocs' ) ],
              [ 'old', __( 'A page you have', 'wedocs' ) ],
            ].map( ( [ value, label ] ) => (
              <div key={ value } className="flex items-center gap-2.5">
                <RadioGroupItem
                  id={ `${ id }-${ value }` }
                  value={ value }
                  data-testid={ `wedocs-add-to-${ value }` }
                />
                <label
                  htmlFor={ `${ id }-${ value }` }
                  className="text-sm text-foreground"
                >
                  { label }
                </label>
              </div>
            ) ) }
          </RadioGroup>
          <div>
            <label htmlFor={ `${ id }-value` } className={ LABEL }>
              { isNew ? __( 'Title', 'wedocs' ) : __( 'Page', 'wedocs' ) }
            </label>
            { isNew ? (
              <Input
                id={ `${ id }-value` }
                data-testid="wedocs-add-title"
                className={ INPUT }
                maxLength={ 200 }
                value={ title }
                aria-invalid={ errors.title ? true : undefined }
                aria-describedby={ problemId }
                onChange={ ( event ) => setTitle( event.target.value ) }
              />
            ) : (
              <PageControl
                value={ page }
                aria={ {
                  id: `${ id }-value`,
                  'data-testid': 'wedocs-add-page',
                  'aria-describedby': problemId,
                  'aria-invalid': errors.page ? true : undefined,
                  disabled: false,
                } }
                onChange={ ( next ) => setPage( Number( next ) ) }
              />
            ) }
          </div>
        </>
      ) }
    </FormDialog>
  );
}
