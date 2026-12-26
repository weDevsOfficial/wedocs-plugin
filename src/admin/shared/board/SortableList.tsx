/**
 * A list whose rows can be put in another order with the mouse, a finger or the
 * keyboard, and that looks and moves as a board does. A long one has pages, and
 * is still one list to its screen.
 */

import { DndContext, DragOverlay } from '@dnd-kit/core';
import {
  SortableContext,
  useSortable,
  verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Button } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { GripVertical } from 'lucide-react';
import { useState } from 'react';
import type { JSX, ReactNode } from 'react';

import { Pager, usePages } from '@/shared/components/Pager';

import { dropAnimation, passed, spoken, useDragSensors } from './drag';
import { DashedPlace } from './SortableCard';

interface Row {
  readonly id: number;
  readonly title: string;
}

interface SortableListProps< Item extends Row > {
  readonly items: readonly Item[];
  /** What the list is filtered by: another one starts at its first page. */
  readonly pageKey?: string;
  /**
   * All items in their new order, the one that moved and its new place.
   * Left out, the rows stay where they are.
   */
  readonly onSort?: (
    items: readonly Item[],
    item: Item,
    place: number
  ) => void;
  /** What a row holds. While it is dragged, the same is drawn as a picture of it. */
  readonly children: ( item: Item, index: number ) => ReactNode;
  /** Each row is a card of its own. The list then needs no card around it. */
  readonly spaced?: boolean;
  /** Under a row, for example what it opens. It does not drag the row. */
  readonly below?: ( item: Item ) => ReactNode;
  /** Name of a row for tests. Left out, it is that of a card. */
  readonly testId?: ( item: Item ) => string;
}

/**
 * The items with the one at `from` put at `to`.
 * @param items
 * @param from
 * @param to
 */
export function moved< Item >(
  items: readonly Item[],
  from: number,
  to: number
): readonly Item[] {
  const next = items.filter( ( _, index ) => index !== from );
  next.splice( to, 0, items[ from ]! );

  return next;
}

// As a card in the hand, but a row is much wider: with the tilt of a card it would hide its neighbours.
const LIFTED =
  'cursor-grabbing bg-lifted motion-safe:-rotate-1 rtl:motion-safe:rotate-1';

const ROW = 'flex items-start gap-1 py-3 ps-2 pe-3 md:pe-5';

// React 18 and 19 do not agree on the attribute.
const setInert = ( row: HTMLElement | null ): void => {
  if ( row ) {
    row.inert = true;
  }
};

// A row with nothing to press: in the hand, and for the size of its dashed place.
function Picture( {
  children,
}: {
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <div ref={ setInert } className={ ROW }>
      <span className="flex size-8 shrink-0 items-center justify-center text-muted-foreground">
        <GripVertical aria-hidden="true" className="size-4" />
      </span>
      { children }
    </div>
  );
}

function ListRow( {
  id,
  title,
  movable,
  spaced,
  below,
  testId,
  children,
}: Row & {
  readonly movable: boolean;
  readonly spaced: boolean;
  readonly below: ReactNode;
  readonly testId: string;
  readonly children: ReactNode;
} ): JSX.Element {
  const {
    attributes,
    isDragging,
    listeners,
    setActivatorNodeRef,
    setNodeRef,
    transform,
    transition,
  } = useSortable( { id, disabled: ! movable } );

  return (
    <li
      data-testid={ testId }
      ref={ setNodeRef }
      style={ { transform: CSS.Translate.toString( transform ), transition } }
      className={
        spaced
          ? 'rounded-xl bg-card shadow-card'
          : 'border-b border-border bg-card first:rounded-t-xl last:rounded-b-xl last:border-b-0'
      }
    >
      { isDragging ? (
        <DashedPlace>
          <Picture>{ children }</Picture>
        </DashedPlace>
      ) : (
        // A mouse or a finger drags the row anywhere; the keyboard has the handle.
        <div
          { ...listeners }
          className={ `${ ROW } ${
            movable ? 'cursor-grab touch-manipulation select-none' : ''
          }` }
        >
          { movable ? (
            <Button
              data-testid={ `wedocs-card-drag-${ id }` }
              type="button"
              ref={ setActivatorNodeRef }
              { ...attributes }
              { ...listeners }
              variant="ghost"
              size="icon-sm"
              aria-label={ sprintf(
                /* translators: %s: title of a row. */
                __( 'Drag %s', 'wedocs' ),
                title
              ) }
              className="shrink-0 cursor-grab text-muted-foreground"
            >
              <GripVertical aria-hidden="true" />
            </Button>
          ) : (
            <span className="w-2 shrink-0" />
          ) }
          { children }
        </div>
      ) }
      { isDragging ? null : below }
    </li>
  );
}

export function SortableList< Item extends Row >( {
  items,
  pageKey,
  onSort,
  children,
  spaced = false,
  below,
  testId = ( { id } ) => `wedocs-card-${ id }`,
}: SortableListProps< Item > ): JSX.Element {
  const pages = usePages( items, pageKey );
  const [ heldId, setHeldId ] = useState< number >();
  const sensors = useDragSensors();
  const placeOf = ( wanted: unknown ) =>
    items.findIndex( ( { id } ) => id === wanted );
  const held = heldId === undefined ? -1 : placeOf( heldId );

  return (
    <>
      <DndContext
        sensors={ sensors }
        collisionDetection={ passed }
        accessibility={ spoken( items ) }
        onDragStart={ ( { active } ) => setHeldId( Number( active.id ) ) }
        onDragCancel={ () => setHeldId( undefined ) }
        onDragEnd={ ( { active, over } ) => {
          const from = placeOf( active.id );
          const to = placeOf( over?.id );

          setHeldId( undefined );

          if ( from >= 0 && to >= 0 && to !== from ) {
            // The page is a part of the list: the places are those in all of it.
            onSort?.( moved( items, from, to ), items[ from ]!, to );
          }
        } }
      >
        <SortableContext
          items={ [ ...pages.rows ] }
          strategy={ verticalListSortingStrategy }
        >
          <ul className={ spaced ? 'flex flex-col gap-3' : undefined }>
            { pages.rows.map( ( item, index ) => (
              <ListRow
                key={ item.id }
                id={ item.id }
                title={ item.title }
                movable={ Boolean( onSort ) && items.length > 1 }
                spaced={ spaced }
                below={ below?.( item ) }
                testId={ testId( item ) }
              >
                { children( item, pages.start + index ) }
              </ListRow>
            ) ) }
          </ul>
        </SortableContext>
        <DragOverlay dropAnimation={ dropAnimation() }>
          { held >= 0 ? (
            // dnd-kit measures this element, and the tilted one is wider.
            <div>
              <div className={ `rounded-xl shadow-card ${ LIFTED }` }>
                <Picture>{ children( items[ held ]!, held ) }</Picture>
              </div>
            </div>
          ) : null }
        </DragOverlay>
      </DndContext>
      <Pager
        { ...pages }
        label={ __( 'Pages of the list', 'wedocs' ) }
        className={
          spaced ? 'pt-4' : 'border-t border-border px-4 py-3 md:px-5'
        }
      />
    </>
  );
}
