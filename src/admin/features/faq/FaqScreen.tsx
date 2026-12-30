/**
 * The FAQ of the site as a board, a list or cards. It draws what it is given and reports what
 * the user wants; it does not load or save anything.
 */

import { Button, Card } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { CircleHelp, Plus, SearchX } from 'lucide-react';
import { useState } from 'react';
import type { JSX, ReactNode } from 'react';

import type { Move } from '@/shared/board/layout';
import { EmptyState } from '@/shared/components/EmptyState';
import { HEADER_ACTION } from '@/shared/components/HeaderMenu';
import { LoadError } from '@/shared/components/LoadError';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { Pager, usePages } from '@/shared/components/Pager';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { ViewSwitch, useView } from '@/shared/components/ViewSwitch';
import { useAnnounce } from '@/shared/hooks/useAnnounce';

import { DeleteDialog } from './DeleteDialog';
import { FaqBoard } from './FaqBoard';
import { GroupDialog } from './GroupDialog';
import { moveOf, toColumns, visibleGroups } from './model';
import type {
  Group,
  GroupValues,
  Question,
  QuestionCard,
  QuestionValues,
} from './model';
import { QuestionPanel } from './QuestionPanel';
import { useQuestionAddress } from './useQuestionAddress';

interface FaqScreenProps {
  /** Every group in the order of the site. Left out while they load. */
  readonly groups?: readonly Group[];
  /** Why they could not be loaded. Shown while there are no groups to show. */
  readonly error?: string;
  readonly onRetry: () => void;
  readonly onMoveQuestion: (
    id: number,
    from: number,
    to: number,
    order: readonly number[]
  ) => void;
  readonly onOrderGroups: ( order: readonly number[] ) => void;
  readonly onSetActive: ( id: number, active: boolean ) => void;
  readonly onDuplicateGroup: ( id: number ) => void;
  /** These reject with an `ApiError`: the form that asked stays open and shows it. */
  readonly onSaveGroup: (
    id: number | undefined,
    values: GroupValues
  ) => Promise< void >;
  readonly onDeleteGroup: ( id: number ) => Promise< void >;
  readonly onSaveQuestion: (
    id: number | undefined,
    values: QuestionValues
  ) => Promise< void >;
  readonly onDeleteQuestion: ( id: number ) => Promise< void >;
  readonly onLoadQuestion: (
    id: number
  ) => Promise< Required< QuestionValues > >;
}

/** What is open over the board. */
type Subject =
  | { readonly kind: 'group'; readonly group?: Group }
  | {
      readonly kind: 'question' | 'delete';
      readonly group: Group;
      readonly question?: Question;
    };

