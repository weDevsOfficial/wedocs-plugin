/** The articles of a section, each with the ones inside it, in an order the user can change. */

import { DndContext, DragOverlay } from '@dnd-kit/core';
import type { CollisionDetection, DndContextProps } from '@dnd-kit/core';
import {
  SortableContext,
  useSortable,
  verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Button, DropdownMenuItem } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  ArrowDown,
  ArrowUp,
  FileText,
  GripVertical,
  MessageCircle,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { JSX, ReactNode } from 'react';

import { dropAnimation, useDragSensors } from '@/shared/board/drag';
import { DashedPlace, LIFTED } from '@/shared/board/SortableCard';
import { keepPanelOpen } from '@/shared/components/SidePanel';
import { StatusDot } from '@/shared/components/StatusDot';
import { count } from '@/shared/utils/numbers';

import { EntryItems, TrashItem, useEditing } from './editing';
import { DocBadges, DocMenu } from './extras';
import type { DocItem } from './extras';
import type { Article } from './types';

// The furthest row whose middle the edge of the dragged one has passed. An
// article with others in it is much taller than its neighbour, and their
// centres never come near each other.
const passed: CollisionDetection = ( {
  active,
  collisionRect,
  droppableContainers,
  droppableRects,
} ) => {
  const from = droppableRects.get( active.id )?.top ?? collisionRect.top;
  const over = droppableContainers.flatMap( ( { id } ) => {
    const { top = from, height = 0 } = droppableRects.get( id ) ?? {};
    const middle = top + height / 2;
    const isPassed =
      top > from ? collisionRect.bottom > middle : collisionRect.top < middle;

    return id !== active.id && isPassed
      ? [ { id, data: { value: Math.abs( top - from ) } } ]
      : [];
  } );

  return over.length
    ? over.sort( ( a, b ) => b.data.value - a.data.value )
    : [ { id: active.id } ];
};

function Comments( { total }: { readonly total: number } ): JSX.Element {
  return (
    <span className="flex items-center gap-1 text-[13px] text-muted-foreground">
      <MessageCircle aria-hidden="true" className="size-3.5" />
      <span aria-hidden="true">{ count( total ) }</span>
      <span className="sr-only">
        { sprintf(
          /* translators: %s: number of comments. */
          _n( '%s comment', '%s comments', total, 'wedocs' ),
          count( total )
        ) }
      </span>
    </span>
  );
}

const TITLE = 'flex min-w-0 flex-1 items-start gap-2.5 rounded-sm py-2.5 ps-1';

function Name( { title }: { readonly title: string } ): JSX.Element {
  return (
    <>
      <FileText
        aria-hidden="true"
        className="mt-0.75 size-4 shrink-0 text-muted-foreground"
      />
      <span className="min-w-0 [overflow-wrap:anywhere]">{ title }</span>
    </>
  );
}

// An article with everything in it and nothing to press: in the hand, and for the size of its dashed place.
function Picture( {
  article,
  articles,
}: {
  readonly article: Article;
  readonly articles: readonly Article[];
} ): JSX.Element {
  return (
    <>
      <div className="flex items-start pe-10">
        <span className="flex h-10.5 w-5 shrink-0 items-center text-muted-foreground">
          <GripVertical aria-hidden="true" className="size-4" />
        </span>
        <span className={ TITLE }>
          <Name title={ article.title } />
        </span>
      </div>
      <div className="ps-5">
        { articles
          .filter( ( { parent } ) => parent === article.id )
          .map( ( one ) => (
            <Picture key={ one.id } article={ one } articles={ articles } />
          ) ) }
      </div>
    </>
  );
}

interface RowProps {
  readonly article: Article;
  readonly movable: boolean;
  readonly picture: JSX.Element;
  /** Its marks and its menu. */
  readonly end: ReactNode;
  /** The articles inside it. */
  readonly children: ReactNode;
}

