/** The FAQ as rows: one for each group, which opens to its questions. */

import { Badge, Button, Switch } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ChevronDown, CircleHelp, Copy, SquarePen, Trash2 } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { JSX, ReactNode } from 'react';

import type { Move } from '@/shared/board/layout';
import { SortableList } from '@/shared/board/SortableList';
import { LastChange } from '@/shared/components/LastChange';
import { PageBody } from '@/shared/components/PageBody';
import { StatusDot } from '@/shared/components/StatusDot';

import type { Group, GroupColumn, Question, QuestionCard } from './model';

interface FaqListProps {
  readonly columns: readonly GroupColumn[];
  readonly menu: ( card: QuestionCard, column: GroupColumn ) => ReactNode;
  readonly emptyLabel: string;
  /** With a search every group is open: what it found is to be seen. */
  readonly searching: boolean;
  readonly onOpen: ( question: Question, column: GroupColumn ) => void;
  readonly onAdd: ( group: Group ) => void;
  readonly onEdit: ( group: Group ) => void;
  readonly onDuplicate: ( group: Group ) => void;
  readonly onDelete: ( group: Group ) => void;
  readonly onSetActive: ( id: number, active: boolean ) => void;
  /** The IDs of these groups in their new order. Left out, they stay where they are. */
  readonly onSort?: ( ids: readonly number[] ) => void;
  /** Left out, the questions stay where they are. */
  readonly onMove?: Move< QuestionCard >;
}

function Action( {
  id,
  icon: Icon,
  label,
  onClick,
}: {
  readonly id: string;
  readonly icon: LucideIcon;
  readonly label: string;
  readonly onClick: () => void;
} ): JSX.Element {
  return (
    <Button
      data-testid={ id }
      variant="ghost"
      size="icon-sm"
      aria-label={ label }
      title={ label }
      onClick={ onClick }
      className="text-muted-foreground"
    >
      <Icon aria-hidden="true" className="stroke-[1.75]" />
    </Button>
  );
}

