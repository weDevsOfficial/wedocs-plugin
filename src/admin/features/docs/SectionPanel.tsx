/** The side panel a card or a row opens: the section's articles and the facts about it. */

import {
  Button,
  Sheet,
  SheetClose,
  SheetContent,
  SheetTitle,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { FileText, Pencil, X } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

import { LinkButton } from '@/shared/components/LinkButton';
import { dateTime } from '@/shared/utils/dates';

import { STATUS_LABELS } from './model';
import { ArticleCount, LastEditor, SectionIcon, StatusDot } from './parts';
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
}: SectionPanelProps ): JSX.Element {
  return (
    <Sheet open={ open } onOpenChange={ ( next ) => next || onClose() }>
      <SheetContent
        showCloseButton={ false }
        // Inset like the content panel, under the WordPress admin bar.
        // plugin-ui places a sheet with physical sides; the RTL sheet mirrors them.
        className="gap-0 overflow-hidden rounded-3xl border-0 bg-card text-[15px] text-foreground data-[side=right]:inset-y-3.5 data-[side=right]:top-[calc(var(--wp-admin--admin-bar--height,0px)+0.875rem)] data-[side=right]:right-3.5 data-[side=right]:h-auto data-[side=right]:w-[calc(100%-1.75rem)] data-[side=right]:border-0 data-[side=right]:sm:max-w-107"
      >
        { section && doc ? (
          <>
            <div className="flex shrink-0 items-start gap-3.5 ps-6 pe-5 pt-7 pb-5">
              <SectionIcon id={ section.id } className="mt-1 size-7" />
              <SheetTitle className="line-clamp-4 min-w-0 flex-1 text-[26px] leading-9 font-semibold [overflow-wrap:anywhere]">
                { section.title }
              </SheetTitle>
              <SheetClose
                aria-label={ __( 'Close', 'wedocs' ) }
                render={
                  <Button
                    variant="ghost"
                    size="icon-lg"
                    className="-mt-1.5 size-12 rounded-full bg-background"
                  />
                }
              >
                <X aria-hidden="true" />
              </SheetClose>
            </div>
            <div className="min-h-0 flex-1 overflow-y-auto px-6 pb-6">
              <p className="font-semibold">
                <ArticleCount
                  count={ section.articles.length }
                  className="block text-xl leading-8 text-success"
                />
              </p>
              { section.articles.length ? (
                <ul className="mt-6 rounded-xl bg-background p-2">
                  { section.articles.map( ( article ) => (
                    <li key={ article.id }>
                      <a
                        // Null: text without a link.
                        href={ article.editUrl ?? undefined }
                        className="flex items-start gap-3 rounded-sm px-3 py-2.5 outline-none hover:bg-card hover:text-primary focus-visible:ring-2 focus-visible:ring-ring"
                      >
                        <FileText
                          aria-hidden="true"
                          className="mt-0.75 size-4 shrink-0 text-muted-foreground"
                        />
                        <span className="min-w-0 [overflow-wrap:anywhere]">
                          { article.title }
                        </span>
                      </a>
                    </li>
                  ) ) }
                </ul>
              ) : (
                <p className="mt-6 text-muted-foreground">
                  { __( 'No articles yet', 'wedocs' ) }
                </p>
              ) }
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
          </>
        ) : null }
      </SheetContent>
    </Sheet>
  );
}
