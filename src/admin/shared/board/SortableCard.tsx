/** The parts of a card every board has: its surface, its place drawn as dashes, and the card as something that can be dragged. */

import { useDndContext } from '@dnd-kit/core';
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Button } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { EllipsisVertical, GripVertical } from 'lucide-react';
import { memo } from 'react';
import type { JSX, ReactNode } from 'react';

import type { BoardCard } from './layout';

/** The color of what is in the hand, inside `InHand`: red where it cannot be dropped. */
export const HELD =
  'cursor-grabbing bg-lifted group-data-refused/hand:cursor-no-drop group-data-refused/hand:bg-refused group-data-refused/hand:ring-1 group-data-refused/hand:ring-destructive';

/** In the hand. */
const TILTED = 'motion-safe:-rotate-[2.5deg] rtl:motion-safe:rotate-[2.5deg]';

/**
 * Goes around what a `DragOverlay` shows, and knows whether it can be dropped where it is.
 * dnd-kit measures this element. Measuring a tilted card itself gives a wider
 * box, and the arrow keys then stop in the same column.
 * @param root0
 * @param root0.children
 */
export function InHand( {
  children,
}: {
  readonly children: ReactNode;
} ): JSX.Element {
  // Null until the places are measured.
  const { collisions } = useDndContext();

  return (
    <div
      data-testid="wedocs-in-hand"
      data-refused={ collisions?.length === 0 ? '' : undefined }
      className="group/hand"
    >
      { children }
    </div>
  );
}

interface CardSurfaceProps {
  readonly id: number | string;
  readonly title: string;
  readonly icon: ReactNode;
  /** After the icon, for example a status dot. */
  readonly mark?: ReactNode;
  /** In the hand: tilted and light violet. */
  readonly lifted?: boolean;
  /** Left out, it is a picture of the card, with nothing to press. */
  readonly onOpen?: () => void;
  readonly children: ReactNode;
}

export function CardSurface( {
  id,
  title,
  icon,
  mark,
  lifted = false,
  onOpen,
  children,
}: CardSurfaceProps ): JSX.Element {
  return (
    <div
      className={ `relative isolate p-5 ${
        lifted ? `cursor-grabbing ${ TILTED }` : ''
      }` }
    >
      { /* The shadow starts below the cut-out corner, or it would show in it. */ }
      <span
        aria-hidden="true"
        className="absolute inset-x-0 top-16 bottom-0 -z-10 rounded-[20px] shadow-card"
      />
      <span
        aria-hidden="true"
        className={ `wedocs-card-shape absolute inset-0 -z-10 rtl:-scale-x-100 ${
          lifted ? HELD : 'bg-card'
        }` }
      />
      { /* Beside the corner, so the title below has the whole width. */ }
      <div className="flex h-6 items-center gap-2.5 pe-20">
        { icon }
        { mark }
      </div>
      <h3 className="mt-4 text-base font-semibold leading-5 [overflow-wrap:anywhere]">
        { onOpen ? (
          // The button's ::after covers the card, so the whole card opens it.
          <button
            data-testid={ `wedocs-card-open-${ id }` }
            type="button"
            title={ title }
            onClick={ onOpen }
            className="rounded-sm text-start outline-none after:absolute after:inset-0 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-4"
          >
            <span className="line-clamp-2">{ title }</span>
          </button>
        ) : (
          <span className="line-clamp-2">{ title }</span>
        ) }
      </h3>
      { lifted ? (
        // The menu itself stays behind; the picture of the card is complete.
        <span
          className={ `absolute end-0 top-0 flex size-10 items-center justify-center rounded-full shadow-card ${ HELD }` }
        >
          <EllipsisVertical aria-hidden="true" className="size-4" />
        </span>
      ) : null }
      { children }
    </div>
  );
}

/**
 * The round button in the cut-out corner of a card, which opens its menu.
 * @param root0
 * @param root0.children
 */
export function CardCorner( {
  children,
}: {
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <div className="absolute end-0 top-0 flex text-muted-foreground [&>button]:size-10 [&>button]:rounded-full [&>button]:bg-card [&>button]:shadow-card [&>button]:hover:text-foreground">
      { children }
    </div>
  );
}

/**
 * Where a card was or will be: its size and shape, drawn as dashes.
 * @param root0
 * @param root0.children
 * @param root0.label
 * @param root0.quiet
 * @param root0.isRow
 */
