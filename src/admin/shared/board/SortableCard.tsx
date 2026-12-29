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

/** In the hand: tilted and light violet. */
const LIFTED = `${ HELD } motion-safe:-rotate-[2.5deg] rtl:motion-safe:rotate-[2.5deg]`;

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
  /** After the title, for example a status dot. */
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
      className={ `relative rounded-xl p-4 pb-3.5 shadow-card ${
        lifted ? LIFTED : 'bg-card'
      }` }
    >
      <div className="flex min-h-5 items-start gap-2.5 pe-16">
        { icon }
        <h3 className="min-w-0 text-base font-semibold leading-5 [overflow-wrap:anywhere]">
          { onOpen ? (
            // The button's ::after covers the card, so the whole card opens it.
            <button
              data-testid={ `wedocs-card-open-${ id }` }
              type="button"
              title={ title }
              onClick={ onOpen }
              className="text-start outline-none after:absolute after:inset-0 after:rounded-xl focus-visible:after:ring-2 focus-visible:after:ring-ring"
            >
              <span className="line-clamp-2">{ title }</span>
            </button>
          ) : (
            <span className="line-clamp-2">{ title }</span>
          ) }
        </h3>
        { mark ? <span className="mt-1.25 flex">{ mark }</span> : null }
      </div>
      { lifted ? (
        // The menu itself stays behind; the picture of the card is complete.
        <EllipsisVertical
          aria-hidden="true"
          className="absolute end-4 top-4.5 size-4"
        />
      ) : null }
      { children }
    </div>
  );
}

/**
 * Where a card was or will be: its size, drawn as dashes.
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
  /** A row of a list, which has less room. */
  readonly isRow?: boolean;
} ): JSX.Element {
  return (
    <div
      data-testid={ quiet ? 'wedocs-empty-place' : 'wedocs-dashed-place' }
      // As high as the card beside it, but not as a whole empty column.
      className={ `relative ${ quiet ? '' : 'h-full' }` }
    >
      <div className="invisible">{ children }</div>
      <svg
        aria-hidden="true"
        className={ `absolute inset-0 size-full stroke-2 ${
          quiet ? 'fill-none stroke-dashes' : 'fill-primary/5 stroke-primary'
        }` }
        strokeDasharray="9 7"
      >
        { /* Half a stroke in on every side, or the edge would cut it. */ }
        <rect
          x="1"
          y="1"
          rx="11"
          className="h-[calc(100%-2px)] w-[calc(100%-2px)]"
        />
      </svg>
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
          <div className="absolute end-2 top-2.5 flex text-muted-foreground">
            { movable ? (
              <DragHandle
                id={ card.id }
                title={ card.title }
                activatorRef={ setActivatorNodeRef }
                attributes={ attributes }
                listeners={ listeners }
              />
            ) : null }
            { menu }
          </div>
        </>
      ) }
    </li>
  );
}