function Row( {
  article: { editUrl, id, title },
  movable,
  picture,
  end,
  children,
}: RowProps ): JSX.Element {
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
      ref={ setNodeRef }
      style={ { transform: CSS.Translate.toString( transform ), transition } }
    >
      { isDragging ? (
        <DashedPlace>{ picture }</DashedPlace>
      ) : (
        <>
          { /* A mouse or a finger drags the row anywhere; the keyboard has the handle. */ }
          <div
            data-testid={ `wedocs-docs-article-${ id }` }
            { ...listeners }
            className={ `group/row flex items-start rounded-sm pe-1 hover:bg-card ${
              movable ? 'cursor-grab touch-manipulation select-none' : ''
            }` }
          >
            { movable ? (
              <Button
                data-testid={ `wedocs-docs-article-drag-${ id }` }
                ref={ setActivatorNodeRef }
                { ...attributes }
                { ...listeners }
                variant="ghost"
                size="icon-sm"
                aria-label={ sprintf(
                  /* translators: %s: title of an article. */
                  __( 'Drag %s', 'wedocs' ),
                  title
                ) }
                className="mt-1 w-5 shrink-0 cursor-grab text-muted-foreground opacity-0 group-hover/row:opacity-100 focus-visible:opacity-100"
              >
                <GripVertical aria-hidden="true" />
              </Button>
            ) : (
              <span className="w-5 shrink-0" />
            ) }
            <a
              // Undefined: text without a link.
              href={ editUrl ?? undefined }
              // The browser would drag the link instead of the row.
              draggable={ false }
              className={ `${ TITLE } pe-2 outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-ring` }
            >
              <Name title={ title } />
            </a>
            { end }
          </div>
          { children }
        </>
      ) }
    </li>
  );
}

interface ArticleTreeProps {
  /** Every article of the section, in reading order. */
  readonly articles: readonly Article[];
  /** Left out, those right below the section. */
  readonly inside?: Article;
}

