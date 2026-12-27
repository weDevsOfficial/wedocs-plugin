/** What the menu of a doc, a section and an article offers, and the button that adds one below it. */

import { Button, DropdownMenuItem } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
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
import { memo } from 'react';
import type { JSX } from 'react';

import { ProBadge } from '@/shared/components/ProBadge';
import { useUpgrade } from '@/shared/components/Upgrade';
import { showsPro, useBoot } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';

import { useEditing } from './editing';
import { FREE_LEVELS, MAX_LEVELS } from './model';
import type { Entry, EntryType } from './types';

const ADD_BELOW: Readonly< Record< EntryType, string > > = {
  doc: __( 'Add section', 'wedocs' ),
  section: __( 'Add article', 'wedocs' ),
  article: __( 'Add article inside', 'wedocs' ),
};

export const SECOND_VENDOR_DOC = __( 'More than one vendor doc', 'wedocs' );

/**
 * Whether an entry can hold a new one from this user.
 * @param entry
 * @param level On which level inside its doc an article is. Left out for a doc and a section: both can.
 */
export function useCanAdd( entry: Entry, level = 0 ): boolean {
  const { isPro } = useBoot();
  const canEdit = useCan( CAPS.EDIT_DOCS );

  return (
    Boolean( useEditing() ) &&
    canEdit &&
    entry.editUrl !== null &&
    level < ( isPro ? MAX_LEVELS : FREE_LEVELS )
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

    if ( ! useCanAdd( entry ) ) {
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
        className="mt-3 h-11 w-full justify-start px-4 text-sm font-medium"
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
  /** On which level inside its doc an article is. */
  readonly level?: number;
}

/**
 * The entries at the top of a menu.
 * @param root0
 * @param root0.type
 * @param root0.entry
 * @param root0.level
 */
export function EntryItems( {
  type,
  entry,
  level = 0,
}: EntryMenuProps ): JSX.Element {
  const editing = useEditing();
  const boot = useBoot();
  const { isDokan, isPro } = boot;
  const canAdd = useCanAdd( entry, level );
  const canEditDocs = useCan( CAPS.EDIT_DOCS );
  const canPublish = useCan( CAPS.PUBLISH_DOCS );
  const { editUrl, isVendor, link, status } = entry;
  const upgrade = useUpgrade();
  const needsPro = ! isVendor && ! isPro && Boolean( editing?.vendorDocs );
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
      { showsPro( boot ) &&
      level >= FREE_LEVELS &&
      level < MAX_LEVELS &&
      editing &&
      canEditDocs &&
      editUrl ? (
        <DropdownMenuItem
          data-testid="wedocs-action-add-pro"
          onClick={ () =>
            upgrade( __( 'An article inside this one', 'wedocs' ) )
          }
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
              onClick={ () =>
                needsPro
                  ? upgrade( SECOND_VENDOR_DOC )
                  : editing.set(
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
              { needsPro ? <ProBadge /> : null }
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
