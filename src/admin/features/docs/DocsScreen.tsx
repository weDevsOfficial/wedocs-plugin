/**
 * Every doc of the site as a board, a list or cards. It draws what it is given and
 * reports what the user wants; it does not load or save anything.
 */

import { Button, Card } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { BookOpen, Funnel, Plus, SearchX, Trash2 } from 'lucide-react';
import { Fragment, useCallback, useMemo, useState } from 'react';
import type { JSX } from 'react';

import { MovesProvider } from '@/shared/board/CardMenu';
import { layoutOf, moveTo } from '@/shared/board/layout';
import type { Move } from '@/shared/board/layout';
import { EmptyState } from '@/shared/components/EmptyState';
import { HEADER_PILL, HeaderMenu } from '@/shared/components/HeaderMenu';
import { HELP, HelpLink } from '@/shared/components/HelpLink';
import { LinkButton } from '@/shared/components/LinkButton';
import { LoadError } from '@/shared/components/LoadError';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { Pager, usePages } from '@/shared/components/Pager';
import { STATUS_LABELS } from '@/shared/components/StatusDot';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { ViewSwitch, useView } from '@/shared/components/ViewSwitch';
import { useAnnounce } from '@/shared/hooks/useAnnounce';
import { useBoot } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';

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
  /** Post ID of the doc to show alone, until the user searches. */
  readonly only?: number;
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
 * Asks for a title. Where nothing can be saved here, it opens the editor of
 * WordPress. Not there for a user who may not start a doc.
 * @param root0
 * @param root0.inHeader
 */