export function FaqScreen( {
  groups,
  error,
  onRetry,
  onMoveQuestion,
  onOrderGroups,
  onSetActive,
  onDuplicateGroup,
  onSaveGroup,
  onDeleteGroup,
  onSaveQuestion,
  onDeleteQuestion,
  onLoadQuestion,
}: FaqScreenProps ): JSX.Element {
  const [ search, setSearch ] = useState( '' );
  const [ view, setView ] = useView( 'faq', 'list' );
  const [ announcer, announce ] = useAnnounce();
  // The subject stays while its dialog closes; a new key starts a fresh form.
  const [ dialog, setDialog ] = useState< {
    readonly key: number;
    readonly open: boolean;
    readonly subject?: Subject;
  } >( { key: 0, open: false } );

  const show = ( subject: Subject ) =>
    setDialog( { key: dialog.key + 1, open: true, subject } );
  const { subject } = dialog;
  const opened = {
    open: dialog.open,
    onClose: () => setDialog( ( current ) => ( { ...current, open: false } ) ),
  };

  const address = useQuestionAddress();
  const groupOf = ( id: number ) =>
    groups?.find( ( { questions } ) =>
      questions.some( ( question ) => question.id === id )
    );
  // The question stays in the panel while that closes.
  const [ edited, setEdited ] = useState< {
    readonly id: number;
    readonly visit: string;
    readonly group: Group;
  } >();
  const editedGroup = address.id ? groupOf( address.id ) : undefined;

  if ( address.id && editedGroup && edited?.visit !== address.visit ) {
    setEdited( { id: address.id, visit: address.visit, group: editedGroup } );
  }

  const shown = visibleGroups( groups ?? [], search );
  const columns = toColumns( shown );
  const pages = usePages( columns, search );

  const newGroup = () => (
    <Button
      data-testid="wedocs-faq-new"
      onClick={ () => show( { kind: 'group' } ) }
      className={ HEADER_ACTION }
    >
      <Plus aria-hidden="true" />
      { __( 'New group', 'wedocs' ) }
    </Button>
  );

  const move: Move< QuestionCard > = ( card, columnId, index ) => {
    const moved = moveOf( columns, card, columnId, index );

    if ( ! moved ) {
      return;
    }

    const { from, to, order, changed } = moved;

    if ( changed ) {
      onMoveQuestion( card.question.id, from.group.id, to.group.id, order );
    }

    announce(
      sprintf(
        /* translators: 1: a question, 2: its place in the list, 3: number of questions, 4: name of a FAQ group. */
        __( '%1$s was moved to position %2$d of %3$d in %4$s.', 'wedocs' ),
        card.title,
        order.indexOf( card.question.id ) + 1,
        order.length,
        to.title
      )
    );
  };

  const shiftGroup = ( { id, name }: Group, by: -1 | 1 ) => {
    const order = ( groups ?? [] ).map( ( group ) => group.id );
    const index = order.indexOf( id ) + by;

    order.splice( index - by, 1 );
    order.splice( index, 0, id );
    onOrderGroups( order );
    announce(
      sprintf(
        /* translators: 1: name of a FAQ group, 2: its place, 3: number of groups. */
        __( '%1$s was moved to position %2$d of %3$d.', 'wedocs' ),
        name,
        index + 1,
        order.length
      )
    );
  };

  // A search hides cards, and a place between hidden ones cannot be shown.
  const still = Boolean( search.trim() );
  let instead: ReactNode = null;

  if ( ! groups ) {
    instead = error ? (
      <LoadError
        title={ __( 'The FAQ could not be loaded', 'wedocs' ) }
        message={ error }
        onRetry={ onRetry }
      />
    ) : (
      <TableSkeleton />
    );
  } else if ( ! groups.length ) {
    instead = (
      <EmptyState
        icon={ CircleHelp }
        title={ __( 'No questions yet', 'wedocs' ) }
        description={ __(
          'Start with a group, for example Billing. Its questions go inside it.',
          'wedocs'
        ) }
        action={ newGroup() }
      />
    );
  } else if ( ! shown.length ) {
    instead = (
      <EmptyState
        icon={ SearchX }
        title={ __( 'No questions match', 'wedocs' ) }
        description={ __( 'Try another word.', 'wedocs' ) }
        action={
          <Button
            data-testid="wedocs-show-all"
            variant="outline"
            onClick={ () => setSearch( '' ) }
          >
            { __( 'Show all questions', 'wedocs' ) }
          </Button>
        }
      />
    );
  }

  return (
    <>
      <PageHeader
        title={ __( 'FAQ', 'wedocs' ) }
        search={
          groups?.length
            ? {
                label: __( 'Search questions', 'wedocs' ),
                value: search,
                onChange: setSearch,
              }
            : undefined
        }
        actions={ groups?.length ? newGroup() : null }
      >
        { groups?.length ? (
          <>
            <span className="ms-auto" />
            <ViewSwitch view={ view } onChange={ setView } />
          </>
        ) : null }
      </PageHeader>
      { instead ? (
        <PageBody>
          <Card className="shadow-card ring-0">{ instead }</Card>
        </PageBody>
      ) : (
        <FaqBoard
          // Another page starts at its first group, not where the last one was scrolled to.
          // The word tells its key from the numbers of the dialogs beside it.
          key={ `page-${ pages.page }` }
          view={ view }
          searching={ still }
          columns={ pages.rows }
          allColumns={ columns }
          onMove={ still ? undefined : move }
          onShiftGroup={ still ? undefined : shiftGroup }
          onSortGroups={
            still
              ? undefined
              : ( ids ) => {
                  // The page is a part of the list: the others keep their places.
                  const next = [ ...ids ];

                  onOrderGroups(
                    ( groups ?? [] ).map( ( { id } ) =>
                      ids.includes( id ) ? next.shift()! : id
                    )
                  );
                }
          }
          onSetActive={ onSetActive }
          onEditGroup={ ( group ) => show( { kind: 'group', group } ) }
          onDuplicateGroup={ ( { id } ) => onDuplicateGroup( id ) }
          onDeleteGroup={ ( group ) => show( { kind: 'delete', group } ) }
          onAddQuestion={ ( group ) => show( { kind: 'question', group } ) }
          onEditQuestion={ ( { id } ) => address.open( id ) }
          onDeleteQuestion={ ( question, group ) =>
            show( { kind: 'delete', group, question } )
          }
          onAnnounce={ announce }
        />
      ) }
      <Pager
        { ...pages }
        label={ __( 'Pages of FAQ groups', 'wedocs' ) }
        className="shrink-0 border-t px-5 py-2.5 md:px-6.5"
      />
      { subject?.kind === 'group' ? (
        <GroupDialog
          key={ `dialog-${ dialog.key }` }
          { ...opened }
          group={ subject.group }
          onSave={ onSaveGroup }
        />
      ) : null }
      { subject?.kind === 'question' ? (
        <QuestionPanel
          key={ `dialog-${ dialog.key }` }
          { ...opened }
          group={ subject.group }
          onLoad={ onLoadQuestion }
          onSave={ onSaveQuestion }
        />
      ) : null }
      { edited ? (
        <QuestionPanel
          key={ `question-${ edited.visit }` }
          open={ Boolean( address.id ) && edited.visit === address.visit }
          onClose={ address.close }
          id={ edited.id }
          group={ edited.group }
          onLoad={ onLoadQuestion }
          onSave={ onSaveQuestion }
        />
      ) : null }
      { subject?.kind === 'delete' ? (
        <DeleteDialog
          key={ `dialog-${ dialog.key }` }
          { ...opened }
          // A search leaves out questions that go with the group all the same.
          group={
            groups?.find( ( { id } ) => id === subject.group.id ) ??
            subject.group
          }
          question={ subject.question }
          usedIn={
            groups?.filter( ( { questions } ) =>
              questions.some( ( { id } ) => id === subject.question?.id )
            ).length ?? 0
          }
          onDelete={ () =>
            subject.question
              ? onDeleteQuestion( subject.question.id )
              : onDeleteGroup( subject.group.id )
          }
        />
      ) : null }
      { announcer }
    </>
  );
}
