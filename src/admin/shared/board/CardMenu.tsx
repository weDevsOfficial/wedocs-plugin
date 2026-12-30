/** The menu of a card. Its Move entries do what dragging does. */

import {
  Button,
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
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
import { createContext, useContext, useId, useState } from 'react';
import type { JSX, ReactNode } from 'react';

import { SEARCH_FROM, SearchSelect } from '@/shared/components/SearchSelect';

import type { BoardCard, BoardColumn, BoardId, Move } from './layout';
import { slide } from './slide';

/**
 * All columns a card can move to, and how. A context and not props, so a move
 * draws an open menu again and not the button of every card.
 */
const MovesContext = createContext< {
  readonly columns: readonly BoardColumn[];
  /** Left out, the menus offer no Move. */
  readonly onMove?: Move;
  /** Opens the dialog to choose the column in, where a menu would be too long. */
  readonly ask?: ( card: BoardCard, column: BoardColumn ) => void;
} >( { columns: [] } );

const menuButtonId = ( cardId: BoardId ): string =>
  `wedocs-card-${ cardId }-menu`;

// To the end of another column. The focus goes back to the button of the menu,
// which is a new one there: the card is a new element in the other column.
function moveToColumn( card: BoardCard, column: BoardColumn, onMove: Move ) {
  slide( () => onMove( card, column.id, column.cards.length ) );
  requestAnimationFrame(
    () => document.getElementById( menuButtonId( card.id ) )?.focus()
  );
}

function MoveDialog( {
  open,
  card,
  columns,
  onMove,
  onClose,
}: {
  readonly open: boolean;
  readonly card: BoardCard;
  readonly columns: readonly BoardColumn[];
  readonly onMove: Move;
  readonly onClose: () => void;
} ): JSX.Element {
  const [ chosen, setChosen ] = useState( '' );
  const id = useId();
  const column = columns.find( ( one ) => String( one.id ) === chosen );

  return (
    <Dialog open={ open } onOpenChange={ ( next ) => next || onClose() }>
      <DialogContent
        showCloseButton={ false }
        className="max-w-[calc(100%-2rem)] bg-card text-[15px] sm:max-w-md"
      >
        <DialogHeader>
          <DialogTitle className="text-start text-xl leading-7 [overflow-wrap:anywhere]">
            { sprintf(
              /* translators: %s: title of a card. */
              __( 'Move “%s”', 'wedocs' ),
              card.title
            ) }
          </DialogTitle>
        </DialogHeader>
        <form
          data-testid="wedocs-form"
          onSubmit={ ( event ) => {
            event.preventDefault();

            if ( column ) {
              onClose();
              moveToColumn( card, column, onMove );
            }
          } }
          className="flex flex-col gap-5"
        >
          <div>
            <label htmlFor={ id } className="font-medium">
              { __( 'Move to', 'wedocs' ) }
            </label>
            <div className="mt-2">
              <SearchSelect
                aria={ { id, 'data-testid': 'wedocs-form-column' } }
                options={ columns.map( ( one ) => ( {
                  value: String( one.id ),
                  label: one.title,
                } ) ) }
                value={ chosen }
                onChange={ setChosen }
              />
            </div>
          </div>
          <DialogFooter>
            <Button
              data-testid="wedocs-form-cancel"
              type="button"
              variant="outline"
              onClick={ onClose }
            >
              { __( 'Cancel', 'wedocs' ) }
            </Button>
            <Button
              data-testid="wedocs-form-save"
              type="submit"
              disabled={ ! column }
            >
              { __( 'Move', 'wedocs' ) }
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

export function MovesProvider< Card extends BoardCard >( {
  columns,
  onMove,
  children,
}: {
  readonly columns: readonly BoardColumn< Card >[];
  readonly onMove?: Move< Card >;
  readonly children: ReactNode;
} ): JSX.Element {
  // The card stays while its dialog closes. The key makes each opening a new form.
  const [ asked, setAsked ] = useState< {
    readonly open: boolean;
    readonly key: number;
    readonly card?: BoardCard;
    readonly from?: BoardId;
  } >( { open: false, key: 0 } );

  return (
    <MovesContext.Provider
      value={ {
        columns,
        // A menu hands back the card it was given.
        onMove: onMove as Move,
        ask: ( card, { id } ) =>
          setAsked( { open: true, key: asked.key + 1, card, from: id } ),
      } }
    >
      { children }
      { onMove && asked.card ? (
        <MoveDialog
          key={ `move-${ asked.key }` }
          open={ asked.open }
          card={ asked.card }
          columns={ columns.filter( ( { id } ) => id !== asked.from ) }
          onMove={ onMove as Move }
          onClose={ () => setAsked( { ...asked, open: false } ) }
        />
      ) : null }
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

function MoveItems( {
  card,
  column,
}: Pick< CardMenuProps, 'card' | 'column' > ): JSX.Element | null {
  const { columns, onMove, ask } = useContext( MovesContext );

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
        onClick={ () => slide( () => onMove( card, column.id, index - 1 ) ) }
      >
        <ArrowUp aria-hidden="true" />
        { __( 'Move up', 'wedocs' ) }
      </DropdownMenuItem>
      <DropdownMenuItem
        data-testid="wedocs-action-move-down"
        disabled={ index === column.cards.length - 1 }
        onClick={ () => slide( () => onMove( card, column.id, index + 1 ) ) }
      >
        <ArrowDown aria-hidden="true" />
        { __( 'Move down', 'wedocs' ) }
      </DropdownMenuItem>
      { others.length > SEARCH_FROM ? (
        <DropdownMenuItem
          data-testid="wedocs-action-move-to"
          onClick={ () => ask?.( card, column ) }
        >
          <FolderInput aria-hidden="true" />
          { __( 'Move to…', 'wedocs' ) }
        </DropdownMenuItem>
      ) : null }
      { others.length && others.length <= SEARCH_FROM ? (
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
                onClick={ () => moveToColumn( card, other, onMove ) }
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