function NewDocButton( {
  inHeader = false,
}: {
  readonly inHeader?: boolean;
} ): JSX.Element | null {
  const canCreate = useCan( CAPS.CREATE_DOCS );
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

  if ( ! canCreate ) {
    return null;
  }

  return editing ? (
    <Button
      data-testid="wedocs-docs-new"
      { ...looks }
      onClick={ () => editing.create( 'doc', 0 ) }
    >
      { label }
    </Button>
  ) : (
    <LinkButton data-testid="wedocs-docs-new" { ...looks } href={ newDocUrl }>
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
  only,
  error,
  onRetry,
  onMoveSection,
}: Omit< DocsScreenProps, 'actions' > ): JSX.Element {
  const canCreate = useCan( CAPS.CREATE_DOCS );
  const canEdit = useCan( CAPS.EDIT_DOCS );
  const [ typed, setSearch ] = useState< string >();
  const search = typed ?? '';
  const alone =
    typed === undefined ? docs?.find( ( { id } ) => id === only ) : undefined;
  const listed = useMemo(
    () => ( alone ? [ alone ] : docs ?? [] ),
    [ alone, docs ]
  );
  const [ status, setStatus ] = useState< StatusFilter >( 'any' );
  const [ sort, setSort ] = useState< DocSort >( 'site' );
  const [ view, setView ] = useView( 'docs' );
  const [ panel, setPanel ] = useState( { id: 0, open: false } );
  const [ announcer, announce ] = useAnnounce();
  const openPanel = useCallback(
    ( { id }: Section ) => setPanel( { id, open: true } ),
    []
  );
  const shown = useMemo(
    () => toColumns( visibleDocs( listed, search, status, sort ) ),
    [ listed, search, status, sort ]
  );
  const counts = useMemo(
    () =>
      Object.fromEntries(
        STATUS_OPTIONS.map( ( [ option ] ) => [
          option,
          visibleDocs( listed, search, option, 'site' ).length,
        ] )
      ),
    [ listed, search ]
  );
  const pages = usePages( shown, `${ status } ${ sort } ${ search }` );

  const trash = canEdit ? (
    <LinkButton
      data-testid="wedocs-docs-trash"
      variant="ghost"
      className={ HEADER_PILL }
      to="/trash"
    >
      <Trash2 aria-hidden="true" />
      { __( 'Trash', 'wedocs' ) }
    </LinkButton>
  ) : null;

  if ( ! docs && error ) {
    return (
      <>
        <PageHeader title={ __( 'Docs', 'wedocs' ) } />
        <PageBody>
          <Card className="shadow-card ring-0">
            <LoadError
              title={ __( 'The docs could not be loaded', 'wedocs' ) }
              message={ error }
              onRetry={ onRetry }
            />
          </Card>
        </PageBody>
      </>
    );
  }

  if ( ! docs?.length ) {
    return (
      <>
        <PageHeader title={ __( 'Docs', 'wedocs' ) }>
          { /* The only doc can be in there. */ }
          { docs ? trash : null }
        </PageHeader>
        <PageBody>
          <Card className="shadow-card ring-0">
            { docs ? (
              <EmptyState
                icon={ BookOpen }
                title={
                  canCreate
                    ? __( 'No docs yet', 'wedocs' )
                    : __( 'No docs for you', 'wedocs' )
                }
                description={
                  canCreate
                    ? __(
                        'Start with your first doc. Its sections and articles go inside it.',
                        'wedocs'
                      )
                    : __(
                        'Docs show here once an administrator lets you edit one.',
                        'wedocs'
                      )
                }
                action={
                  canCreate ? (
                    <div className="flex flex-col items-center gap-4">
                      <NewDocButton />
                      <HelpLink to={ HELP.createDoc }>
                        { __( 'How to create a doc', 'wedocs' ) }
                      </HelpLink>
                    </div>
                  ) : null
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

    announce(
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

  // A search hides sections, and a place between hidden ones cannot be shown.
  const onMove = onMoveSection && ! search.trim() ? move : undefined;
  const openDoc = docs.find( ( { sections } ) =>
    sections.some( ( { id } ) => id === panel.id )
  );

  return (
    <>
      <PageHeader
        title={ __( 'Docs', 'wedocs' ) }
        search={ {
          label: __( 'Search docs', 'wedocs' ),
          value: alone?.title ?? search,
          onChange: setSearch,
        } }
        actions={ <NewDocButton inHeader /> }
      >
        <HeaderMenu
          testId="wedocs-docs-filter"
          icon={ Funnel }
          label={ __( 'Filter', 'wedocs' ) }
          options={ STATUS_OPTIONS }
          counts={ counts }
          value={ status }
          onChange={ setStatus }
        />
        <span className="ms-auto" />
        { trash }
        <HeaderMenu
          testId="wedocs-docs-sort"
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
              action={
                <Button
                  data-testid="wedocs-show-all"
                  variant="outline"
                  onClick={ () => {
                    setSearch( '' );
                    setStatus( 'any' );
                  } }
                >
                  { __( 'Show all docs', 'wedocs' ) }
                </Button>
              }
            />
          </Card>
        </PageBody>
      ) : null }
      <MovesProvider columns={ shown } onMove={ onMove }>
        { /* Another page starts at its first doc, not where the last one was scrolled to. */ }
        <Fragment key={ `page-${ pages.page }` }>
          { shown.length && view !== 'list' ? (
            <DocsBoard
              view={ view }
              docs={ pages.rows }
              onOpen={ openPanel }
              onMove={ onMove }
              onAnnounce={ announce }
            />
          ) : null }
          { shown.length && view === 'list' ? (
            <DocsList docs={ pages.rows } onOpen={ openPanel } />
          ) : null }
        </Fragment>
      </MovesProvider>
      <Pager
        { ...pages }
        label={ __( 'Pages of docs', 'wedocs' ) }
        className="shrink-0 border-t px-5 py-2.5 md:px-7.5"
      />
      <SectionPanel
        open={ panel.open }
        doc={ openDoc }
        section={ openDoc?.sections.find( ( { id } ) => id === panel.id ) }
        onClose={ () => setPanel( { ...panel, open: false } ) }
      />
      { announcer }
    </>
  );
}
