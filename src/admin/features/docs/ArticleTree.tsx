/** The articles of a section, each with the ones inside it, in an order the user can change. */

import { DndContext, DragOverlay } from '@dnd-kit/core';
import {
  SortableContext,
  useSortable,
  verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Badge, Button, DropdownMenuItem } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  ArrowDown,
  ArrowUp,
  ChevronDown,
  FileText,
  GripVertical,
  MessageCircle,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { JSX, ReactNode } from 'react';

import {
  dropAnimation,
  passed,
  spoken,
  useDragSensors,
} from '@/shared/board/drag';
import { slide } from '@/shared/board/slide';
import { DashedPlace, HELD, InHand } from '@/shared/board/SortableCard';
import { keepPanelOpen } from '@/shared/components/SidePanel';
import { STATUS_LABELS, StatusDot } from '@/shared/components/StatusDot';
import { day } from '@/shared/utils/dates';
import { count } from '@/shared/utils/numbers';

import { useEditing } from './editing';
import { EntryItems, TrashItem } from './EntryMenu';
import { DocBadges, DocMenu } from './extras';
import type { DocItem } from './extras';
import type { Article } from './types';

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

const TITLE = 'flex min-w-0 items-start gap-2.5 rounded-sm py-3 ps-0.5';

// The lines of the tree. The articles inside another start below its handle. Each
// has a bend to its own row, and all but the last a line on to the next.
const INSIDE = 'ms-2.5';
const LINES =
  'relative ps-2.5 sm:ps-5 before:absolute before:start-0 before:top-0 before:h-5.5 before:w-2 sm:before:w-4.5 before:rounded-es-lg before:border-s before:border-b before:border-input not-last:after:absolute not-last:after:inset-y-0 not-last:after:start-0 not-last:after:border-s not-last:after:border-input';

const GRIP = 'w-5 shrink-0 text-muted-foreground';

/**
 * Every article below this one, at any depth: the count of a section is made the same way.
 * @param id
 * @param articles
 */
function countInside( id: number, articles: readonly Article[] ): number {
  return articles
    .filter( ( { parent } ) => parent === id )
    .reduce( ( sum, one ) => sum + 1 + countInside( one.id, articles ), 0 );
}

/** Beside the title: how many articles are in it, which opens and closes them, and that it is not public. */
function Marks( {
  article: { id, status, title },
  inside,
  isOpen,
  onToggle,
  hasStatus,
}: {
  readonly article: Article;
  readonly inside: number;
  readonly isOpen: boolean;
  readonly onToggle: () => void;
  readonly hasStatus: boolean;
} ): JSX.Element {
  return (
    <span className="flex h-11 shrink-0 items-center gap-2">
      { inside ? (
        <Button
          data-testid={ `wedocs-docs-fold-${ id }` }
          variant="secondary"
          aria-expanded={ isOpen }
          aria-label={ sprintf(
            /* translators: 1: title of an article, 2: number of articles inside it. */
            __( 'Articles in %1$s: %2$s', 'wedocs' ),
            title,
            count( inside )
          ) }
          onClick={ onToggle }
          className="h-5.5 gap-0.5 rounded-full ps-2 pe-1 text-xs"
        >
          { count( inside ) }
          <ChevronDown
            aria-hidden="true"
            className={ `size-3.5 transition-transform ${
              isOpen ? '' : '-rotate-90 rtl:rotate-90'
            }` }
          />
        </Button>
      ) : null }
      { hasStatus && status !== 'publish' ? (
        <Badge variant="outline" className="h-5.5 px-2 text-xs font-normal">
          { STATUS_LABELS[ status ] }
        </Badge>
      ) : null }
    </span>
  );
}

