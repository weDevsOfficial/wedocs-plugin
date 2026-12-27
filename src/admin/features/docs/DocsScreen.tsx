/**
 * Every doc of the site as a board, a list or cards. It draws what it is given and
 * reports what the user wants; it does not load or save anything.
 */

import { Button, Card } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import {
  ArrowLeft,
  BookOpen,
  Funnel,
  MessageSquareMore,
  Plus,
  SearchX,
  Trash2,
} from 'lucide-react';
import { Fragment, useMemo, useState } from 'react';
import type { JSX } from 'react';
import { useNavigate } from 'react-router-dom';

import { MovesProvider } from '@/shared/board/CardMenu';
import { layoutOf, moveTo } from '@/shared/board/layout';
import type { Move } from '@/shared/board/layout';
import { EmptyState } from '@/shared/components/EmptyState';
import {
  HEADER_ACTION,
  HEADER_PILL,
  HeaderMenu,
} from '@/shared/components/HeaderMenu';
import { HELP, HelpLink } from '@/shared/components/HelpLink';
import { LinkButton } from '@/shared/components/LinkButton';
import { LoadError } from '@/shared/components/LoadError';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { Pager, usePages } from '@/shared/components/Pager';
import { STATUS_LABELS } from '@/shared/components/StatusDot';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { ViewSwitch, useView } from '@/shared/components/ViewSwitch';
import { WhatsNew } from '@/shared/components/WhatsNew';
import { useAnnounce } from '@/shared/hooks/useAnnounce';
import { useBoot } from '@/shared/hooks/useBoot';
import { CAPS, useCan } from '@/shared/hooks/useCan';

import { DocPage, DocTitle } from './DocPage';
import { DocsBoard } from './DocsBoard';
import { DocsGrid } from './DocsGrid';
import { DocsList } from './DocsList';
import { EditingProvider, useEditing } from './editing';
import { matching, toColumns, visibleDocs } from './model';
import type { DocSort, StatusFilter } from './model';
import { SectionPanel } from './SectionPanel';
import type {
  Doc,
  DocStatus,
  EntryActions,
  MoveSection,
  Section,
} from './types';
import { useDocAddress } from './useDocAddress';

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
  /** The doc whose page is open. Left out, the screen shows all docs. */
  readonly docId?: number;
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
  const looks = inHeader ? { className: HEADER_ACTION } : {};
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

function FeedbackLink(): JSX.Element {
  const label = __( 'Feedback', 'wedocs' );

  return (
    <LinkButton
      external
      data-testid="wedocs-docs-feedback"
      href="https://feedback.wedevs.com/b/wedocs"
      variant="ghost"
      size="icon"
      aria-label={ label }
      title={ label }
      className={ `${ HEADER_PILL } size-10 px-0 text-primary` }
    >
      <MessageSquareMore aria-hidden="true" className="size-5 stroke-[1.75]" />
    </LinkButton>
  );
}

export function DocsScreen( {
  actions,
  ...props
}: DocsScreenProps ): JSX.Element {
  const { docId } = props;
  const navigate = useNavigate();
  const own = useMemo(
    () =>
      actions && {
        ...actions,
        // The page of a doc is gone with the doc.
        trash: async ( id: number ) => {
          await actions.trash( id );

          if ( id === docId ) {
            navigate( '/docs' );
          }
        },
      },
    [ actions, docId, navigate ]
  );

  return (
    <EditingProvider docs={ props.docs ?? [] } actions={ own }>
      <Screen { ...props } />
    </EditingProvider>
  );
}