export function ArticleTree( {
  articles,
  inside,
}: ArticleTreeProps ): JSX.Element | null {
  const editing = useEditing();
  // The new order, until it is saved and the articles are loaded again.
  const [ order, setOrder ] = useState< readonly number[] >();
  const [ held, setHeld ] = useState< Article >();
  const sensors = useDragSensors();

  // Escape puts the row back. The panel around it must not close with the same key.
  useEffect( () => {
    if ( ! held ) {
      return undefined;
    }

    document.addEventListener( 'keydown', keepPanelOpen, true );

    return () => document.removeEventListener( 'keydown', keepPanelOpen, true );
  }, [ held ] );

  const ids = new Set( articles.map( ( { id } ) => id ) );
  const own = articles.filter( ( { parent = 0 } ) =>
    inside ? parent === inside.id : ! ids.has( parent )
  );
  const rows = order
    ? [ ...own ].sort(
        ( a, b ) => order.indexOf( a.id ) - order.indexOf( b.id )
      )
    : own;

  if ( ! rows.length ) {
    return null;
  }

  const move = ( from: number, to: number ) => {
    const next = rows.map( ( { id } ) => id );
    next.splice( to, 0, ...next.splice( from, 1 ) );
    setOrder( next );
    void editing?.order( next ).then( () => setOrder( undefined ) );
  };

  const at = ( id: unknown, over: unknown ) =>
    [
      rows.find( ( row ) => row.id === id )?.title ?? '',
      rows.findIndex( ( row ) => row.id === over ) + 1,
      rows.length,
    ] as const;
  const cancelled = __( 'Move cancelled.', 'wedocs' );
  const accessibility: DndContextProps[ 'accessibility' ] = {
    announcements: {
      onDragStart: ( { active } ) =>
        sprintf(
          /* translators: 1: title of an article, 2: its place in the list, 3: number of articles. */
          __( 'Picked up %1$s. Position %2$d of %3$d.', 'wedocs' ),
          ...at( active.id, active.id )
        ),
      onDragOver: ( { active, over } ) =>
        over
          ? sprintf(
              /* translators: 1: title of an article, 2: its place in the list, 3: number of articles. */
              __( '%1$s is over position %2$d of %3$d.', 'wedocs' ),
              ...at( active.id, over.id )
            )
          : undefined,
      onDragEnd: ( { active, over } ) =>
        over
          ? sprintf(
              /* translators: 1: title of an article, 2: its place in the list, 3: number of articles. */
              __( '%1$s was moved to position %2$d of %3$d.', 'wedocs' ),
              ...at( active.id, over.id )
            )
          : cancelled,
      onDragCancel: () => cancelled,
    },
    screenReaderInstructions: {
      draggable: __(
        'Press Space to pick up the article, the arrow keys to move it, Space again to drop it and Escape to put it back.',
        'wedocs'
      ),
    },
  };

  return (
    <DndContext
      sensors={ sensors }
      collisionDetection={ passed }
      accessibility={ accessibility }
      onDragStart={ ( { active } ) =>
        setHeld( rows.find( ( { id } ) => id === active.id ) )
      }
      onDragCancel={ () => setHeld( undefined ) }
      onDragEnd={ ( { active, over } ) => {
        const from = rows.findIndex( ( { id } ) => id === active.id );
        const to = rows.findIndex( ( { id } ) => id === over?.id );

        setHeld( undefined );

        if ( to >= 0 && to !== from ) {
          move( from, to );
        }
      } }
    >
      <SortableContext
        items={ [ ...rows ] }
        strategy={ verticalListSortingStrategy }
      >
        <ul className={ inside ? 'ps-5' : undefined }>
          { rows.map( ( article, place ) => {
            const { comments, editUrl, id, status, title } = article;
            const item: DocItem = {
              id,
              title,
              type: 'article',
              editable: editUrl !== null,
            };

            return (
              <Row
                key={ id }
                article={ article }
                movable={
                  Boolean( editing ) && editUrl !== null && rows.length > 1
                }
                picture={
                  <Picture article={ article } articles={ articles } />
                }
                end={
                  <span className="flex min-h-10.5 shrink-0 items-center gap-1.5">
                    { comments ? <Comments total={ comments } /> : null }
                    { status === 'publish' ? null : (
                      <StatusDot status={ status } />
                    ) }
                    <DocBadges item={ item } />
                    <DocMenu
                      item={ item }
                      after={
                        editing && (
                          <TrashItem type="article" entry={ article } />
                        )
                      }
                    >
                      <EntryItems type="article" entry={ article } />
                      { editing && editUrl ? (
                        <>
                          <DropdownMenuItem
                            data-testid="wedocs-action-move-up"
                            disabled={ place === 0 }
                            onClick={ () => move( place, place - 1 ) }
                          >
                            <ArrowUp aria-hidden="true" />
                            { __( 'Move up', 'wedocs' ) }
                          </DropdownMenuItem>
                          <DropdownMenuItem
                            data-testid="wedocs-action-move-down"
                            disabled={ place === rows.length - 1 }
                            onClick={ () => move( place, place + 1 ) }
                          >
                            <ArrowDown aria-hidden="true" />
                            { __( 'Move down', 'wedocs' ) }
                          </DropdownMenuItem>
                        </>
                      ) : null }
                    </DocMenu>
                  </span>
                }
              >
                <ArticleTree articles={ articles } inside={ article } />
              </Row>
            );
          } ) }
        </ul>
      </SortableContext>
      <DragOverlay dropAnimation={ dropAnimation() }>
        { held ? (
          // dnd-kit measures this element, and the tilted one is wider.
          <div>
            <div className={ `rounded-xl shadow-card ${ LIFTED }` }>
              <Picture article={ held } articles={ articles } />
            </div>
          </div>
        ) : null }
      </DragOverlay>
    </DndContext>
  );
}
