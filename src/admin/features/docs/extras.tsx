/** What an add-on puts on a doc or an article: marks beside its title and a menu of actions. */

import {
  Button,
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@wedevs/plugin-ui';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';
import { EllipsisVertical } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ComponentType, JSX, ReactNode } from 'react';

import { FILTERS } from '@/shared/filters';

import type { Doc, DocStatus } from './types';

/** What the filters are told about a doc or an article. */
export interface DocItem {
  readonly id: number;
  readonly title: string;
  readonly type: 'doc' | 'article';
  /** Left out for an article. */
  readonly status?: DocStatus;
  /** Left out for a doc. False when the user may not edit the article. */
  readonly editable?: boolean;
}

export interface DocActionDialogProps {
  readonly item: DocItem;
  readonly open: boolean;
  readonly onClose: () => void;
}

export interface DocAction {
  readonly id: string;
  readonly label: string;
  readonly icon: LucideIcon;
  /** Done at once. */
  readonly onSelect?: () => void;
  /** Or a dialog that does it. It stays mounted while it closes. */
  readonly dialog?: ComponentType< DocActionDialogProps >;
}

export const docItem = ( { id, title, status }: Doc ): DocItem => ( {
  id,
  title,
  status,
  type: 'doc',
} );

const actionsOf = ( item: DocItem ): readonly DocAction[] =>
  applyFilters( FILTERS.DOC_ROW_ACTIONS, [], item ) as DocAction[];

export const hasActions = ( item: DocItem ): boolean =>
  actionsOf( item ).length > 0;

export function DocBadges( { item }: { readonly item: DocItem } ): JSX.Element {
  return (
    <>{ applyFilters( FILTERS.DOC_TREE_BADGES, [], item ) as ReactNode[] }</>
  );
}

// Asked for when the menu opens, so an entry says what is true then.
function Entries( {
  item,
  onChoose,
}: {
  readonly item: DocItem;
  readonly onChoose: ( action: DocAction ) => void;
} ): JSX.Element {
  return (
    <>
      { actionsOf( item ).map( ( action ) => (
        <DropdownMenuItem
          data-testid={ `wedocs-action-${ action.id }` }
          key={ action.id }
          onClick={ () => onChoose( action ) }
        >
          <action.icon aria-hidden="true" />
          { action.label }
        </DropdownMenuItem>
      ) ) }
    </>
  );
}

/**
 * The menu of a doc or an article, with what add-ons put into it. Not there when it would be empty.
 * @param root0
 * @param root0.item
 * @param root0.children The entries above those of the add-ons.
 * @param root0.after    The entries below them.
 */
export function DocMenu( {
  item,
  children,
  after,
}: {
  readonly item: DocItem;
  readonly children?: ReactNode;
  readonly after?: ReactNode;
} ): JSX.Element | null {
  const [ chosen, setChosen ] = useState< DocAction >();
  const [ open, setOpen ] = useState( false );
  const Dialog = chosen?.dialog;

  if ( ! children && ! hasActions( item ) ) {
    return null;
  }

  return (
    <>
      <DropdownMenu>
        <DropdownMenuTrigger
          data-testid={ `wedocs-doc-menu-${ item.id }` }
          render={ <Button variant="ghost" size="icon-sm" /> }
          aria-label={ sprintf(
            /* translators: %s: title of a doc or an article. */
            __( 'Actions for %s', 'wedocs' ),
            item.title
          ) }
        >
          <EllipsisVertical aria-hidden="true" />
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" className="w-auto min-w-44">
          { children }
          { children && hasActions( item ) ? <DropdownMenuSeparator /> : null }
          <Entries
            item={ item }
            onChoose={ ( action ) => {
              action.onSelect?.();
              setChosen( action );
              setOpen( Boolean( action.dialog ) );
            } }
          />
          { after ? (
            <>
              <DropdownMenuSeparator />
              { after }
            </>
          ) : null }
        </DropdownMenuContent>
      </DropdownMenu>
      { Dialog ? (
        <Dialog
          item={ item }
          open={ open }
          onClose={ () => setOpen( false ) }
        />
      ) : null }
    </>
  );
}