function Screen( {
  docs,
  error,
  onRetry,
  onMoveSection,
  docId,
}: Omit< DocsScreenProps, 'actions' > ): JSX.Element {
  const canCreate = useCan( CAPS.CREATE_DOCS );
  const canEdit = useCan( CAPS.EDIT_DOCS );
  const [ search, setSearch ] = useState( '' );
  const [ status, setStatus ] = useState< StatusFilter >( 'any' );
  const [ sort, setSort ] = useState< DocSort >( 'site' );
  const [ view, setView ] = useView( 'docs', 'cards' );
  const {
    sectionId,
    open: openPanel,
    close: closePanel,
  } = useDocAddress( docs );
  // The section stays in the panel while that closes.
  const [ lastId, setLastId ] = useState( sectionId );
  const [ announcer, announce ] = useAnnounce();

  if ( sectionId && sectionId !== lastId ) {
    setLastId( sectionId );
  }

  const shown = useMemo(
    () => toColumns( visibleDocs( docs ?? [], search, status, sort ) ),
    [ docs, search, status, sort ]
  );
  const counts = useMemo(
    () =>
      Object.fromEntries(
        STATUS_OPTIONS.map( ( [ option ] ) => [
          option,
          visibleDocs( docs ?? [], search, option, 'site' ).length,
        ] )
      ),
    [ docs, search ]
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
    sections.some( ( { id } ) => id === lastId )
  );

  const sectionPanel = (
    <SectionPanel
      open={ Boolean( sectionId ) }
      doc={ openDoc }
      section={ openDoc?.sections.find( ( { id } ) => id === lastId ) }
      onClose={ closePanel }
    />
  );

  if ( docId ) {
    const whole = docs.find( ( { id } ) => id === docId );
    const searching = Boolean( search.trim() );

    return (
      <>
        <PageHeader
          title={ __( 'Docs', 'wedocs' ) }
          back={
            <LinkButton
              data-testid="wedocs-docs-back"
              variant="link"
              to="/docs"
              className="h-8 gap-2 px-0 text-base text-foreground"
            >
              <ArrowLeft aria-hidden="true" className="rtl:rotate-180" />
              { __( 'All Docs', 'wedocs' ) }
            </LinkButton>
          }
          search={
            whole
              ? {
                  label: __( 'Search in this doc', 'wedocs' ),
                  value: search,
                  onChange: setSearch,
                }
              : undefined
          }
        >
          { whole ? <DocTitle doc={ toColumns( [ whole ] )[ 0 ]! } /> : null }
        </PageHeader>
        { whole ? (
          <MovesProvider columns={ toColumns( docs ) } onMove={ onMove }>
            <DocPage
              // What was folded by hand does not hide what a search finds.
              key={ `${ docId }-${ searching }` }
              doc={ toColumns( [ matching( whole, search ) ] )[ 0 ]! }
              searching={ searching }
              onOpen={ openPanel }
            />
          </MovesProvider>
        ) : (
          <PageBody>
            <Card className="shadow-card ring-0">
              <EmptyState
                icon={ SearchX }
                title={ __( 'This doc is not here', 'wedocs' ) }
                description={ __(
                  'It was deleted, or you may not open it.',
                  'wedocs'
                ) }
                action={
                  <LinkButton to="/docs">
                    { __( 'All Docs', 'wedocs' ) }
                  </LinkButton>
                }
              />
            </Card>
          </PageBody>
        ) }
        { sectionPanel }
        { announcer }
      </>
    );
  }

  return (
    <>
      <PageHeader
        title={ __( 'All Docs', 'wedocs' ) }
        search={ {
          label: __( 'Search docs', 'wedocs' ),
          value: search,
          onChange: setSearch,
        } }
        aside={
          <span className="flex gap-2">
            <WhatsNew
              slim
              className="flex size-10 items-center justify-center rounded-md border border-input bg-card text-primary outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
            />
            <FeedbackLink />
          </span>
        }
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
          { shown.length && view === 'cards' ? (
            <DocsGrid
              docs={ pages.rows }
              all={ docs.map( ( { id } ) => id ) }
              sortable={
                sort === 'site' && status === 'any' && ! search.trim()
              }
            />
          ) : null }
          { shown.length && view === 'board' ? (
            <DocsBoard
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
        className="shrink-0 border-t px-5 py-2.5 md:px-6.5"
      />
      { sectionPanel }
      { announcer }
    </>
  );
}
