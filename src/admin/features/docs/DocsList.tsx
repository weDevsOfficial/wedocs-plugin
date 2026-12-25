/** The list: the plain tree of docs and their sections, for sites with many docs. */

import { Badge, Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { ChevronDown } from 'lucide-react';
import type { JSX } from 'react';

import type { Move } from '@/shared/board/layout';
import { EmptyState } from '@/shared/components/EmptyState';
import { LastChange } from '@/shared/components/LastChange';
import { PageBody } from '@/shared/components/PageBody';
import { StatusDot } from '@/shared/components/StatusDot';

import { AddButton, EntryItems, TrashItem, useEditing } from './editing';
import { DocBadges, DocMenu, docItem } from './extras';
import { articleCount } from './model';
import type { DocColumn } from './model';
import { ArticleCount, LastEditor, SectionIcon } from './parts';
import { SectionMenu } from './SectionMenu';
import type { Section } from './types';

interface DocsListProps {
  readonly docs: readonly DocColumn[];
  readonly onOpen: ( section: Section ) => void;
  readonly onMove?: Move< Section >;
}

export function DocsList( {
  docs,
  onOpen,
  onMove,
}: DocsListProps ): JSX.Element {
  const editing = useEditing();

  return (
    <PageBody>
      <ul className="flex flex-col gap-3">
        { docs.map( ( doc ) => (
          <li data-testid={ `wedocs-column-${ doc.id }` } key={ doc.id }>
            <Card className="relative gap-0 py-0 shadow-card ring-0">
              <details open className="group/doc">
                <summary className="flex min-h-15 cursor-pointer list-none items-center gap-2.5 rounded-xl px-4 outline-none -outline-offset-2 focus-visible:outline-2 focus-visible:outline-ring md:px-5 [&::-webkit-details-marker]:hidden">
                  <ChevronDown
                    aria-hidden="true"
                    className="size-4 shrink-0 text-muted-foreground transition-transform group-not-open/doc:-rotate-90 rtl:group-not-open/doc:rotate-90"
                  />
                  <StatusDot status={ doc.status } />
                  <h2
                    title={ doc.title }
                    className="min-w-0 flex-1 truncate text-base font-semibold"
                  >
                    { doc.title }
                  </h2>
                  <DocBadges item={ docItem( doc ) } />
                  <Badge
                    variant="secondary"
                    // Room for the menu, which may not be inside the summary.
                    className="me-9 h-7 px-3 text-[13px]"
                  >
                    <ArticleCount count={ articleCount( doc ) } className="" />
                  </Badge>
                </summary>
                <ul className="border-t">
                  { doc.sections.map( ( section ) => (
                    <li
                      data-testid={ `wedocs-card-${ section.id }` }
                      key={ section.id }
                      className="flex min-h-13 items-center gap-3 border-b px-4 last:border-b-0 md:ps-11 md:pe-5"
                    >
                      <SectionIcon id={ section.id } className="size-4.5" />
                      <button
                        type="button"
                        title={ section.title }
                        onClick={ () => onOpen( section ) }
                        className="min-w-0 flex-1 truncate rounded-sm py-2 text-start text-[15px] font-medium outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-ring"
                      >
                        { section.title }
                      </button>
                      { section.status === 'publish' ? null : (
                        <StatusDot status={ section.status } />
                      ) }
                      <span className="shrink-0 text-[13px] text-muted-foreground lg:w-24">
                        <ArticleCount
                          count={ section.articles.length }
                          className="font-semibold text-success"
                        />
                      </span>
                      <span className="hidden w-36 text-[13px] lg:block">
                        { section.editor ? (
                          <LastEditor editor={ section.editor } />
                        ) : null }
                      </span>
                      <span className="hidden w-20 text-[13px] text-muted-foreground sm:block">
                        <LastChange date={ section.modified } />
                      </span>
                      <SectionMenu
                        section={ section }
                        doc={ doc }
                        docs={ docs }
                        onMove={ onMove }
                      />
                    </li>
                  ) ) }
                  { doc.sections.length || editing ? null : (
                    <li>
                      <EmptyState
                        size="compact"
                        title={ __( 'No sections yet', 'wedocs' ) }
                      />
                    </li>
                  ) }
                </ul>
                <div className="px-2 pb-2 empty:hidden md:px-7">
                  <AddButton type="doc" entry={ doc } />
                </div>
              </details>
              <div className="absolute end-4 top-4 flex md:end-5">
                <DocMenu
                  item={ docItem( doc ) }
                  after={ editing && <TrashItem type="doc" entry={ doc } /> }
                >
                  <EntryItems type="doc" entry={ doc } />
                </DocMenu>
              </div>
            </Card>
          </li>
        ) ) }
      </ul>
    </PageBody>
  );
}
