/**
 * Every doc of the site as a board or a list. It draws what it is given and
 * reports what the user wants; it does not load or save anything.
 */

import { Button, Card, ToggleGroup, ToggleGroupItem } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { BookOpen, CircleAlert, Funnel, Plus, SearchX } from 'lucide-react';
import { useState } from 'react';
import type { JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { HEADER_PILL, HeaderMenu } from '@/shared/components/HeaderMenu';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { useBoot } from '@/shared/hooks/useBoot';

import { DocsBoard } from './DocsBoard';
import { DocsList } from './DocsList';
import { STATUS_LABELS, docIdOf, layoutOf, moveTo, visibleDocs } from './model';
import type { DocSort, StatusFilter } from './model';
import type { Move } from './SectionMenu';
import { SectionPanel } from './SectionPanel';
import type { Doc, DocStatus, MoveSection, Section } from './types';

interface DocsScreenProps {
  /** Every doc in the order of the site. Left out while they load. */
  readonly docs?: readonly Doc[];
  /** Why they could not be loaded. Shown while there are no docs to show. */
  readonly error?: string;
  readonly onRetry?: () => void;
  /** Left out, sections cannot be moved. */
  readonly onMoveSection?: MoveSection;
}

const STATUS_OPTIONS: readonly ( readonly [ StatusFilter, string ] )[] = [
  [ 'any', __( 'Any status', 'wedocs' ) ],
  ...( Object.entries( STATUS_LABELS ) as [ DocStatus, string ][] ),
];

const SORT_OPTIONS: readonly ( readonly [ DocSort, string ] )[] = [
  [ 'site', __( 'Order on the site', 'wedocs' ) ],
  [ 'title', __( 'Title', 'wedocs' ) ],
  [ 'modified', __( 'Last change', 'wedocs' ) ],
];

const VIEW_ITEM =
  'h-9 rounded-sm px-3.5 text-[15px] text-muted-foreground aria-pressed:bg-card aria-pressed:text-foreground aria-pressed:shadow-card';

export function DocsScreen( {
  docs,
  error,
  onRetry,
  onMoveSection,
}: DocsScreenProps ): JSX.Element {
  const newDocUrl = `${ useBoot().urls.admin }post-new.php?post_type=docs`;
  const [ search, setSearch ] = useState( '' );
  const [ status, setStatus ] = useState< StatusFilter >( 'any' );
  const [ sort, setSort ] = useState< DocSort >( 'site' );
  const [ view, setView ] = useState< 'board' | 'list' >( 'board' );
  const [ panel, setPanel ] = useState( { id: 0, open: false } );
  const [ message, setMessage ] = useState( '' );

  if ( ! docs && error ) {
    return (
      <>
        <PageHeader title={ __( 'Docs', 'wedocs' ) } />
        <PageBody>
          <Card className="shadow-card ring-0">
            <EmptyState
              role="alert"
              icon={ CircleAlert }
              title={ __( 'The docs could not be loaded', 'wedocs' ) }
              description={ error }
              action={
                <Button onClick={ onRetry }>
                  { __( 'Try again', 'wedocs' ) }
                </Button>
              }
            />
          </Card>
        </PageBody>
      </>
    );
  }

  if ( ! docs?.length ) {
    return (
      <>
        <PageHeader title={ __( 'Docs', 'wedocs' ) } />
        <PageBody>
          <Card className="shadow-card ring-0">
            { docs ? (
              <EmptyState
                icon={ BookOpen }
                title={ __( 'No docs yet', 'wedocs' ) }
                description={ __(
                  'Start with your first doc. Its sections and articles go inside it.',
                  'wedocs'
                ) }
                action={
                  <LinkButton href={ newDocUrl }>
                    <Plus aria-hidden="true" />
                    { __( 'New doc', 'wedocs' ) }
                  </LinkButton>
                }
              />
            ) : (
              <TableSkeleton />
            ) }
          </Card>
        </PageBody>
      </>
    );
  }

  const move: Move = ( section, docId, index ) => {
    const before = layoutOf( docs );
    const order = moveTo( before, section.id, docId, index )[ docId ] ?? [];

    if ( String( order ) !== String( before[ docId ] ) ) {
      onMoveSection?.( section.id, docId, order );
    }

    setMessage(
      sprintf(
        /* translators: 1: title of a section, 2: its place in the list, 3: number of sections, 4: title of a doc. */
        __( '%1$s was moved to position %2$d of %3$d in %4$s.', 'wedocs' ),
        section.title,
        order.indexOf( section.id ) + 1,
        order.length,
        docs.find( ( doc ) => doc.id === docId )?.title ?? ''
      )
    );
  };

  const shown = visibleDocs( docs, search, status, sort );
  const views = {
    docs: shown,
    onOpen: ( { id }: Section ) => setPanel( { id, open: true } ),
    // A search hides sections, and a place between hidden ones cannot be shown.
    onMove: onMoveSection && ! search.trim() ? move : undefined,
  };
  const openDoc = docs.find(
    ( doc ) => doc.id === docIdOf( layoutOf( docs ), panel.id )
  );

  return (
    <>
      <PageHeader
        title={ __( 'Docs', 'wedocs' ) }
        search={ {
          label: __( 'Search docs', 'wedocs' ),
          value: search,
          onChange: setSearch,
        } }
        actions={
          <LinkButton
            variant="outline"
            href={ newDocUrl }
            className="h-12 px-5 text-[15px] font-semibold"
          >
            <Plus aria-hidden="true" className="size-5" />
            { __( 'New doc', 'wedocs' ) }
          </LinkButton>
        }
      >
        <HeaderMenu
          icon={ Funnel }
          label={ __( 'Filter', 'wedocs' ) }
          options={ STATUS_OPTIONS }
          value={ status }
          onChange={ setStatus }
        />
        <span className="ms-auto" />
        <HeaderMenu
          label={ __( 'Sort', 'wedocs' ) }
          options={ SORT_OPTIONS }
          value={ sort }
          onChange={ setSort }
        />
        <ToggleGroup
          aria-label={ __( 'View', 'wedocs' ) }
          value={ [ view ] }
          // Pressing the open view again would leave none.
          onValueChange={ ( [ next ] ) =>
            next && setView( next as typeof view )
          }
          spacing={ 1 }
          className={ `${ HEADER_PILL } shrink-0 px-1.5 hover:bg-muted` }
        >
          <ToggleGroupItem value="board" className={ VIEW_ITEM }>
            { __( 'Board', 'wedocs' ) }
          </ToggleGroupItem>
          <ToggleGroupItem value="list" className={ VIEW_ITEM }>
            { __( 'List', 'wedocs' ) }
          </ToggleGroupItem>
        </ToggleGroup>
      </PageHeader>
      { shown.length === 0 ? (
        <PageBody>
          <Card className="shadow-card ring-0">
            <EmptyState
              icon={ SearchX }
              title={ __( 'No docs match', 'wedocs' ) }
              description={ __(
                'Try another word or another status.',
                'wedocs'
              ) }
            />
          </Card>
        </PageBody>
      ) : null }
      { shown.length && view === 'board' ? (
        <DocsBoard { ...views } onAnnounce={ setMessage } />
      ) : null }
      { shown.length && view === 'list' ? <DocsList { ...views } /> : null }
      <SectionPanel
        open={ panel.open }
        doc={ openDoc }
        section={ openDoc?.sections.find( ( { id } ) => id === panel.id ) }
        onClose={ () => setPanel( { ...panel, open: false } ) }
      />
      <div aria-live="assertive" className="sr-only">
        { message }
      </div>
    </>
  );
}
