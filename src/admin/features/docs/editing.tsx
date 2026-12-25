/** What can be done with a doc, a section and an article: the menu entries, and the dialogs they open. */

import { Button, DropdownMenuItem, toast } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  ExternalLink,
  Eye,
  EyeOff,
  Lock,
  LockOpen,
  Pencil,
  Plus,
  Shapes,
  SquarePen,
  Store,
  Trash2,
} from 'lucide-react';
import { createContext, memo, useContext, useMemo, useState } from 'react';
import type { JSX, ReactNode } from 'react';
import { useNavigate } from 'react-router-dom';

import { ConfirmDialog } from '@/shared/components/ConfirmDialog';
import { ProBadge } from '@/shared/components/ProBadge';
import { useBoot } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';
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
          .catch( ( { message }: ApiError ) => toast.error( message ) )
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

const ADD_BELOW: Readonly< Record< EntryType, string > > = {
  doc: __( 'Add section', 'wedocs' ),
  section: __( 'Add article', 'wedocs' ),
  article: __( 'Add article inside', 'wedocs' ),
};

/**
 * Whether an entry can hold a new one from this user: an article only with weDocs Pro.
 * @param type
 * @param entry
 */
function useCanAdd( type: EntryType, entry: Entry ): boolean {
  const { isPro } = useBoot();
  const canEdit = useCan( CAPS.EDIT_DOCS );

  return (
    Boolean( useEditing() ) &&
    canEdit &&
    entry.editUrl !== null &&
    ( type !== 'article' || isPro )
  );
}

/**
 * "Add section" below a column, "Add article" below a list. Not there without the right to add one.
 * @param root0
 * @param root0.type
 * @param root0.entry
 */
export const AddButton = memo(
  ( {
    type,
    entry,
  }: {
    readonly type: EntryType;
    readonly entry: Entry;
  } ): JSX.Element | null => {
    const editing = useEditing();

    if ( ! useCanAdd( type, entry ) ) {
      return null;
    }

    return (
      <Button
        data-testid={ `wedocs-docs-add-${ entry.id }` }
        variant="ghost"
        onClick={ () =>
          editing?.create( type === 'doc' ? 'section' : 'article', entry.id )
        }
        aria-label={ sprintf(
          /* translators: 1: "Add section" or "Add article", 2: title of the doc or section it goes to. */
          __( '%1$s to %2$s', 'wedocs' ),
          ADD_BELOW[ type ],
          entry.title
        ) }
        className="mt-3 h-11 w-full justify-start px-4 text-[15px] font-medium"
      >
        <Plus aria-hidden="true" />
        { ADD_BELOW[ type ] }
      </Button>
    );
  }
);

export const iconLabel = ( { icon }: Entry ): string =>
  icon ? __( 'Change icon', 'wedocs' ) : __( 'Add icon', 'wedocs' );

interface EntryMenuProps {
  readonly type: EntryType;
  readonly entry: Entry & { readonly isVendor?: boolean };
}

/**
 * The entries at the top of a menu.
 * @param root0
 * @param root0.type
 * @param root0.entry
 */