export function DashedPlace( {
  children,
  // Every place where something can land says so.
  label = __( 'Drop here', 'wedocs' ),
  quiet = false,
  isRow = false,
}: {
  readonly children?: ReactNode;
  readonly label?: string;
  /** A small label, where nothing is on its way. */
  readonly quiet?: boolean;
  /** A row of a list, which has no corner cut out. */
  readonly isRow?: boolean;
} ): JSX.Element {
  return (
    <div
      data-testid={ quiet ? 'wedocs-empty-place' : 'wedocs-dashed-place' }
      className="relative"
    >
      <div className="invisible">{ children }</div>
      <svg
        aria-hidden="true"
        className={ `absolute inset-0 size-full stroke-2 ${
          isRow ? '' : 'wedocs-card-shape rtl:-scale-x-100'
        } ${
          quiet ? 'fill-none stroke-dashes' : 'fill-primary/5 stroke-primary'
        }` }
        strokeDasharray="9 7"
      >
        { /* Half a stroke in on every side, or the edge would cut it. */ }
        <rect
          x="1"
          y="1"
          rx={ isRow ? 11 : 19 }
          className="h-[calc(100%-2px)] w-[calc(100%-2px)]"
        />
      </svg>
      { isRow ? null : (
        <svg
          aria-hidden="true"
          viewBox="0 0 64 64"
          className={ `absolute end-0 top-0 size-16 fill-none stroke-2 rtl:-scale-x-100 ${
            quiet ? 'stroke-dashes' : 'stroke-primary'
          }` }
          strokeDasharray="9 7"
        >
          { /* The edge of the cut-out corner, as in `.wedocs-card-shape`. */ }
          <path d="M0 1A15 15 0 0 1 15 16V20A29 29 0 0 0 44 49H48A15 15 0 0 1 63 64" />
        </svg>
      ) }
      { label ? (
        <span
          className={ `absolute inset-0 flex items-center justify-center text-center ${
            quiet
              ? 'p-4 text-sm font-medium text-muted-foreground'
              : `font-semibold text-primary ${
                  isRow ? 'text-base' : 'p-4 text-2xl'
                }`
          }` }
        >
          { label }
        </span>
      ) : null }
    </div>
  );
}

type Sortable = ReturnType< typeof useSortable >;

// Memo: dnd-kit draws every card of the board again for each place a card passes.
const DragHandle = memo(
  ( {
    id,
    title,
    activatorRef,
    attributes,
    listeners,
  }: BoardCard &
    Pick< Sortable, 'attributes' | 'listeners' > & {
      readonly activatorRef: Sortable[ 'setActivatorNodeRef' ];
    } ): JSX.Element => {
    return (
      <Button
        data-testid={ `wedocs-card-drag-${ id }` }
        ref={ activatorRef }
        { ...attributes }
        { ...listeners }
        variant="ghost"
        size="icon-sm"
        aria-label={ sprintf(
          /* translators: %s: title of a card. */
          __( 'Drag %s', 'wedocs' ),
          title
        ) }
        className="cursor-grab opacity-0 group-hover/card:opacity-100 focus-visible:opacity-100 [@media(hover:none)]:opacity-100"
      >
        <GripVertical aria-hidden="true" />
      </Button>
    );
  }
);

interface SortableCardProps {
  readonly card: BoardCard;
  readonly movable: boolean;
  /** The card with nothing to press, for the size of its dashed place while it is dragged. */
  readonly picture: ReactNode;
  readonly menu: ReactNode;
  readonly children: ReactNode;
}

export function SortableCard( {
  card,
  movable,
  picture,
  menu,
  children,
}: SortableCardProps ): JSX.Element {
  const {
    attributes,
    isDragging,
    listeners,
    setActivatorNodeRef,
    setNodeRef,
    transform,
    transition,
  } = useSortable( { id: card.id, disabled: ! movable } );

  return (
    <li
      data-testid={ `wedocs-card-${ card.id }` }
      data-slide={ `card-${ card.id }` }
      ref={ setNodeRef }
      style={ { transform: CSS.Translate.toString( transform ), transition } }
      className="group/card relative"
    >
      { isDragging ? (
        <DashedPlace>{ picture }</DashedPlace>
      ) : (
        <>
          { /* A mouse or a finger drags the card anywhere; the keyboard has the handle beside the menu. */ }
          <div
            { ...listeners }
            className={
              movable ? 'cursor-grab touch-manipulation select-none' : ''
            }
          >
            { children }
          </div>
          { movable ? (
            <div className="absolute end-14 top-4 flex text-muted-foreground">
              <DragHandle
                id={ card.id }
                title={ card.title }
                activatorRef={ setActivatorNodeRef }
                attributes={ attributes }
                listeners={ listeners }
              />
            </div>
          ) : null }
          <CardCorner>{ menu }</CardCorner>
        </>
      ) }
    </li>
  );
}
