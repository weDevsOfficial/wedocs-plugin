/** The FAQ as a list: a card per group with a row per question, for sites with many of them. */

import { Card } from '@wedevs/plugin-ui';
import type { JSX, ReactNode } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LastChange } from '@/shared/components/LastChange';
import { PageBody } from '@/shared/components/PageBody';
import { StatusDot } from '@/shared/components/StatusDot';

import type { GroupColumn, Question, QuestionCard } from './model';

interface FaqListProps {
  readonly columns: readonly GroupColumn[];
  readonly head: ( column: GroupColumn ) => ReactNode;
  readonly menu: ( card: QuestionCard, column: GroupColumn ) => ReactNode;
  readonly foot: ( column: GroupColumn ) => ReactNode;
  readonly emptyLabel: () => string;
  readonly onOpen: ( question: Question, column: GroupColumn ) => void;
}

export function FaqList( {
  columns,
  head,
  menu,
  foot,
  emptyLabel,
  onOpen,
}: FaqListProps ): JSX.Element {
  return (
    <PageBody>
      <ul className="flex flex-col gap-3">
        { columns.map( ( column ) => (
          <li
            data-testid={ `wedocs-column-${ column.id }` }
            data-slide={ `column-${ column.id }` }
            key={ column.id }
          >
            <Card className="gap-0 py-0 shadow-card ring-0">
              <div className="flex min-h-15 items-center gap-2 px-4 md:px-5">
                { head( column ) }
              </div>
              <ul className="border-y">
                { column.cards.map( ( card ) => (
                  <li
                    data-testid={ `wedocs-card-${ card.id }` }
                    data-slide={ `card-${ card.id }` }
                    key={ card.id }
                    className="flex min-h-13 items-center gap-3 border-b px-4 last:border-b-0 md:px-5"
                  >
                    <button
                      type="button"
                      title={ card.title }
                      disabled={ ! card.question.editable }
                      onClick={ () => onOpen( card.question, column ) }
                      className="min-w-0 flex-1 truncate rounded-sm py-2 text-start text-[15px] font-medium outline-none enabled:hover:text-primary focus-visible:ring-2 focus-visible:ring-ring"
                    >
                      { card.title }
                    </button>
                    { card.question.status === 'publish' ? null : (
                      <StatusDot status={ card.question.status } />
                    ) }
                    <span className="hidden w-20 text-[13px] text-muted-foreground sm:block">
                      <LastChange date={ card.question.modified ?? '' } />
                    </span>
                    { menu( card, column ) }
                  </li>
                ) ) }
                { column.cards.length ? null : (
                  <li>
                    <EmptyState size="compact" title={ emptyLabel() } />
                  </li>
                ) }
              </ul>
              <div className="px-4 pb-4 md:px-5">{ foot( column ) }</div>
            </Card>
          </li>
        ) ) }
      </ul>
    </PageBody>
  );
}
