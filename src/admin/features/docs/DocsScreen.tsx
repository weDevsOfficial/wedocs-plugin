/**
 * Every doc of the site as a board, a list or cards. It draws what it is given and
 * reports what the user wants; it does not load or save anything.
 */

import { Button, Card } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { BookOpen, CircleAlert, Funnel, Plus, SearchX } from 'lucide-react';
import { useState } from 'react';
import type { JSX } from 'react';

import { layoutOf, moveTo } from '@/shared/board/layout';
import type { Move } from '@/shared/board/layout';
import { EmptyState } from '@/shared/components/EmptyState';
import { HeaderMenu } from '@/shared/components/HeaderMenu';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { STATUS_LABELS } from '@/shared/components/StatusDot';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { ViewSwitch, useView } from '@/shared/components/ViewSwitch';
import { useBoot } from '@/shared/hooks/useBoot';

import { DocsBoard } from './DocsBoard';
import { DocsList } from './DocsList';
import { EditingProvider, useEditing } from './editing';
import { toColumns, visibleDocs } from './model';
import type { DocSort, StatusFilter } from './model';
import { SectionPanel } from './SectionPanel';
import type {
  Doc,
  DocStatus,
  EntryActions,
  MoveSection,
  Section,
} from './types';

interface DocsScreenProps {
  /** Every doc in the order of the site. Left out while they load. */
  readonly docs?: readonly Doc[];
  /** Why they could not be loaded. Shown while there are no docs to show. */
  readonly error?: string;
  readonly onRetry?: () => void;
  /** Left out, sections cannot be moved. */
  readonly onMoveSection?: MoveSection;
  /** Left out, the docs can only be looked at. */
  readonly actions?: EntryActions;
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

/**
 * Asks for a title. Where nothing can be saved here, it opens the editor of WordPress.
 * @param root0
 * @param root0.inHeader
 */
function NewDocButton( {
  inHeader = false,
}: {
  readonly inHeader?: boolean;
} ): JSX.Element {
  const editing = useEditing();
  const newDocUrl = `${ useBoot().urls.admin }post-new.php?post_type=docs`;
  const looks = inHeader
    ? ( {
        variant: 'outline',
        className: 'h-12 px-5 text-[15px] font-semibold',
      } as const )
    : {};
  const label = (
    <>
      <Plus aria-hidden="true" className={ inHeader ? 'size-5' : undefined } />
      { __( 'New doc', 'wedocs' ) }
    </>
  );

  return editing ? (
    <Button { ...looks } onClick={ () => editing.create( 'doc', 0 ) }>
      { label }
    </Button>
  ) : (
    <LinkButton { ...looks } href={ newDocUrl }>
      { label }
    </LinkButton>
  );
}

export function DocsScreen( {
  actions,
  ...props
}: DocsScreenProps ): JSX.Element {
  return (
    <EditingProvider docs={ props.docs ?? [] } actions={ actions }>
      <Screen { ...props } />
    </EditingProvider>
  );
}

function Screen( {
  docs,
  error,
  onRetry,
  onMoveSection,
}: Omit< DocsScreenProps, 'actions' > ): JSX.Element {
  const [ search, setSearch ] = useState( '' );
  const [ status, setStatus ] = useState< StatusFilter >( 'any' );
  const [ sort, setSort ] = useState< DocSort >( 'site' );
  const [ view, setView ] = useView( 'docs' );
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
                action={ <NewDocButton /> }
              />
            ) : (
              <TableSkeleton />
            ) }
          </Card>
        </PageBody>
      </>
    );
  }

  const move: Move< Section > = ( section, columnId, index ) => {
    // The columns are the docs, and their ids the ids of the docs.
    const docId = Number( columnId );
    const before = layoutOf( toColumns( docs ) );
    const order = (
      moveTo( before, section.id, docId, index )[ docId ] ?? []
    ).map( Number );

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
    docs: toColumns( shown ),
    onOpen: ( { id }: Section ) => setPanel( { id, open: true } ),
    // A search hides sections, and a place between hidden ones cannot be shown.
    onMove: onMoveSection && ! search.trim() ? move : undefined,
  };
  const openDoc = docs.find( ( { sections } ) =>
    sections.some( ( { id } ) => id === panel.id )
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
        actions={ <NewDocButton inHeader /> }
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
        <ViewSwitch view={ view } onChange={ setView } />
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
      { shown.length && view !== 'list' ? (
        <DocsBoard { ...views } view={ view } onAnnounce={ setMessage } />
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
