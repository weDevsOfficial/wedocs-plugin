/** One doc: a row for each section, which opens to its articles. */

import { Badge, Button, Card } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import {
  ChevronDown,
  ExternalLink,
  FolderOpen,
  Plus,
  SearchX,
  SquarePen,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { JSX } from 'react';

import { SortableList } from '@/shared/board/SortableList';
import { EmptyState } from '@/shared/components/EmptyState';
import { LastChange } from '@/shared/components/LastChange';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageBody } from '@/shared/components/PageBody';
import { StatusDot } from '@/shared/components/StatusDot';

import { ArticleTree } from './ArticleTree';
import { useEditing } from './editing';
import { EntryItems, TrashItem, useCanAdd } from './EntryMenu';
import { DocBadges, DocMenu, docItem } from './extras';
import { isKeptBack } from './model';
import type { DocColumn } from './model';
import { ArticleCount, EntryIcon, VendorMark } from './parts';
import { SectionMenu } from './SectionMenu';
import type { Section } from './types';

// The name of the doc under the header, with the ways to its editor and its page.
export function DocTitle( { doc }: { readonly doc: DocColumn } ): JSX.Element {
  const editing = useEditing();
  const canAdd = useCanAdd( doc );
  const item = docItem( doc );

  return (
    <div className="flex min-h-9 min-w-0 flex-1 flex-wrap items-center gap-2">
      { doc.status === 'publish' ? null : <StatusDot status={ doc.status } /> }
      <VendorMark doc={ doc } />
      <EntryIcon name={ doc.icon } className="size-5.5 text-primary" />
      <h2 className="min-w-0 text-xl leading-7 font-medium text-primary [overflow-wrap:anywhere]">
        { doc.title }
      </h2>
      { doc.editUrl ? (
        <LinkButton
          variant="ghost"
          size="icon-sm"
          href={ doc.editUrl }
          aria-label={ __( 'Edit this doc', 'wedocs' ) }
          className="text-muted-foreground"
        >
          <SquarePen aria-hidden="true" />
        </LinkButton>
      ) : null }
      { doc.link && doc.status === 'publish' ? (
        <LinkButton
          variant="ghost"
          size="icon-sm"
          href={ doc.link }
          external
          aria-label={ __( 'View this doc on the site', 'wedocs' ) }
          className="text-muted-foreground"
        >
          <ExternalLink aria-hidden="true" />
        </LinkButton>
      ) : null }
      <DocMenu
        item={ item }
        after={ editing && <TrashItem type="doc" entry={ doc } /> }
      >
        <EntryItems type="doc" entry={ doc } />
      </DocMenu>
      <DocBadges item={ item } />
      { canAdd ? (
        <Button
          data-testid={ `wedocs-docs-add-${ doc.id }` }
          onClick={ () => editing?.create( 'section', doc.id ) }
          className="ms-auto h-9.5 px-4 font-normal"
        >
          <Plus aria-hidden="true" />
          { __( 'Add section', 'wedocs' ) }
        </Button>
      ) : null }
    </div>
  );
}

function AddArticle( {
  section,
}: {
  readonly section: Section;
} ): JSX.Element | null {
  const editing = useEditing();

  return useCanAdd( section ) ? (
    <Button
      data-testid={ `wedocs-docs-add-${ section.id }` }
      onClick={ () => editing?.create( 'article', section.id ) }
      aria-label={ sprintf(
        /* translators: %s: title of a section. */
        __( 'Add article to %s', 'wedocs' ),
        section.title
      ) }
      className="mt-4 h-10 px-4 font-normal"
    >
      <Plus aria-hidden="true" />
      { __( 'Add article', 'wedocs' ) }
    </Button>
  ) : null;
}

