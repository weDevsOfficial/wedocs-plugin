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
import { createContext, useContext } from 'react';
import type { JSX, ReactNode } from 'react';

import type { BoardCard, BoardColumn, BoardId, Move } from './layout';

/**
 * All columns a card can move to, and how. A context and not props, so a move
 * draws an open menu again and not the button of every card.
 */
const MovesContext = createContext< {
  readonly columns: readonly BoardColumn[];
  /** Left out, the menus offer no Move. */
  readonly onMove?: Move;
} >( { columns: [] } );

export function MovesProvider< Card extends BoardCard >( {
  columns,
  onMove,
  children,
}: {
  readonly columns: readonly BoardColumn< Card >[];
  readonly onMove?: Move< Card >;
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    // A menu hands back the card it was given.
    <MovesContext.Provider value={ { columns, onMove: onMove as Move } }>
      { children }
    </MovesContext.Provider>
  );
}

interface CardMenuProps {
  readonly card: BoardCard;
  /** The column the card is in. */
  readonly column: BoardColumn;
  /** False: this card stays where it is. */
  readonly movable?: boolean;
  /** The entries above the Move ones. */
  readonly children: ReactNode;
  /** The entries below them. */
  readonly after?: ReactNode;
}

const menuButtonId = ( cardId: BoardId ): string =>
  `wedocs-card-${ cardId }-menu`;

function MoveItems( {
  card,
  column,
}: Pick< CardMenuProps, 'card' | 'column' > ): JSX.Element | null {
  const { columns, onMove } = useContext( MovesContext );

  if ( ! onMove ) {
    return null;
  }

  const index = column.cards.indexOf( card );
  const others = columns.filter( ( { id } ) => id !== column.id );

  return (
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
  );
}

export function CardMenu( {
  card,
  column,
  movable = true,
  children,
  after,
}: CardMenuProps ): JSX.Element {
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
        { movable ? <MoveItems card={ card } column={ column } /> : null }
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
