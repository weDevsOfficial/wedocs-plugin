/** The articles of a section, each with the ones inside it, in an order the user can change. */

import type { CollisionDetection } from '@dnd-kit/core';
import {
  Button,
  DropdownMenuItem,
  Sortable,
  SortableDragHandle,
  SortableItem,
} from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  ArrowDown,
  ArrowUp,
  FileText,
  GripVertical,
  MessageCircle,
} from 'lucide-react';
import { useState } from 'react';
import type { ComponentProps, JSX } from 'react';

import { StatusDot } from '@/shared/components/StatusDot';
import { count } from '@/shared/utils/numbers';

import { EntryItems, TrashItem, useEditing } from './editing';
import { DocBadges, DocMenu } from './extras';
import type { DocItem } from './extras';
import type { Article } from './types';

type Announcements = NonNullable<
  ComponentProps< typeof Sortable >[ 'accessibility' ]
>;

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

  const save = ( next: readonly number[] ) => {
    setOrder( next );
    void editing?.order( next ).then( () => setOrder( undefined ) );
  };
  const swap = ( place: number, by: -1 | 1 ) => {
    const next = rows.map( ( { id } ) => id );
    next.splice( place + by, 0, ...next.splice( place, 1 ) );
    save( next );
  };

  const at = ( id: unknown, over: unknown ) =>
    [
      rows.find( ( row ) => row.id === id )?.title ?? '',
      rows.findIndex( ( row ) => row.id === over ) + 1,
      rows.length,
    ] as const;
  const cancelled = __( 'Move cancelled.', 'wedocs' );
  const accessibility: Announcements = {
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
    <Sortable
      items={ [ ...rows ] }
      onValueChange={ ( next ) => save( next.map( ( { id } ) => id ) ) }
      collisionDetection={ passed }
      accessibility={ accessibility }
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
          const movable =
            Boolean( editing ) && editUrl !== null && rows.length > 1;

          return (
            <SortableItem
              key={ id }
              id={ id }
              useHandle
              disabled={ ! movable }
              render={ <li /> }
            >
              <div
                data-testid={ `wedocs-docs-article-${ id }` }
                className="flex items-start rounded-sm pe-1 hover:bg-card"
              >
                { movable ? (
                  <SortableDragHandle
                    data-testid={ `wedocs-docs-article-drag-${ id }` }
                    render={ <Button variant="ghost" size="icon-sm" /> }
                    aria-label={ sprintf(
                      /* translators: %s: title of an article. */
                      __( 'Drag %s', 'wedocs' ),
                      title
                    ) }
                    // A finger on it drags the row and does not scroll the panel.
                    className="mt-1 w-5 shrink-0 touch-none text-muted-foreground"
                  >
                    <GripVertical aria-hidden="true" />
                  </SortableDragHandle>
                ) : (
                  <span className="w-5 shrink-0" />
                ) }
                <a
                  // Undefined: text without a link.
                  href={ editUrl ?? undefined }
                  className="flex min-w-0 flex-1 items-start gap-2.5 rounded-sm py-2.5 ps-1 pe-2 outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-ring"
                >
                  <FileText
                    aria-hidden="true"
                    className="mt-0.75 size-4 shrink-0 text-muted-foreground"
                  />
                  <span className="min-w-0 [overflow-wrap:anywhere]">
                    { title }
                  </span>
                </a>
                <span className="flex min-h-10.5 shrink-0 items-center gap-1.5">
                  { comments ? <Comments total={ comments } /> : null }
                  { status === 'publish' ? null : (
                    <StatusDot status={ status } />
                  ) }
                  <DocBadges item={ item } />
                  <DocMenu
                    item={ item }
                    after={
                      editing && <TrashItem type="article" entry={ article } />
                    }
                  >
                    <EntryItems type="article" entry={ article } />
                    { editing && editUrl ? (
                      <>
                        <DropdownMenuItem
                          data-testid="wedocs-action-move-up"
                          disabled={ place === 0 }
                          onClick={ () => swap( place, -1 ) }
                        >
                          <ArrowUp aria-hidden="true" />
                          { __( 'Move up', 'wedocs' ) }
                        </DropdownMenuItem>
                        <DropdownMenuItem
                          data-testid="wedocs-action-move-down"
                          disabled={ place === rows.length - 1 }
                          onClick={ () => swap( place, 1 ) }
                        >
                          <ArrowDown aria-hidden="true" />
                          { __( 'Move down', 'wedocs' ) }
                        </DropdownMenuItem>
                      </>
                    ) : null }
                  </DocMenu>
                </span>
              </div>
              <ArticleTree articles={ articles } inside={ article } />
            </SortableItem>
          );
        } ) }
      </ul>
    </Sortable>
  );
}
