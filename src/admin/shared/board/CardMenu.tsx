/** The menu of a card. Its Move entries do what dragging does. */

import {
  Button,
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuSub,
  DropdownMenuSubContent,
  DropdownMenuSubTrigger,
  DropdownMenuTrigger,
} from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import {
  ArrowDown,
  ArrowUp,
  EllipsisVertical,
  FolderInput,
} from 'lucide-react';
import type { JSX, ReactNode } from 'react';

import type { BoardCard, BoardColumn, BoardId, Move } from './layout';

interface CardMenuProps< Card extends BoardCard > {
  readonly card: Card;
  /** The column the card is in, and all columns it can move to. */
  readonly column: BoardColumn< Card >;
  readonly columns: readonly BoardColumn< Card >[];
  /** Left out, the menu offers no Move. */
  readonly onMove?: Move< Card >;
  /** The entries above the Move ones. */
  readonly children: ReactNode;
  /** The entries below them. */
  readonly after?: ReactNode;
}

const menuButtonId = ( cardId: BoardId ): string =>
  `wedocs-card-${ cardId }-menu`;

export function CardMenu< Card extends BoardCard >( {
  card,
  column,
  columns,
  onMove,
  children,
  after,
}: CardMenuProps< Card > ): JSX.Element {
  const index = column.cards.indexOf( card );
  const others = columns.filter( ( { id } ) => id !== column.id );

  return (
    <DropdownMenu>
      <DropdownMenuTrigger
        data-testid={ `wedocs-card-menu-${ card.id }` }
        id={ menuButtonId( card.id ) }
        render={ <Button variant="ghost" size="icon-sm" /> }
        aria-label={ sprintf(
          /* translators: %s: title of a card. */
          __( 'Actions for %s', 'wedocs' ),
          card.title
        ) }
      >
        <EllipsisVertical aria-hidden="true" />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" className="w-auto min-w-44">
        { children }
        { onMove ? (
          <>
            <DropdownMenuSeparator />
            <DropdownMenuItem
              data-testid="wedocs-action-move-up"
              disabled={ index === 0 }
              onClick={ () => onMove( card, column.id, index - 1 ) }
            >
              <ArrowUp aria-hidden="true" />
              { __( 'Move up', 'wedocs' ) }
            </DropdownMenuItem>
            <DropdownMenuItem
              data-testid="wedocs-action-move-down"
              disabled={ index === column.cards.length - 1 }
              onClick={ () => onMove( card, column.id, index + 1 ) }
            >
              <ArrowDown aria-hidden="true" />
              { __( 'Move down', 'wedocs' ) }
            </DropdownMenuItem>
            { others.length ? (
              <DropdownMenuSub>
                <DropdownMenuSubTrigger data-testid="wedocs-action-move-to">
                  <FolderInput aria-hidden="true" />
                  { __( 'Move to', 'wedocs' ) }
                </DropdownMenuSubTrigger>
                <DropdownMenuSubContent className="max-w-64">
                  { others.map( ( other ) => (
                    <DropdownMenuItem
                      data-testid={ `wedocs-action-move-to-${ other.id }` }
                      key={ other.id }
                      onClick={ () => {
                        onMove( card, other.id, other.cards.length );
                        // The menu gives the focus back to its own button, and that
                        // one is gone: the card is a new element in the other column.
                        requestAnimationFrame(
                          () =>
                            document
                              .getElementById( menuButtonId( card.id ) )
                              ?.focus()
                        );
                      } }
                    >
                      <span className="truncate">{ other.title }</span>
                    </DropdownMenuItem>
                  ) ) }
                </DropdownMenuSubContent>
              </DropdownMenuSub>
            ) : null }
          </>
        ) : null }
        { after ? (
          <>
            <DropdownMenuSeparator />
            { after }
          </>
        ) : null }
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
