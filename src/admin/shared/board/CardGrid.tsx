/** The columns of a board one under another, each with its cards side by side. Cards move through their menu here. */

import type { JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { PageBody } from '@/shared/components/PageBody';

import type { BoardProps } from './Board';
import type { BoardCard, BoardColumn } from './layout';

export function CardGrid<
  Card extends BoardCard,
  Column extends BoardColumn< Card >,
>( {
  columns,
  head,
  face,
  menu,
  foot,
  emptyLabel,
}: Pick<
  BoardProps< Card, Column >,
  'columns' | 'head' | 'face' | 'menu' | 'foot' | 'emptyLabel'
> ): JSX.Element {
  return (
    <PageBody>
      <div className="flex flex-col gap-10">
        { columns.map( ( column ) => (
          <section
            data-testid={ `wedocs-column-${ column.id }` }
            data-slide={ `column-${ column.id }` }
            key={ column.id }
            aria-label={ column.title }
          >
            <div className="flex flex-wrap items-center gap-2 pb-4">
              { head( column ) }
            </div>
            { column.cards.length ? (
              <ul className="grid items-start gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                { column.cards.map( ( card ) => (
                  <li
                    data-testid={ `wedocs-card-${ card.id }` }
                    data-slide={ `card-${ card.id }` }
                    key={ card.id }
                    className="relative min-w-0"
                  >
                    { face( card, { live: true } ) }
                    <div className="absolute end-2 top-2.5 text-muted-foreground">
                      { menu( card, column ) }
                    </div>
                  </li>
                ) ) }
              </ul>
            ) : (
              <EmptyState size="compact" title={ emptyLabel( column ) } />
            ) }
            { foot?.( column ) }
          </section>
        ) ) }
      </div>
    </PageBody>
  );
}