export function DocPage( {
  doc,
  searching,
  openId,
}: {
  readonly doc: DocColumn;
  /** Whether a search hides some of it. */
  readonly searching: boolean;
  /** The section the address asks for. */
  readonly openId?: number;
} ): JSX.Element {
  const editing = useEditing();
  // The one of the address is open or the first one with articles, and with a search all of them are.
  const [ toggled, setToggled ] = useState<
    Readonly< Record< number, boolean > >
  >( {} );
  const first =
    openId ?? doc.sections.find( ( { articles } ) => articles.length )?.id;
  const isOpen = ( { id }: Section ) =>
    toggled[ id ] ?? ( searching || id === first );
  // The new order, until it is saved and the docs are loaded again.
  const [ order, setOrder ] = useState< readonly Section[] >();

  useEffect( () => {
    if ( openId ) {
      document
        .getElementById( `wedocs-section-${ openId }` )
        ?.closest( 'li' )
        ?.scrollIntoView( { block: 'nearest' } );
    }
  }, [ openId ] );

  if ( ! doc.sections.length ) {
    return (
      <PageBody>
        <Card className="shadow-card ring-0">
          { searching ? (
            <EmptyState
              icon={ SearchX }
              title={ __( 'Nothing in this doc matches', 'wedocs' ) }
              description={ __( 'Try another word.', 'wedocs' ) }
            />
          ) : (
            <EmptyState
              icon={ FolderOpen }
              title={
                isKeptBack( doc )
                  ? __( 'Nothing for you to edit here', 'wedocs' )
                  : __( 'No sections yet', 'wedocs' )
              }
              description={
                isKeptBack( doc )
                  ? __( 'Somebody else works on this doc.', 'wedocs' )
                  : __(
                      'Articles stand in sections. Start with the first one.',
                      'wedocs'
                    )
              }
            />
          ) }
        </Card>
      </PageBody>
    );
  }

  return (
    <PageBody>
      <SortableList
        spaced
        items={ order ?? doc.sections }
        onSort={
          editing && doc.editUrl !== null && ! searching
            ? ( next ) => {
                setOrder( next );
                void editing
                  .order( next.map( ( { id } ) => id ) )
                  .then( () => setOrder( undefined ) );
              }
            : undefined
        }
        below={ ( section ) =>
          isOpen( section ) ? (
            <div
              id={ `wedocs-section-${ section.id }` }
              className="px-4 pb-5 sm:ps-11 sm:pe-5"
            >
              { section.articles.length ? (
                <ArticleTree
                  // What was folded by hand does not hide what a search finds.
                  key={ String( searching ) }
                  articles={ section.articles }
                  rows
                  fixed={ searching }
                />
              ) : (
                <p className="pt-1 text-muted-foreground">
                  { __( 'No articles yet', 'wedocs' ) }
                </p>
              ) }
              <AddArticle section={ section } />
            </div>
          ) : null
        }
      >
        { ( section ) => (
          <div className="flex min-h-8 min-w-0 flex-1 items-center gap-1.5 sm:gap-3">
            <EntryIcon
              name={ section.icon }
              className="size-5 text-primary"
              fallback={
                <FolderOpen
                  aria-hidden="true"
                  className="size-5 shrink-0 stroke-[1.75] text-muted-foreground"
                />
              }
            />
            <button
              type="button"
              data-testid={ `wedocs-section-open-${ section.id }` }
              aria-expanded={ isOpen( section ) }
              aria-controls={ `wedocs-section-${ section.id }` }
              onClick={ () =>
                setToggled( {
                  ...toggled,
                  [ section.id ]: ! isOpen( section ),
                } )
              }
              className="flex min-w-0 flex-1 items-center gap-3 rounded-sm py-1 text-start text-base font-medium outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
              <span className="min-w-0 [overflow-wrap:anywhere]">
                { section.title }
              </span>
              <Badge
                variant="secondary"
                className="h-6 min-w-6 rounded-full px-2 text-[13px]"
              >
                <span aria-hidden="true">{ section.articles.length }</span>
                <span className="sr-only">
                  <ArticleCount
                    count={ section.articles.length }
                    className=""
                  />
                </span>
              </Badge>
              { section.status === 'publish' ? null : (
                <StatusDot status={ section.status } />
              ) }
            </button>
            <span className="hidden text-[13px] text-muted-foreground lg:block">
              <LastChange date={ section.modified } />
            </span>
            <SectionMenu section={ section } doc={ doc } />
            <ChevronDown
              aria-hidden="true"
              className={ `size-4 shrink-0 text-muted-foreground transition-transform ${
                isOpen( section ) ? '' : '-rotate-90 rtl:rotate-90'
              }` }
            />
          </div>
        ) }
      </SortableList>
    </PageBody>
  );
}
