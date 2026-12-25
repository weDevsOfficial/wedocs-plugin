/** The side panel a card or a row opens: the section's articles and the facts about it. */

import { DropdownMenuItem } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  ArrowDown,
  ArrowUp,
  FileText,
  MessageCircle,
  Pencil,
} from 'lucide-react';
import type { JSX, ReactNode } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { SidePanel } from '@/shared/components/SidePanel';
import { STATUS_LABELS, StatusDot } from '@/shared/components/StatusDot';
import { dateTime } from '@/shared/utils/dates';
import { count } from '@/shared/utils/numbers';

import { AddButton, EntryItems, TrashItem, useEditing } from './editing';
import { DocBadges, DocMenu } from './extras';
import type { DocItem } from './extras';
import { ArticleCount, LastEditor, SectionIcon } from './parts';
import type { Doc, Section } from './types';

interface SectionPanelProps {
  readonly open: boolean;
  /** Kept while the panel closes, so it does not empty on its way out. */
  readonly section?: Section;
  readonly doc?: Doc;
  readonly onClose: () => void;
}

function Fact( {
  name,
  children,
}: {
  readonly name: string;
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <>
      <dt className="text-muted-foreground">{ name }</dt>
      <dd className="min-w-0 [overflow-wrap:anywhere]">{ children }</dd>
    </>
  );
}

export function SectionPanel( {
  open,
  section,
  doc,
  onClose,
}: SectionPanelProps ): JSX.Element | null {
  const editing = useEditing();

  if ( ! section || ! doc ) {
    return null;
  }

  // How many articles an article is below. Its own come right after it.
  const depths = new Map< number, number >();

  for ( const { id, parent } of section.articles ) {
    depths.set( id, ( depths.get( parent ?? 0 ) ?? -1 ) + 1 );
  }

  return (
    <SidePanel
      open={ open }
      title={ section.title }
      icon={ <SectionIcon id={ section.id } className="mt-1 size-7" /> }
      onClose={ onClose }
    >
      <div className="min-h-0 flex-1 overflow-y-auto px-6 pb-6">
        <p className="font-semibold">
          <ArticleCount
            count={ section.articles.length }
            className="block text-xl leading-8 text-success"
          />
        </p>
        { section.articles.length ? (
          <ul className="mt-6 rounded-xl bg-background p-2">
            { section.articles.map( ( article ) => {
              const item: DocItem = {
                id: article.id,
                title: article.title,
                type: 'article',
                editable: article.editUrl !== null,
              };
              // Those it can change places with.
              const siblings = section.articles
                .filter( ( { parent } ) => parent === article.parent )
                .map( ( { id } ) => id );
              const place = siblings.indexOf( article.id );
              const swap = ( by: -1 | 1 ) => {
                const order = siblings.filter( ( id ) => id !== article.id );
                order.splice( place + by, 0, article.id );
                editing?.order( order );
              };

              return (
                <li
                  data-testid={ `wedocs-docs-article-${ article.id }` }
                  key={ article.id }
                  className="flex items-start rounded-sm pe-1 hover:bg-card"
                  style={ {
                    marginInlineStart: ( depths.get( article.id ) ?? 0 ) * 20,
                  } }
                >
                  <a
                    // Null: text without a link.
                    href={ article.editUrl ?? undefined }
                    className="flex min-w-0 flex-1 items-start gap-3 rounded-sm px-3 py-2.5 outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-ring"
                  >
                    <FileText
                      aria-hidden="true"
                      className="mt-0.75 size-4 shrink-0 text-muted-foreground"
                    />
                    <span className="min-w-0 [overflow-wrap:anywhere]">
                      { article.title }
                    </span>
                  </a>
                  <span className="flex min-h-10.5 shrink-0 items-center gap-1.5">
                    { article.comments ? (
                      <span className="flex items-center gap-1 text-[13px] text-muted-foreground">
                        <MessageCircle
                          aria-hidden="true"
                          className="size-3.5"
                        />
                        <span aria-hidden="true">
                          { count( article.comments ) }
                        </span>
                        <span className="sr-only">
                          { sprintf(
                            /* translators: %s: number of comments. */
                            _n(
                              '%s comment',
                              '%s comments',
                              article.comments,
                              'wedocs'
                            ),
                            count( article.comments )
                          ) }
                        </span>
                      </span>
                    ) : null }
                    { article.status === 'publish' ? null : (
                      <StatusDot status={ article.status } />
                    ) }
                    <DocBadges item={ item } />
                    <DocMenu
                      item={ item }
                      after={
                        editing && (
                          <TrashItem type="article" entry={ article } />
                        )
                      }
                    >
                      <EntryItems type="article" entry={ article } />
                      { editing && article.editUrl ? (
                        <>
                          <DropdownMenuItem
                            data-testid="wedocs-action-move-up"
                            disabled={ place === 0 }
                            onClick={ () => swap( -1 ) }
                          >
                            <ArrowUp aria-hidden="true" />
                            { __( 'Move up', 'wedocs' ) }
                          </DropdownMenuItem>
                          <DropdownMenuItem
                            data-testid="wedocs-action-move-down"
                            disabled={ place === siblings.length - 1 }
                            onClick={ () => swap( 1 ) }
                          >
                            <ArrowDown aria-hidden="true" />
                            { __( 'Move down', 'wedocs' ) }
                          </DropdownMenuItem>
                        </>
                      ) : null }
                    </DocMenu>
                  </span>
                </li>
              );
            } ) }
          </ul>
        ) : (
          <EmptyState
            size="compact"
            title={ __( 'No articles yet', 'wedocs' ) }
          />
        ) }
        <AddButton type="section" entry={ section } />
        <dl className="mt-8 grid grid-cols-[6.5rem_minmax(0,1fr)] gap-x-6 gap-y-5">
          { section.editor ? (
            <Fact name={ __( 'Last editor', 'wedocs' ) }>
              <LastEditor editor={ section.editor } />
            </Fact>
          ) : null }
          { section.modified ? (
            <Fact name={ __( 'Last change', 'wedocs' ) }>
              { dateTime( section.modified ) }
            </Fact>
          ) : null }
          <Fact name={ __( 'Status', 'wedocs' ) }>
            <span className="flex items-center gap-2">
              { /* The word beside it says what the dot means. */ }
              <span aria-hidden="true" className="flex">
                <StatusDot status={ section.status } />
              </span>
              { STATUS_LABELS[ section.status ] }
            </span>
          </Fact>
          <Fact name={ __( 'Doc', 'wedocs' ) }>{ doc.title }</Fact>
        </dl>
        { section.editUrl ? (
          <LinkButton
            data-testid="wedocs-panel-edit"
            variant="outline"
            size="lg"
            href={ section.editUrl }
            className="mt-8 h-12 px-5 text-[15px] font-semibold"
          >
            <Pencil aria-hidden="true" />
            { __( 'Edit section', 'wedocs' ) }
          </LinkButton>
        ) : null }
      </div>
    </SidePanel>
  );
}
