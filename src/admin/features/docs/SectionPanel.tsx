/** The side panel a card or a row opens: the section's articles and the facts about it. */

import { Button } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { Pencil, Shapes } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { SidePanel } from '@/shared/components/SidePanel';
import { STATUS_LABELS, StatusDot } from '@/shared/components/StatusDot';
import { dateTime } from '@/shared/utils/dates';

import { ArticleTree } from './ArticleTree';
import { useEditing } from './editing';
import { AddButton, iconLabel } from './EntryMenu';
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

  return (
    <SidePanel
      open={ open }
      title={ section.title }
      icon={ <SectionIcon section={ section } className="mt-1 size-7" /> }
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
          <div className="mt-6 rounded-xl bg-background p-2">
            <ArticleTree articles={ section.articles } />
          </div>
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
          <div className="mt-8 flex flex-wrap gap-3">
            <LinkButton
              data-testid="wedocs-panel-edit"
              variant="outline"
              size="lg"
              href={ section.editUrl }
              className="h-12 px-5 text-[15px] font-semibold"
            >
              <Pencil aria-hidden="true" />
              { __( 'Edit section', 'wedocs' ) }
            </LinkButton>
            { editing ? (
              <Button
                data-testid="wedocs-panel-icon"
                variant="outline"
                size="lg"
                onClick={ () => editing.changeIcon( section ) }
                className="h-12 px-5 text-[15px] font-semibold"
              >
                <Shapes aria-hidden="true" />
                { iconLabel( section ) }
              </Button>
            ) : null }
          </div>
        ) : null }
      </div>
    </SidePanel>
  );
}