export function EntryItems( { type, entry }: EntryMenuProps ): JSX.Element {
  const editing = useEditing();
  const { isDokan, isPro } = useBoot();
  const canAdd = useCanAdd( type, entry );
  const canEditDocs = useCan( CAPS.EDIT_DOCS );
  const canPublish = useCan( CAPS.PUBLISH_DOCS );
  const { editUrl, isVendor, link, status } = entry;
  const navigate = useNavigate();
  const isPublic = status === 'publish';

  return (
    <>
      { canAdd ? (
        <DropdownMenuItem
          data-testid="wedocs-action-add"
          onClick={ () =>
            editing?.create( type === 'doc' ? 'section' : 'article', entry.id )
          }
        >
          <Plus aria-hidden="true" />
          { ADD_BELOW[ type ] }
        </DropdownMenuItem>
      ) : null }
      { type === 'article' && ! isPro && editing && canEditDocs && editUrl ? (
        <DropdownMenuItem
          data-testid="wedocs-action-add-pro"
          onClick={ () => void navigate( '/premium' ) }
        >
          <Plus aria-hidden="true" />
          { ADD_BELOW.article }
          <ProBadge />
        </DropdownMenuItem>
      ) : null }
      <DropdownMenuItem
        data-testid="wedocs-action-edit"
        disabled={ ! editUrl }
        render={
          // eslint-disable-next-line jsx-a11y/anchor-has-content -- the item renders its children inside this link.
          editUrl ? <a href={ editUrl } /> : undefined
        }
      >
        <Pencil aria-hidden="true" />
        { __( 'Edit', 'wedocs' ) }
      </DropdownMenuItem>
      { editing ? (
        <DropdownMenuItem
          data-testid="wedocs-action-quick-edit"
          disabled={ ! editUrl }
          onClick={ () => editing.quickEdit( type, entry ) }
        >
          <SquarePen aria-hidden="true" />
          { __( 'Quick edit', 'wedocs' ) }
        </DropdownMenuItem>
      ) : null }
      { type !== 'article' && editing && editUrl ? (
        <DropdownMenuItem
          data-testid="wedocs-action-icon"
          onClick={ () => editing.changeIcon( entry ) }
        >
          <Shapes aria-hidden="true" />
          { iconLabel( entry ) }
        </DropdownMenuItem>
      ) : null }
      { link ? (
        <DropdownMenuItem
          data-testid="wedocs-action-view"
          render={
            // eslint-disable-next-line jsx-a11y/anchor-has-content -- the item renders its children inside this link.
            <a href={ link } target="_blank" rel="noreferrer" />
          }
        >
          <ExternalLink aria-hidden="true" />
          { __( 'View on the site', 'wedocs' ) }
        </DropdownMenuItem>
      ) : null }
      { editing && editUrl ? (
        <>
          { isPublic || canPublish ? (
            <DropdownMenuItem
              data-testid="wedocs-action-publish"
              onClick={ () =>
                isPublic
                  ? editing.set(
                      entry,
                      { status: 'draft' },
                      __( 'It is a draft now.', 'wedocs' )
                    )
                  : editing.set(
                      entry,
                      { status: 'publish' },
                      __( 'Published.', 'wedocs' )
                    )
              }
            >
              { isPublic ? (
                <EyeOff aria-hidden="true" />
              ) : (
                <Eye aria-hidden="true" />
              ) }
              { isPublic
                ? __( 'Switch to draft', 'wedocs' )
                : __( 'Publish', 'wedocs' ) }
            </DropdownMenuItem>
          ) : null }
          { type === 'doc' &&
          isPro &&
          canPublish &&
          ( isPublic || status === 'private' ) ? (
            <DropdownMenuItem
              data-testid="wedocs-action-private"
              onClick={ () => editing.setPrivate( entry, isPublic ) }
            >
              { isPublic ? (
                <Lock aria-hidden="true" />
              ) : (
                <LockOpen aria-hidden="true" />
              ) }
              { isPublic
                ? __( 'Make private', 'wedocs' )
                : __( 'Make public', 'wedocs' ) }
            </DropdownMenuItem>
          ) : null }
          { type === 'doc' && canEditDocs && ( isDokan || isVendor ) ? (
            <DropdownMenuItem
              data-testid="wedocs-action-vendor"
              disabled={ ! isVendor && ! isPro && editing.vendorDocs > 0 }
              onClick={ () =>
                editing.set(
                  entry,
                  { isVendor: ! isVendor },
                  isVendor
                    ? __( 'Everybody can read it now.', 'wedocs' )
                    : __( 'Only vendors can read it now.', 'wedocs' )
                )
              }
            >
              <Store aria-hidden="true" />
              { isVendor
                ? __( 'Not only for vendors', 'wedocs' )
                : __( 'Only for vendors', 'wedocs' ) }
            </DropdownMenuItem>
          ) : null }
        </>
      ) : null }
    </>
  );
}

/**
 * The last entry of a menu.
 * @param root0
 * @param root0.type
 * @param root0.entry
 */
export function TrashItem( {
  type,
  entry,
}: EntryMenuProps ): JSX.Element | null {
  const editing = useEditing();

  return editing ? (
    <DropdownMenuItem
      data-testid="wedocs-action-trash"
      variant="destructive"
      disabled={ ! entry.editUrl }
      onClick={ () => editing.trash( type, entry ) }
    >
      <Trash2 aria-hidden="true" />
      { __( 'Move to Trash', 'wedocs' ) }
    </DropdownMenuItem>
  ) : null;
}
