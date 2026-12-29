/** The groups and their questions in the view the user chose: a board, a list or cards. */

import { Button, DropdownMenuItem } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import type { JSX } from 'react';

import { Board } from '@/shared/board/Board';
import type { BoardProps } from '@/shared/board/Board';
import { CardMenu, MovesProvider } from '@/shared/board/CardMenu';
import { CardGrid } from '@/shared/board/CardGrid';
import type { Move } from '@/shared/board/layout';
import type { View } from '@/shared/components/ViewSwitch';

import { FaqList } from './FaqList';
import { GroupHead } from './GroupHead';
import { QuestionFace } from './QuestionFace';
import type { Group, GroupColumn, Question, QuestionCard } from './model';

interface FaqBoardProps {
  readonly view: View;
  readonly searching: boolean;
  /** The groups of this page. */
  readonly columns: readonly GroupColumn[];
  /** The groups of every page: a question can move to any of them. */
  readonly allColumns: readonly GroupColumn[];
  /** Left out, the questions and the groups stay where they are. */
  readonly onMove?: Move< QuestionCard >;
  readonly onShiftGroup?: ( group: Group, by: -1 | 1 ) => void;
  /** The groups of this page in their new order. */
  readonly onSortGroups?: ( ids: readonly number[] ) => void;
  readonly onSetActive: ( id: number, active: boolean ) => void;
  readonly onEditGroup: ( group: Group ) => void;
  readonly onDuplicateGroup: ( group: Group ) => void;
  readonly onDeleteGroup: ( group: Group ) => void;
  readonly onAddQuestion: ( group: Group ) => void;
  readonly onEditQuestion: ( question: Question, group: Group ) => void;
  readonly onDeleteQuestion: ( question: Question, group: Group ) => void;
  /** Text for screen readers while a card is in the hand. */
  readonly onAnnounce: ( message: string ) => void;
}

export function FaqBoard( {
  view,
  searching,
  columns,
  allColumns,
  onMove,
  onShiftGroup,
  onSortGroups,
  onSetActive,
  onEditGroup,
  onDuplicateGroup,
  onDeleteGroup,
  onAddQuestion,
  onEditQuestion,
  onDeleteQuestion,
  onAnnounce,
}: FaqBoardProps ): JSX.Element {
  const groupOf = ( card: QuestionCard ) =>
    columns.find( ( { cards } ) => cards.includes( card ) )?.group;

  const shared = {
    columns,
    head: ( { group }: GroupColumn ) => (
      <GroupHead
        group={ group }
        inColumn={ view === 'board' }
        isFirst={ group === allColumns[ 0 ]?.group }
        isLast={ group === allColumns[ allColumns.length - 1 ]?.group }
        onShift={ onShiftGroup && ( ( by ) => onShiftGroup( group, by ) ) }
        onSetActive={ ( active ) => onSetActive( group.id, active ) }
        onEdit={ () => onEditGroup( group ) }
        onDuplicate={ () => onDuplicateGroup( group ) }
        onDelete={ () => onDeleteGroup( group ) }
      />
    ),
    menu: ( card: QuestionCard, column: GroupColumn ) => (
      <CardMenu
        card={ card }
        column={ column }
        movable={ card.question.editable }
        after={
          <DropdownMenuItem
            data-testid="wedocs-action-delete"
            variant="destructive"
            disabled={ ! card.question.editable }
            onClick={ () => onDeleteQuestion( card.question, column.group ) }
          >
            <Trash2 aria-hidden="true" />
            { __( 'Delete', 'wedocs' ) }
          </DropdownMenuItem>
        }
      >
        <DropdownMenuItem
          data-testid="wedocs-action-edit"
          disabled={ ! card.question.editable }
          onClick={ () => onEditQuestion( card.question, column.group ) }
        >
          <Pencil aria-hidden="true" />
          { __( 'Edit', 'wedocs' ) }
        </DropdownMenuItem>
      </CardMenu>
    ),
    foot: ( { group }: GroupColumn ) => (
      <Button
        data-testid={ `wedocs-faq-add-${ group.id }` }
        variant="ghost"
        onClick={ () => onAddQuestion( group ) }
        aria-label={ sprintf(
          /* translators: %s: name of a FAQ group. */
          __( 'Add question to %s', 'wedocs' ),
          group.name
        ) }
        className="mt-3 h-11 w-full justify-start px-4 text-sm font-medium"
      >
        <Plus aria-hidden="true" />
        { __( 'Add question', 'wedocs' ) }
      </Button>
    ),
    emptyLabel: () => __( 'No questions yet', 'wedocs' ),
  };
  const face: BoardProps< QuestionCard, GroupColumn >[ 'face' ] = (
    card,
    { lifted, live }
  ) => {
    const group = groupOf( card );

    return (
      <QuestionFace
        question={ card.question }
        lifted={ lifted }
        onOpen={
          live && group && card.question.editable
            ? () => onEditQuestion( card.question, group )
            : undefined
        }
      />
    );
  };

  const views: Readonly< Record< View, () => JSX.Element > > = {
    list: () => (
      <FaqList
        columns={ columns }
        menu={ shared.menu }
        emptyLabel={ shared.emptyLabel() }
        onAdd={ onAddQuestion }
        onEdit={ onEditGroup }
        onDuplicate={ onDuplicateGroup }
        onDelete={ onDeleteGroup }
        onSetActive={ onSetActive }
        onSort={ onSortGroups }
        onMove={ onMove }
        searching={ searching }
        onOpen={ ( question, { group } ) => onEditQuestion( question, group ) }
      />
    ),
    cards: () => <CardGrid { ...shared } face={ face } />,
    board: () => (
      <Board
        { ...shared }
        face={ face }
        dragHelp={ __(
          'Press Space to pick up the question, the arrow keys to move it, Space again to drop it and Escape to put it back.',
          'wedocs'
        ) }
        onMove={ onMove }
        onAnnounce={ onAnnounce }
      />
    ),
  };

  return (
    <MovesProvider columns={ allColumns } onMove={ onMove }>
      { views[ view ]() }
    </MovesProvider>
  );
}