export function FaqList( {
  columns,
  menu,
  emptyLabel,
  searching,
  onOpen,
  onAdd,
  onEdit,
  onDuplicate,
  onDelete,
  onSetActive,
  onSort,
  onMove,
}: FaqListProps ): JSX.Element {
  const [ toggled, setToggled ] = useState<
    Readonly< Record< number, boolean > >
  >( {} );
  const isOpen = ( { group: { id } }: GroupColumn ) =>
    toggled[ id ] ?? searching;
  const toggle = ( column: GroupColumn ) =>
    setToggled( { ...toggled, [ column.group.id ]: ! isOpen( column ) } );
  // The list sorts by number; the columns of the board can have other ids.
  const rows = columns.map( ( column ) => ( {
    id: column.group.id,
    title: column.group.name,
    column,
  } ) );

  return (
    <PageBody>
      <SortableList
        spaced
        testId={ ( { column } ) => `wedocs-column-${ column.id }` }
        items={ rows }
        onSort={
          onSort && ( ( next ) => onSort( next.map( ( { id } ) => id ) ) )
        }
        below={ ( { id, column } ) =>
          isOpen( column ) ? (
            <div
              id={ `wedocs-faq-group-${ id }` }
              className="mx-5 mb-5 rounded-xl border border-border"
            >
              { column.cards.length ? (
                <SortableList
                  testId={ ( { card } ) => `wedocs-card-${ card.id }` }
                  items={ column.cards.map( ( card ) => ( {
                    id: card.question.id,
                    title: card.title,
                    card,
                  } ) ) }
                  onSort={
                    onMove &&
                    ( ( _, { card }, place ) =>
                      onMove( card, column.id, place ) )
                  }
                >
                  { ( { card } ) => (
                    <div className="flex min-h-8 min-w-0 flex-1 items-center gap-3">
                      <CircleHelp
                        aria-hidden="true"
                        className="size-4.5 shrink-0 stroke-[1.75] text-muted-foreground"
                      />
                      <h3 className="min-w-0 flex-1">
                        <button
                          type="button"
                          title={ card.title }
                          disabled={ ! card.question.editable }
                          onClick={ () => onOpen( card.question, column ) }
                          className="w-full truncate rounded-sm py-1 text-start text-sm outline-none enabled:hover:text-primary focus-visible:ring-2 focus-visible:ring-ring"
                        >
                          { card.title }
                        </button>
                      </h3>
                      { card.question.status === 'publish' ? null : (
                        <StatusDot status={ card.question.status } />
                      ) }
                      <span className="hidden text-[13px] text-muted-foreground sm:block">
                        <LastChange date={ card.question.modified ?? '' } />
                      </span>
                      { menu( card, column ) }
                    </div>
                  ) }
                </SortableList>
              ) : (
                <p className="px-4 py-3 text-muted-foreground">
                  { emptyLabel }
                </p>
              ) }
            </div>
          ) : null
        }
      >
        { ( { id, title, column } ) => {
          const { active, icon_url: icon, questions } = column.group;

          return (
            <div className="flex min-h-9 min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1">
              { icon ? (
                <img
                  src={ icon }
                  alt=""
                  className="size-6 shrink-0 object-contain"
                />
              ) : null }
              <div className="flex min-w-40 flex-1 items-center gap-2.5">
                <h2 className="min-w-0 [overflow-wrap:anywhere]">
                  <button
                    type="button"
                    data-testid={ `wedocs-faq-open-${ id }` }
                    aria-expanded={ isOpen( column ) }
                    aria-controls={ `wedocs-faq-group-${ id }` }
                    onClick={ () => toggle( column ) }
                    className={ `rounded-sm py-1 text-start text-sm font-medium outline-none focus-visible:ring-2 focus-visible:ring-ring ${
                      active ? '' : 'text-muted-foreground'
                    }` }
                  >
                    { title }
                  </button>
                </h2>
                <Badge
                  variant="secondary"
                  className="h-5.5 min-w-5.5 rounded-full px-1.5 text-xs"
                >
                  <span aria-hidden="true">{ questions.length }</span>
                  <span className="sr-only">
                    { sprintf(
                      /* translators: %d: number of questions. */
                      _n(
                        '%d question',
                        '%d questions',
                        questions.length,
                        'wedocs'
                      ),
                      questions.length
                    ) }
                  </span>
                </Badge>
              </div>
              <Button
                data-testid={ `wedocs-faq-add-${ id }` }
                size="sm"
                onClick={ () => {
                  // Its new question is to be seen.
                  setToggled( { ...toggled, [ id ]: true } );
                  onAdd( column.group );
                } }
                aria-label={ sprintf(
                  /* translators: %s: name of a FAQ group. */
                  __( 'Add question to %s', 'wedocs' ),
                  title
                ) }
                className="h-8 px-3 text-[13px]"
              >
                { __( 'Add question', 'wedocs' ) }
              </Button>
              <Action
                id={ `wedocs-faq-edit-${ id }` }
                icon={ SquarePen }
                label={ sprintf(
                  /* translators: %s: name of a FAQ group. */
                  __( 'Edit the group %s', 'wedocs' ),
                  title
                ) }
                onClick={ () => onEdit( column.group ) }
              />
              <Action
                id={ `wedocs-faq-duplicate-${ id }` }
                icon={ Copy }
                label={ sprintf(
                  /* translators: %s: name of a FAQ group. */
                  __( 'Duplicate the group %s', 'wedocs' ),
                  title
                ) }
                onClick={ () => onDuplicate( column.group ) }
              />
              <Action
                id={ `wedocs-faq-delete-${ id }` }
                icon={ Trash2 }
                label={ sprintf(
                  /* translators: %s: name of a FAQ group. */
                  __( 'Delete the group %s', 'wedocs' ),
                  title
                ) }
                onClick={ () => onDelete( column.group ) }
              />
              <Switch
                data-testid={ `wedocs-faq-active-${ id }` }
                checked={ active }
                onCheckedChange={ ( next ) => onSetActive( id, next ) }
                aria-label={ sprintf(
                  /* translators: %s: name of a FAQ group. */
                  __( 'Show the group %s on the site', 'wedocs' ),
                  title
                ) }
              />
              <button
                type="button"
                tabIndex={ -1 }
                aria-hidden="true"
                onClick={ () => toggle( column ) }
                className="flex size-8 shrink-0 items-center justify-center text-muted-foreground"
              >
                <ChevronDown
                  className={ `size-4 transition-transform ${
                    isOpen( column ) ? 'rotate-180' : ''
                  }` }
                />
              </button>
            </div>
          );
        } }
      </SortableList>
    </PageBody>
  );
}
