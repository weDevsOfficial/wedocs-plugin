/** What can be done with a doc, a section and an article, and the dialogs for it. */

import { toast } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { createContext, useContext, useMemo, useState } from 'react';
import type { JSX, ReactNode } from 'react';

import { ConfirmDialog } from '@/shared/components/ConfirmDialog';
import type { ApiError } from '@/shared/utils/request';

import { EntryDialog } from './EntryDialog';
import { IconDialog } from './IconDialog';
import type { Doc, Entry, EntryActions, EntryType, EntryValues } from './types';

interface Editing {
  /** A new one below `parent`, 0 for a doc. */
  readonly create: ( type: EntryType, parent: number ) => void;
  readonly quickEdit: ( type: EntryType, entry: Entry ) => void;
  readonly trash: ( type: EntryType, entry: Entry ) => void;
  readonly changeIcon: ( entry: Entry ) => void;
  /** Saves one value and says so. */
  readonly set: ( entry: Entry, values: EntryValues, done: string ) => void;
  readonly setPrivate: ( entry: Entry, isPrivate: boolean ) => void;
  /** Resolves when it is saved, or could not be. */
  readonly order: ( ids: readonly number[] ) => Promise< void >;
  /** Number of docs only vendors see. Without weDocs Pro there can be one. */
  readonly vendorDocs: number;
}

const EditingContext = createContext< Editing | undefined >( undefined );

/** Undefined where the docs can only be looked at. */
export const useEditing = () => useContext( EditingContext );

type Subject =
  | {
      readonly kind: 'form';
      readonly type: EntryType;
      readonly entry?: Entry;
      readonly parent: number;
    }
  | { readonly kind: 'trash'; readonly type: EntryType; readonly entry: Entry }
  | { readonly kind: 'icon'; readonly entry: Entry };

// Sections and articles that go to Trash with it.
function countBelow( docs: readonly Doc[], { id }: Entry ): number {
  const doc = docs.find( ( one ) => one.id === id );

  if ( doc ) {
    return doc.sections.reduce(
      ( count, { articles } ) => count + 1 + articles.length,
      0
    );
  }

  const section = docs
    .flatMap( ( { sections } ) => sections )
    .find( ( one ) => one.id === id );

  if ( section ) {
    return section.articles.length;
  }

  const articles = docs.flatMap( ( { sections } ) =>
    sections.flatMap( ( one ) => one.articles )
  );
  const below = ( parent: number ): number =>
    articles
      .filter( ( article ) => article.parent === parent )
      .reduce( ( count, article ) => count + 1 + below( article.id ), 0 );

  return below( id );
}

function TrashDialog( {
  open,
  entry,
  below,
  onTrash,
  onClose,
}: {
  readonly open: boolean;
  readonly entry: Entry;
  readonly below: number;
  readonly onTrash: EntryActions[ 'trash' ];
  readonly onClose: () => void;
} ): JSX.Element {
  const [ busy, setBusy ] = useState( false );

  return (
    <ConfirmDialog
      open={ open }
      title={ sprintf(
        /* translators: %s: title of a doc, a section or an article. */
        __( 'Move “%s” to Trash?', 'wedocs' ),
        entry.title
      ) }
      description={
        below
          ? sprintf(
              /* translators: %d: number of sections and articles. */
              _n(
                'The %d entry below it goes to Trash, too. You can restore both from there.',
                'The %d entries below it go to Trash, too. You can restore them from there.',
                below,
                'wedocs'
              ),
              below
            )
          : __( 'You can restore it from there.', 'wedocs' )
      }
      confirm={
        busy ? __( 'Moving…', 'wedocs' ) : __( 'Move to Trash', 'wedocs' )
      }
      destructive
      busy={ busy }
      onConfirm={ () => {
        setBusy( true );
        onTrash( entry.id )
          .then( () => {
            toast.success( __( 'Moved to Trash.', 'wedocs' ) );
            onClose();
          } )
          .catch( ( { code, message, status }: ApiError ) => {
            const isDeleted = status === 404;

            toast.error(
              isDeleted
                ? __( 'Somebody else has already deleted this.', 'wedocs' )
                : message
            );

            // Somebody else was faster: nothing is left to ask about.
            if ( isDeleted || code === 'wedocs_doc_in_trash' ) {
              onClose();
            }
          } )
          .finally( () => setBusy( false ) );
      } }
      onClose={ onClose }
    />
  );
}

export function EditingProvider( {
  docs,
  actions,
  children,
}: {
  readonly docs: readonly Doc[];
  /** Left out, nothing can be changed. */
  readonly actions?: EntryActions;
  readonly children: ReactNode;
} ): JSX.Element {
  // The subject stays while its dialog closes; a new key starts a fresh form.
  const [ dialog, setDialog ] = useState< {
    readonly key: number;
    readonly open: boolean;
    readonly subject?: Subject;
  } >( { key: 0, open: false } );

  const vendorDocs = docs.filter( ( { isVendor } ) => isVendor ).length;
  const editing = useMemo< Editing | undefined >( () => {
    if ( ! actions ) {
      return undefined;
    }

    const show = ( subject: Subject ) =>
      setDialog( ( { key } ) => ( { key: key + 1, open: true, subject } ) );
    const report = ( saved: Promise< unknown >, done?: string ) =>
      saved
        .then( () => void ( done && toast.success( done ) ) )
        .catch( ( { message }: ApiError ) => void toast.error( message ) );

    return {
      create: ( type, parent ) => show( { kind: 'form', type, parent } ),
      quickEdit: ( type, entry ) =>
        show( { kind: 'form', type, entry, parent: entry.parent ?? 0 } ),
      trash: ( type, entry ) => show( { kind: 'trash', type, entry } ),
      changeIcon: ( entry ) => show( { kind: 'icon', entry } ),
      set: ( { id }, values, done ) =>
        void report( actions.save( id, values ), done ),
      setPrivate: ( { id }, isPrivate ) =>
        void report(
          actions.setPrivate( id, isPrivate ),
          isPrivate
            ? __( 'Private now, with everything in it.', 'wedocs' )
            : __( 'Public now, with everything in it.', 'wedocs' )
        ),
      order: ( ids ) => report( actions.order( ids ) ),
      vendorDocs,
    };
  }, [ actions, vendorDocs ] );

  const { subject } = dialog;
  const opened = {
    open: dialog.open,
    onClose: () => setDialog( ( current ) => ( { ...current, open: false } ) ),
  };

  return (
    <EditingContext.Provider value={ editing }>
      { children }
      { actions && subject?.kind === 'form' ? (
        <EntryDialog
          key={ `dialog-${ dialog.key }` }
          { ...opened }
          type={ subject.type }
          entry={ subject.entry }
          parent={ subject.parent }
          docs={ docs }
          onSave={ actions.save }
        />
      ) : null }
      { actions && subject?.kind === 'trash' ? (
        <TrashDialog
          key={ `dialog-${ dialog.key }` }
          { ...opened }
          entry={ subject.entry }
          below={ countBelow( docs, subject.entry ) }
          onTrash={ actions.trash }
        />
      ) : null }
      { actions && subject?.kind === 'icon' ? (
        <IconDialog
          key={ `dialog-${ dialog.key }` }
          { ...opened }
          entry={ subject.entry }
          onSave={ actions.save }
        />
      ) : null }
    </EditingContext.Provider>
  );
}
