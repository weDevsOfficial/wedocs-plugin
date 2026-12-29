/** The docs as cards: what is in each, who wrote it, and the way into it. */

import { DndContext, DragOverlay, closestCenter } from '@dnd-kit/core';
import {
  SortableContext,
  rectSortingStrategy,
  useSortable,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import {
  Avatar,
  AvatarFallback,
  AvatarImage,
  Button,
  Card,
} from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { FileText, Folder, Move as MoveIcon, Plus } from 'lucide-react';
import { useState } from 'react';
import type { JSX, ReactNode } from 'react';
import { Link } from 'react-router-dom';

import {
  dropAnimation,
  spoken,
  useDragSensors,
  withinReach,
} from '@/shared/board/drag';
import { DashedPlace, HELD, InHand } from '@/shared/board/SortableCard';
import { moved } from '@/shared/board/SortableList';
import { PageBody } from '@/shared/components/PageBody';
import { StatusDot } from '@/shared/components/StatusDot';
import { useBoot } from '@/shared/hooks/useBoot';
import { count } from '@/shared/utils/numbers';

import { useEditing } from './editing';
import { EntryItems, TrashItem, useCanAdd } from './EntryMenu';
import { DocBadges, DocMenu, docItem } from './extras';
import { articleCount, orderAmongAll } from './model';
import type { DocColumn } from './model';
import { EntryIcon, VendorMark } from './parts';
import type { Section } from './types';

const SHOWN_PEOPLE = 5;

const nearest = withinReach( closestCenter );

// Who changed its sections last, each once.
function editorsOf( { sections }: DocColumn ) {
  const people = new Map< string, NonNullable< Section[ 'editor' ] > >();

  sections.forEach(
    ( { editor } ) => editor && people.set( editor.name, editor )
  );

  return [ ...people.values() ];
}

function People( { doc }: { readonly doc: DocColumn } ): JSX.Element {
  const people = editorsOf( doc );

  return (
    <span className="flex min-h-7 items-center">
      { people.slice( 0, SHOWN_PEOPLE ).map( ( { avatarUrl, name } ) => (
        <span key={ name } title={ name } className="-me-1.5 flex">
          <Avatar size={ 28 }>
            <AvatarImage src={ avatarUrl } alt={ name } />
            <AvatarFallback className="bg-secondary font-semibold text-secondary-foreground">
              { [ ...name ][ 0 ]?.toLocaleUpperCase() }
            </AvatarFallback>
          </Avatar>
        </span>
      ) ) }
      { people.length > SHOWN_PEOPLE ? (
        <span className="ms-3 text-[13px] text-muted-foreground">
          { `+${ count( people.length - SHOWN_PEOPLE ) }` }
        </span>
      ) : null }
    </span>
  );
}

// What is in a doc. A click anywhere on that part of the card opens it, as on its title.
function Contents( {
  doc: { id },
  live,
  children,
}: {
  readonly doc: DocColumn;
  readonly live: boolean;
  readonly children: ReactNode;
} ): JSX.Element {
  const looks = 'flex flex-col gap-3';

  return live ? (
    <Link
      to={ `/docs/${ id }` }
      data-testid={ `wedocs-doc-contents-${ id }` }
      className={ `${ looks } rounded-sm outline-none after:absolute after:inset-0 hover:text-primary focus-visible:ring-2 focus-visible:ring-ring` }
    >
      { children }
    </Link>
  ) : (
    <div className={ looks }>{ children }</div>
  );
}

function Face( {
  doc,
  handle,
  live = false,
}: {
  readonly doc: DocColumn;
  readonly handle?: ReactNode;
  /** The card itself, and not the picture of it in the hand. */
  readonly live?: boolean;
} ): JSX.Element {
  const editing = useEditing();
  const canAdd = useCanAdd( doc );
  const { isPro } = useBoot();
  const articles = articleCount( doc );
  const item = docItem( doc );

  return (
    <>
      <div className="flex h-18 items-center gap-2.5 ps-6 pe-4">
        { doc.status === 'publish' ? null : (
          <StatusDot status={ doc.status } />
        ) }
        <VendorMark doc={ doc } />
        <EntryIcon name={ doc.icon } className="size-5 text-primary" />
        <h2 className="min-w-0 flex-1 truncate text-lg leading-7 font-medium">
          { live ? (
            <Link
              to={ `/docs/${ doc.id }` }
              title={ doc.title }
              data-testid={ `wedocs-doc-open-${ doc.id }` }
              className="rounded-sm outline-none hover:underline! focus-visible:ring-2 focus-visible:ring-ring"
            >
              { doc.title }
            </Link>
          ) : (
            doc.title
          ) }
        </h2>
        { handle }
        { live ? (
          <DocMenu
            item={ item }
            after={ editing && <TrashItem type="doc" entry={ doc } /> }
          >
            <EntryItems type="doc" entry={ doc } />
          </DocMenu>
        ) : null }
      </div>
      <div className="relative flex min-h-36 flex-col items-start gap-3 px-9 pt-1.5 pb-7 text-sm">
        <Contents doc={ doc } live={ live }>
          { doc.editUrl === null && ! doc.sections.length ? (
            <span className="text-muted-foreground">
              { __( 'Nothing for you to edit here', 'wedocs' ) }
            </span>
          ) : (
            <>
              <span className="flex items-center gap-3">
                <Folder
                  aria-hidden="true"
                  className="size-5 stroke-[1.75] text-muted-foreground"
                />
                { sprintf(
                  /* translators: %s: number of sections. */
                  _n(
                    '%s Section',
                    '%s Sections',
                    doc.sections.length,
                    'wedocs'
                  ),
                  count( doc.sections.length )
                ) }
              </span>
              <span className="flex items-center gap-3">
                <FileText
                  aria-hidden="true"
                  className="size-5 stroke-[1.75] text-muted-foreground"
                />
                { sprintf(
                  /* translators: %s: number of articles. */
                  _n( '%s Article', '%s Articles', articles, 'wedocs' ),
                  count( articles )
                ) }
              </span>
            </>
          ) }
        </Contents>
        <div className="pointer-events-none relative mt-auto flex min-h-7 w-full items-center gap-2 *:pointer-events-auto">
          { /* weDocs Pro shows everybody who wrote the doc, among its own marks. */ }
          { isPro ? null : <People doc={ doc } /> }
          <DocBadges item={ item } />
        </div>
      </div>
      <div className="flex min-h-17.5 items-center justify-end border-t border-border px-6 py-4">
        { canAdd ? (
          <Button
            data-testid={ `wedocs-docs-add-${ doc.id }` }
            onClick={ () => editing?.create( 'section', doc.id ) }
            aria-label={ sprintf(
              /* translators: %s: title of a doc. */
              __( 'Add section to %s', 'wedocs' ),
              doc.title
            ) }
            className="h-9.5 px-4 font-normal"
          >
            <Plus aria-hidden="true" />
            { __( 'Add', 'wedocs' ) }
          </Button>
        ) : null }
      </div>
    </>
  );
}

const CARD = 'h-full gap-0 py-0 shadow-card ring-0';

function GridCard( {
  doc,
  movable,
}: {
  readonly doc: DocColumn;
  readonly movable: boolean;
} ): JSX.Element {
  const {
    attributes,
    isDragging,
    listeners,
    setActivatorNodeRef,
    setNodeRef,
    transform,
    transition,
  } = useSortable( { id: doc.id, disabled: ! movable } );

  return (
    <li
      ref={ setNodeRef }
      data-testid={ `wedocs-column-${ doc.id }` }
      style={ { transform: CSS.Translate.toString( transform ), transition } }
    >
      { isDragging ? (
        <DashedPlace>
          <Card className={ CARD }>
            <Face doc={ doc } />
          </Card>
        </DashedPlace>
      ) : (
        <Card className={ CARD }>
          <Face
            live
            doc={ doc }
            handle={
              movable ? (
                <Button
                  data-testid={ `wedocs-doc-drag-${ doc.id }` }
                  ref={ setActivatorNodeRef }
                  { ...attributes }
                  { ...listeners }
                  variant="ghost"
                  size="icon-sm"
                  aria-label={ sprintf(
                    /* translators: %s: title of a doc. */
                    __( 'Drag %s', 'wedocs' ),
                    doc.title
                  ) }
                  className="cursor-grab touch-manipulation text-muted-foreground"
                >
                  <MoveIcon aria-hidden="true" />
                </Button>
              ) : null
            }
          />
        </Card>
      ) }
    </li>
  );
}

export function DocsGrid( {
  docs,
  all,
  sortable,
}: {
  /** The docs of this page. */
  readonly docs: readonly DocColumn[];
  /** Every doc of the site in its order: a new order is saved for all of them, as the server counts from the first. */
  readonly all: readonly number[];
  /** Whether they are in the order of the site, and none is hidden. */
  readonly sortable: boolean;
} ): JSX.Element {
  const editing = useEditing();
  // The new order, until it is saved and the docs are loaded again.
  const [ order, setOrder ] = useState< readonly number[] >();
  const [ heldId, setHeldId ] = useState< number >();
  const sensors = useDragSensors();
  const rows = order
    ? [ ...docs ].sort(
        ( a, b ) => order.indexOf( a.id ) - order.indexOf( b.id )
      )
    : docs;
  const placeOf = ( wanted: unknown ) =>
    rows.findIndex( ( { id } ) => id === wanted );
  const held = rows.find( ( { id } ) => id === heldId );

  return (
    <PageBody>
      <DndContext
        sensors={ sensors }
        // Rows and columns: `passed` looks only up and down.
        collisionDetection={ nearest }
        accessibility={ spoken( rows ) }
        onDragStart={ ( { active } ) => setHeldId( Number( active.id ) ) }
        onDragCancel={ () => setHeldId( undefined ) }
        onDragEnd={ ( { active, over } ) => {
          const from = placeOf( active.id );
          const to = placeOf( over?.id );

          setHeldId( undefined );

          if ( from >= 0 && to >= 0 && to !== from ) {
            const next = moved( rows, from, to ).map( ( { id } ) => id );

            // The docs of this page keep their places among all, in the new order.
            const whole = orderAmongAll( all, next );

            setOrder( next );
            void editing?.order( whole ).then( () => setOrder( undefined ) );
          }
        } }
      >
        <SortableContext items={ [ ...rows ] } strategy={ rectSortingStrategy }>
          <ul className="grid grid-cols-1 gap-7 sm:grid-cols-2 xl:grid-cols-3 min-[1900px]:grid-cols-4">
            { rows.map( ( doc ) => (
              <GridCard
                key={ doc.id }
                doc={ doc }
                movable={
                  sortable &&
                  Boolean( editing ) &&
                  doc.editUrl !== null &&
                  rows.length > 1
                }
              />
            ) ) }
          </ul>
        </SortableContext>
        <DragOverlay dropAnimation={ dropAnimation() }>
          { held ? (
            <InHand>
              <Card className={ `${ CARD } ${ HELD }` }>
                <Face doc={ held } />
              </Card>
            </InHand>
          ) : null }
        </DragOverlay>
      </DndContext>
    </PageBody>
  );
}
