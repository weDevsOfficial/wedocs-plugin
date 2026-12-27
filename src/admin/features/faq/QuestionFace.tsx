/** A question on the board. */

import { __ } from '@wordpress/i18n';
import { CircleHelp } from 'lucide-react';
import type { JSX } from 'react';

import { CardSurface } from '@/shared/board/SortableCard';
import { LastChange } from '@/shared/components/LastChange';
import { StatusDot } from '@/shared/components/StatusDot';

import type { Question } from './model';

interface QuestionFaceProps {
  readonly question: Question;
  /** In the hand: tilted and light violet. */
  readonly lifted?: boolean;
  /** Left out, it is a picture of the card, with nothing to press. */
  readonly onOpen?: () => void;
}

export function QuestionFace( {
  question: { id, question, excerpt, open, status, modified },
  lifted = false,
  onOpen,
}: QuestionFaceProps ): JSX.Element {
  return (
    <CardSurface
      id={ `question-${ id }` }
      title={ question }
      icon={
        <CircleHelp
          aria-hidden="true"
          className="size-5 shrink-0 text-emerald-600"
        />
      }
      // Published is what a question normally is; anything else is worth a mark.
      mark={ status === 'publish' ? null : <StatusDot status={ status } /> }
      lifted={ lifted }
      onOpen={ onOpen }
    >
      <hr
        className={ `mt-4 mb-4 border-0 border-t ${
          lifted ? 'border-foreground/20' : ''
        }` }
      />
      <p className="line-clamp-2 min-h-5.5 text-sm leading-5.5 [overflow-wrap:anywhere]">
        { excerpt }
      </p>
      <div className="mt-3.5 flex min-h-6 items-center gap-3 text-[13px]">
        { open ? (
          <span
            className={ `font-semibold ${ lifted ? '' : 'text-foreground' }` }
          >
            { __( 'Open by default', 'wedocs' ) }
          </span>
        ) : null }
        <span
          className={ `ms-auto shrink-0 ${
            lifted ? 'text-foreground/75' : 'text-muted-foreground'
          }` }
        >
          <LastChange date={ modified ?? '' } />
        </span>
      </div>
    </CardSurface>
  );
}
