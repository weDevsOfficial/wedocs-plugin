/** Asks before a group or a question is deleted, and says what goes with it. */

import { toast } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import type { JSX } from 'react';

import { ConfirmDialog } from '@/shared/components/ConfirmDialog';
import type { ApiError } from '@/shared/utils/request';

import type { Group, Question } from './model';

interface DeleteDialogProps {
  readonly open: boolean;
  readonly group: Group;
  /** The question to delete. Left out, it is the group. */
  readonly question?: Question;
  /** Number of groups the question is in. */
  readonly usedIn: number;
  readonly onDelete: () => Promise< void >;
  readonly onClose: () => void;
}

function consequence(
  { questions }: Group,
  question: Question | undefined,
  usedIn: number
): string {
  if ( question ) {
    return usedIn > 1
      ? sprintf(
          /* translators: %d: number of FAQ groups. */
          __(
            'It is in %d groups and goes from all of them. This cannot be undone.',
            'wedocs'
          ),
          usedIn
        )
      : __( 'This cannot be undone.', 'wedocs' );
  }

  return questions.length
    ? sprintf(
        /* translators: %d: number of questions. */
        _n(
          'The %d question in it is deleted, too, unless it is also in another group. This cannot be undone.',
          'The %d questions in it are deleted, too, except those that are also in another group. This cannot be undone.',
          questions.length,
          'wedocs'
        ),
        questions.length
      )
    : __( 'This cannot be undone.', 'wedocs' );
}

export function DeleteDialog( {
  open,
  group,
  question,
  usedIn,
  onDelete,
  onClose,
}: DeleteDialogProps ): JSX.Element {
  const [ busy, setBusy ] = useState( false );

  return (
    <ConfirmDialog
      open={ open }
      title={ sprintf(
        /* translators: %s: a question, or the name of a FAQ group. */
        __( 'Delete “%s”?', 'wedocs' ),
        question?.question ?? group.name
      ) }
      description={ consequence( group, question, usedIn ) }
      confirm={ busy ? __( 'Deleting…', 'wedocs' ) : __( 'Delete', 'wedocs' ) }
      destructive
      busy={ busy }
      onConfirm={ () => {
        setBusy( true );
        onDelete()
          .then( () => {
            toast.success(
              question
                ? __( 'Question deleted.', 'wedocs' )
                : __( 'Group deleted.', 'wedocs' )
            );
            onClose();
          } )
          .catch( ( { message }: ApiError ) => toast.error( message ) )
          .finally( () => setBusy( false ) );
      } }
      onClose={ onClose }
    />
  );
}
