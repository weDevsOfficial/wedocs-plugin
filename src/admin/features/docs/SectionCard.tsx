/** A section on the board: the card itself, and the same card as something that can be dragged. */

import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Button } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { EllipsisVertical, GripVertical } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

import {
  ArticleCount,
  LastChange,
  LastEditor,
  SectionIcon,
  StatusDot,
} from './parts';
import { SectionMenu } from './SectionMenu';
import type { Move } from './SectionMenu';
import type { Doc, Section } from './types';

interface CardFaceProps {
  readonly section: Section;
  /** In the hand: tilted and light violet. */
  readonly lifted?: boolean;
  readonly onOpen?: () => void;
}

/**
 * What a card looks like. Without `onOpen` it is a picture of the card, with nothing to press.
 * @param root0
 * @param root0.section
 * @param root0.lifted
 * @param root0.onOpen
 */
export function CardFace( {
  section,
  lifted = false,
  onOpen,
}: CardFaceProps ): JSX.Element {
  const { articles, editor, id, modified, status, title } = section;

  return (
    <div
      className={ `relative rounded-xl p-4 pb-3.5 shadow-card ${
        lifted
          ? 'cursor-grabbing bg-lifted motion-safe:-rotate-[2.5deg] rtl:motion-safe:rotate-[2.5deg]'
          : 'bg-card'
      }` }
    >
      <div className="flex min-h-5 items-start gap-2.5 pe-16">
        <SectionIcon id={ id } className="size-5" />
        <h3 className="min-w-0 text-base font-semibold leading-5 [overflow-wrap:anywhere]">
          { onOpen ? (
            // The button's ::after covers the card, so the whole card opens it.
            <button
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
        { /* Published is what a section normally is; anything else is worth a mark. */ }
        { status === 'publish' ? null : (
          <span className="mt-1.25 flex">
            <StatusDot status={ status } />
          </span>
        ) }
      </div>
      { lifted ? (
        // The menu itself stays behind; the picture of the card is complete.
        <EllipsisVertical
          aria-hidden="true"
          className="absolute end-4 top-4.5 size-4"
        />
      ) : null }
      <p className="mt-3 text-[15px] leading-5.5 font-semibold">
        <ArticleCount
          count={ articles.length }
          className={ lifted ? '' : 'text-success' }
        />
      </p>
      <hr
        className={ `mt-4.5 mb-5.5 border-0 border-t ${
          lifted ? 'border-foreground/20' : ''
        }` }
      />
      <div className="min-h-5.5 text-[15px] leading-5.5">
        { articles.length ? (
          articles.slice( 0, 2 ).map( ( article ) => (
            <p key={ article.id } className="truncate">
              { article.title }
            </p>
          ) )
        ) : (
          <p className="text-muted-foreground">
            { __( 'No articles yet', 'wedocs' ) }
          </p>
        ) }
      </div>
      <div className="mt-3.5 flex min-h-6 items-center gap-3 text-[13px]">
        { editor ? <LastEditor editor={ editor } /> : null }
        <span
          className={ `ms-auto shrink-0 ${
            lifted ? 'text-foreground/75' : 'text-muted-foreground'
          }` }
        >
          <LastChange date={ modified } />
        </span>
      </div>
    </div>
  );
}

/**
 * Where a card was or will be: its size, drawn as dashes.
 * @param root0
 * @param root0.children
 * @param root0.label
 */
export function DashedPlace( {
  children,
  label,
}: {
  readonly children?: ReactNode;
  readonly label?: string;
} ): JSX.Element {
  return (
    <div className="relative">
      <div className="invisible">{ children }</div>
      <svg
        aria-hidden="true"
        className="absolute inset-0 size-full fill-none stroke-dashes stroke-2"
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
        <span className="absolute inset-0 flex items-center justify-center p-4 text-center text-2xl font-semibold text-muted-foreground">
          { label }
        </span>
      ) : null }
    </div>
  );
}

interface SectionCardProps {
  readonly section: Section;
  readonly doc: Doc;
  readonly docs: readonly Doc[];
  readonly onOpen: ( section: Section ) => void;
  readonly onMove?: Move;
  /** Written in the place it would land, once that is in another doc. */
  readonly landing?: string;
}

export function SectionCard( {
  section,
  doc,
  docs,
  onOpen,
  onMove,
  landing,
}: SectionCardProps ): JSX.Element {
  const {
    attributes,
    isDragging,
    listeners,
    setActivatorNodeRef,
    setNodeRef,
    transform,
    transition,
  } = useSortable( { id: section.id, disabled: ! onMove } );

  return (
    <li
      ref={ setNodeRef }
      style={ { transform: CSS.Translate.toString( transform ), transition } }
      className="group/card relative"
    >
      { isDragging ? (
        <DashedPlace label={ landing }>
          <CardFace section={ section } />
        </DashedPlace>
      ) : (
        <>
          { /* A mouse or a finger drags the card anywhere; the keyboard has the handle beside the menu. */ }
          <div
            { ...listeners }
            className={
              onMove ? 'cursor-grab touch-manipulation select-none' : ''
            }
          >
            <CardFace section={ section } onOpen={ () => onOpen( section ) } />
          </div>
          <div className="absolute end-2 top-2.5 flex text-muted-foreground">
            { onMove ? (
              <Button
                ref={ setActivatorNodeRef }
                { ...attributes }
                { ...listeners }
                variant="ghost"
                size="icon-sm"
                aria-label={ sprintf(
                  /* translators: %s: title of a section. */
                  __( 'Drag %s', 'wedocs' ),
                  section.title
                ) }
                className="cursor-grab opacity-0 group-hover/card:opacity-100 focus-visible:opacity-100"
              >
                <GripVertical aria-hidden="true" />
              </Button>
            ) : null }
            <SectionMenu
              section={ section }
              doc={ doc }
              docs={ docs }
              onMove={ onMove }
            />
          </div>
        </>
      ) }
    </li>
  );
}
