/**
 * The board: a column per doc, a card per section. A card is dragged with the
 * mouse, a finger (after a short press, so a swipe still scrolls) or the
 * keyboard, within its column or into another.
 *
 * plugin-ui's `Sortable` is a single list and keeps its own copy of dnd-kit to
 * itself, so a column that is a drop target of its own needs dnd-kit directly.
 */

import {
  DndContext,
  DragOverlay,
  KeyboardSensor,
  MouseSensor,
  TouchSensor,
  closestCorners,
  useDroppable,
  useSensor,
  useSensors,
} from '@dnd-kit/core';
import type {
  Announcements,
  CollisionDetection,
  DragEndEvent,
  DragOverEvent,
  DragStartEvent,
} from '@dnd-kit/core';
import {
  SortableContext,
  sortableKeyboardCoordinates,
  verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { Badge } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import type { JSX, ReactNode } from 'react';

import { articleCount, docIdOf, layoutOf, moveTo } from './model';
import type { Layout } from './model';
import { ArticleCount, StatusDot } from './parts';
import { CardFace, DashedPlace, SectionCard } from './SectionCard';
import type { Move } from './SectionMenu';
import type { Doc, Section } from './types';

interface DocsBoardProps {
  readonly docs: readonly Doc[];
  readonly onOpen: ( section: Section ) => void;
  /** Left out, the cards stay where they are. */
  readonly onMove?: Move;
  /** Text for screen readers while a card is in the hand. */
  readonly onAnnounce: ( message: string ) => void;
}

/** A drag in progress: the card, and where every card would be if it were dropped now. */
interface Drag {
  readonly id: number;
  /** The section or the doc under it. */
  readonly overId: number;
  readonly layout: Layout;
}

// The board announces in its own words, through `onAnnounce`.
const SILENT: Announcements = {
  onDragStart: () => undefined,
  onDragOver: () => undefined,
  onDragEnd: () => undefined,
  onDragCancel: () => undefined,
};

// The place nearest to the card, in the column the pointer is in: far below a
// short column the nearest card of all is one of its taller neighbour's.
// Between two columns, and for the keyboard, every place counts.
const closestInColumn: CollisionDetection = ( args ) => {
  const x = args.pointerCoordinates?.x;
  const column = args.droppableContainers.filter( ( { id } ) => {
    const rect = args.droppableRects.get( id );

    return x !== undefined && rect && rect.left <= x && x <= rect.right;
  } );

  return closestCorners( {
    ...args,
    droppableContainers: column.length ? column : args.droppableContainers,
  } );
};

function Column( {
  doc,
  empty,
  children,
}: {
  readonly doc: Doc;
  /** Without a card to aim at, the column itself is where one can land. */
  readonly empty: boolean;
  readonly children: ReactNode;
} ): JSX.Element {
  const count = articleCount( doc );
  const { setNodeRef } = useDroppable( { id: doc.id, disabled: ! empty } );

  return (
    <section
      ref={ setNodeRef }
      aria-label={ doc.title }
      className="flex w-[calc(100vw-2.5rem)] shrink-0 snap-center flex-col md:w-74.5"
    >
      <div className="sticky top-0 z-10 flex items-center gap-2 bg-background pt-5.5 pb-6">
        <StatusDot status={ doc.status } />
        <h2
          title={ doc.title }
          className="min-w-0 flex-1 truncate text-xl leading-7.5 font-medium"
        >
          { doc.title }
        </h2>
        <Badge variant="secondary" className="h-7.5 px-3.5 text-sm">
          <span aria-hidden="true">{ count }</span>
          <span className="sr-only">
            <ArticleCount count={ count } className="" />
          </span>
        </Badge>
      </div>
      { children }
    </section>
  );
}

export function DocsBoard( {
  docs,
  onOpen,
  onMove,
  onAnnounce,
}: DocsBoardProps ): JSX.Element {
  const [ drag, setDrag ] = useState< Drag | null >( null );
  const sensors = useSensors(
    // A few pixels first, so a click still opens the card.
    useSensor( MouseSensor, { activationConstraint: { distance: 6 } } ),
    useSensor( TouchSensor, {
      activationConstraint: { delay: 250, tolerance: 8 },
    } ),
    useSensor( KeyboardSensor, {
      coordinateGetter: sortableKeyboardCoordinates,
    } )
  );

  const home = layoutOf( docs );
  const layout = drag?.layout ?? home;
  const sections = new Map(
    docs.flatMap( ( doc ) =>
      doc.sections.map( ( section ) => [ section.id, section ] )
    )
  );
  const inHand = drag ? sections.get( drag.id ) : undefined;
  const homeDocId = drag ? docIdOf( home, drag.id ) : undefined;

  // Where the card in the hand would land: a doc and a place among its sections.
  function target( overId: number ): { docId: number; index: number } | null {
    const docId = docIdOf( layout, overId );
    const ids = docId === undefined ? undefined : layout[ docId ];

    if ( ! drag || docId === undefined || ! ids ) {
      return null;
    }

    // A column is only aimed at while it is empty.
    return { docId, index: overId === docId ? 0 : ids.indexOf( overId ) };
  }

  function start( { active }: DragStartEvent ): void {
    const id = Number( active.id );
    const docId = docIdOf( home, id );
    const ids = home[ docId ?? 0 ] ?? [];

    setDrag( { id, overId: id, layout: home } );
    onAnnounce(
      sprintf(
        /* translators: 1: title of a section, 2: its place in the list, 3: number of sections, 4: title of a doc. */
        __( 'Picked up %1$s. Position %2$d of %3$d in %4$s.', 'wedocs' ),
        sections.get( id )?.title ?? '',
        ids.indexOf( id ) + 1,
        ids.length,
        docs.find( ( doc ) => doc.id === docId )?.title ?? ''
      )
    );
  }

  function moveOver( { active, over: hit }: DragOverEvent ): void {
    const to = hit && target( Number( hit.id ) );

    // The first report is the card over its own place: "picked up" said that.
    if ( ! drag || ! hit || ! to || hit.id === drag.overId ) {
      return;
    }

    let { index } = to;
    let next = layout;

    // Within a column dnd-kit makes room itself; another column gets the card.
    if ( docIdOf( layout, drag.id ) !== to.docId ) {
      const top = active.rect.current.translated?.top ?? 0;

      if (
        Number( hit.id ) !== to.docId &&
        top > hit.rect.top + hit.rect.height / 2
      ) {
        index++;
      }

      next = moveTo( layout, drag.id, to.docId, index );
    }

    setDrag( { id: drag.id, overId: Number( hit.id ), layout: next } );

    onAnnounce(
      sprintf(
        /* translators: 1: title of a section, 2: its place in the list, 3: number of sections, 4: title of a doc. */
        __( '%1$s is over position %2$d of %3$d in %4$s.', 'wedocs' ),
        inHand?.title ?? '',
        index + 1,
        next[ to.docId ]?.length ?? 0,
        docs.find( ( doc ) => doc.id === to.docId )?.title ?? ''
      )
    );
  }

  function putBack(): void {
    setDrag( null );
    onAnnounce(
      sprintf(
        /* translators: %s: title of a section. */
        __( 'Move cancelled. %s is back in its place.', 'wedocs' ),
        inHand?.title ?? ''
      )
    );
  }

  function drop( { over: hit }: DragEndEvent ): void {
    const to = hit && target( Number( hit.id ) );

    if ( ! to || ! inHand ) {
      putBack();
      return;
    }

    setDrag( null );
    onMove?.( inHand, to.docId, to.index );
  }

  return (
    <DndContext
      sensors={ sensors }
      collisionDetection={ closestInColumn }
      onDragStart={ start }
      onDragOver={ moveOver }
      onDragEnd={ drop }
      onDragCancel={ putBack }
      accessibility={ {
        announcements: SILENT,
        screenReaderInstructions: {
          draggable: __(
            'Press Space to pick up the section, the arrow keys to move it, Space again to drop it and Escape to put it back.',
            'wedocs'
          ),
        },
      } }
    >
      <div
        // Snapping would fight the scroll that follows a dragged card.
        className={ `min-h-0 flex-1 overflow-auto scroll-px-5 ${
          drag ? '' : 'max-md:snap-x max-md:snap-mandatory'
        }` }
      >
        <div className="flex min-h-full w-max gap-4 px-5 pb-6 md:gap-10.5 md:px-7.5">
          { docs.map( ( doc ) => {
            const ids = layout[ doc.id ] ?? [];
            const cards = ids.map( ( id ) => {
              const section = sections.get( id );

              return section ? (
                <SectionCard
                  key={ id }
                  section={ section }
                  doc={ doc }
                  docs={ docs }
                  onOpen={ onOpen }
                  onMove={ onMove }
                  landing={
                    homeDocId === doc.id
                      ? undefined
                      : __( 'Drop here', 'wedocs' )
                  }
                />
              ) : null;
            } );

            // Moved out to another column, the card leaves its old place marked.
            if (
              inHand &&
              homeDocId === doc.id &&
              ! ids.includes( inHand.id )
            ) {
              cards.splice(
                doc.sections.indexOf( inHand ),
                0,
                <li key="old-place">
                  <DashedPlace>
                    <CardFace section={ inHand } />
                  </DashedPlace>
                </li>
              );
            }

            return (
              <Column key={ doc.id } doc={ doc } empty={ ids.length === 0 }>
                <SortableContext
                  items={ [ ...ids ] }
                  strategy={ verticalListSortingStrategy }
                >
                  { cards.length ? (
                    <ul className="flex flex-col gap-3">{ cards }</ul>
                  ) : (
                    <DashedPlace label={ __( 'No sections yet', 'wedocs' ) }>
                      <div className="h-48" />
                    </DashedPlace>
                  ) }
                </SortableContext>
              </Column>
            );
          } ) }
        </div>
      </div>
      <DragOverlay
        // The drop slides through the Web Animations API, which the
        // reduced-motion rule in app.css does not reach.
        dropAnimation={
          window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
            ? null
            : undefined
        }
      >
        { inHand ? (
          // dnd-kit measures this element. Measuring the tilted card itself
          // gives a wider box, and the arrow keys then stop in the same column.
          <div>
            <CardFace section={ inHand } lifted />
          </div>
        ) : null }
      </DragOverlay>
    </DndContext>
  );
}