function Name( {
  title,
  isParent,
}: {
  readonly title: string;
  readonly isParent: boolean;
} ): JSX.Element {
  return (
    <>
      <FileText
        aria-hidden="true"
        className={ `mt-0.75 size-4 shrink-0 ${
          isParent ? 'text-primary' : 'text-muted-foreground'
        }` }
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
  const inside = articles.filter( ( { parent } ) => parent === article.id );

  return (
    <>
      <div className="flex min-h-11 items-start pe-10">
        <GripVertical
          aria-hidden="true"
          className={ `h-11 py-3.5 ${ GRIP }` }
        />
        <span className={ TITLE }>
          <Name title={ article.title } isParent={ inside.length > 0 } />
        </span>
      </div>
      <div className={ INSIDE }>
        { inside.map( ( one ) => (
          <div key={ one.id } className={ LINES }>
            <Picture article={ one } articles={ articles } />
          </div>
        ) ) }
      </div>
    </>
  );
}

interface RowProps {
  readonly article: Article;
  readonly movable: boolean;
  readonly picture: JSX.Element;
  /** The article is in another one: lines lead to it. */
  readonly isInside: boolean;
  readonly isParent: boolean;
  /** Beside its title. */
  readonly marks: JSX.Element;
  /** What is known of it, and its menu. */
  readonly end: ReactNode;
  /** The articles inside it. */
  readonly children: ReactNode;
}

function Row( {
  article: { editUrl, id, title },
  movable,
  picture,
  isInside,
  isParent,
  marks,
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
      data-slide={ `article-${ id }` }
      ref={ setNodeRef }
      style={ { transform: CSS.Translate.toString( transform ), transition } }
      className={ isInside ? LINES : 'py-0.5' }
    >
      { isDragging ? (
        <DashedPlace isRow>{ picture }</DashedPlace>
      ) : (
        <>
          { /* A mouse or a finger drags the row anywhere; the keyboard has the handle. */ }
          <div
            data-testid={ `wedocs-docs-article-${ id }` }
            { ...listeners }
            className={ `group/row flex min-h-11 items-start rounded-md pe-1 hover:bg-accent/60 ${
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
                title={ __( 'Drag to reorder', 'wedocs' ) }
                className={ `mt-1.5 cursor-grab ${ GRIP }` }
              >
                <GripVertical aria-hidden="true" />
              </Button>
            ) : null }
            <a
              // Undefined: text without a link.
              href={ editUrl ?? undefined }
              // The browser would drag the link instead of the row.
              draggable={ false }
              className={ `${ TITLE } ${
                isParent ? 'font-medium' : ''
              } pe-2 outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-ring` }
            >
              <Name title={ title } isParent={ isParent } />
            </a>
            { marks }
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
  /** On which level inside the doc these are. The sections are the first. */
  readonly level?: number;
  /** On the page of a doc: wide rows, with what is known of each. */
  readonly rows?: boolean;
  /** Nothing moves: a search hides some of them, and a place between hidden ones cannot be shown. */
  readonly fixed?: boolean;
}

export function ArticleTree( {
  articles,
  inside,
  level = 2,
  rows: isRows = false,
  fixed = false,
}: ArticleTreeProps ): JSX.Element | null {
  const editing = useEditing();
  // The new order, until it is saved and the articles are loaded again.
  const [ order, setOrder ] = useState< readonly number[] >();
  const [ held, setHeld ] = useState< Article >();
  const [ folded, setFolded ] = useState< readonly number[] >( [] );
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

  return (
    <DndContext
      sensors={ sensors }
      collisionDetection={ passed }
      accessibility={ spoken( rows ) }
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
        <ul
          className={
            inside
              ? INSIDE
              : ( isRows && 'divide-y divide-border' ) || undefined
          }
        >
          { rows.map( ( article, place ) => {
            const {
              comments = 0,
              editUrl,
              id,
              modified,
              status,
              title,
            } = article;
            const item: DocItem = {
              id,
              title,
              type: 'article',
              editable: editUrl !== null,
            };

            const below = countInside( id, articles );
            const isOpen = ! folded.includes( id );

            return (
              <Row
                key={ id }
                isInside={ Boolean( inside ) }
                isParent={ below > 0 }
                article={ article }
                movable={
                  Boolean( editing ) &&
                  editUrl !== null &&
                  rows.length > 1 &&
                  ! fixed
                }
                picture={
                  <Picture article={ article } articles={ articles } />
                }
                marks={
                  <Marks
                    article={ article }
                    inside={ below }
                    isOpen={ isOpen }
                    onToggle={ () =>
                      setFolded(
                        isOpen
                          ? [ ...folded, id ]
                          : folded.filter( ( one ) => one !== id )
                      )
                    }
                    hasStatus={ isRows }
                  />
                }
                end={
                  <span className="ms-auto flex min-h-11 shrink-0 items-center gap-1.5">
                    { /* First: not every article has them, and the columns after it line up. */ }
                    <DocBadges item={ item } />
                    { isRows ? (
                      <span className="hidden w-14 sm:block">
                        <Comments total={ comments } />
                      </span>
                    ) : null }
                    { ! isRows && comments ? (
                      <Comments total={ comments } />
                    ) : null }
                    { isRows || status === 'publish' ? null : (
                      <StatusDot status={ status } />
                    ) }
                    { isRows ? (
                      // Its room stays without a date, or the row would not line up.
                      <span className="hidden w-48 pe-4 text-end text-[13px] text-muted-foreground lg:block">
                        { modified ? (
                          <time dateTime={ modified }>
                            { sprintf(
                              /* translators: %s: date. */
                              __( 'Updated on %s', 'wedocs' ),
                              day( modified )
                            ) }
                          </time>
                        ) : null }
                      </span>
                    ) : null }
                    <DocMenu
                      item={ item }
                      after={
                        editing && (
                          <TrashItem type="article" entry={ article } />
                        )
                      }
                    >
                      <EntryItems
                        type="article"
                        entry={ article }
                        level={ level }
                      />
                      { editing && editUrl && ! fixed ? (
                        <>
                          <DropdownMenuItem
                            data-testid="wedocs-action-move-up"
                            disabled={ place === 0 }
                            onClick={ () =>
                              slide( () => move( place, place - 1 ) )
                            }
                          >
                            <ArrowUp aria-hidden="true" />
                            { __( 'Move up', 'wedocs' ) }
                          </DropdownMenuItem>
                          <DropdownMenuItem
                            data-testid="wedocs-action-move-down"
                            disabled={ place === rows.length - 1 }
                            onClick={ () =>
                              slide( () => move( place, place + 1 ) )
                            }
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
                { isOpen ? (
                  <ArticleTree
                    articles={ articles }
                    inside={ article }
                    level={ level + 1 }
                    rows={ isRows }
                    fixed={ fixed }
                  />
                ) : null }
              </Row>
            );
          } ) }
        </ul>
      </SortableContext>
      <DragOverlay dropAnimation={ dropAnimation() }>
        { held ? (
          <InHand>
            <div className={ `rounded-xl shadow-card ${ HELD }` }>
              <Picture article={ held } articles={ articles } />
            </div>
          </InHand>
        ) : null }
      </DragOverlay>
    </DndContext>
  );
}
