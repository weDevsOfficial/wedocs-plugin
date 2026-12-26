/**
 * What was moved to Trash from the docs, to bring back or to delete for good.
 * It draws what it is given and reports what the user wants; it does not load
 * or save anything.
 */

import { Button, Card, toast } from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ArrowLeft, SearchX, Trash2 } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import type { JSX, ReactNode } from 'react';

import { ConfirmDialog } from '@/shared/components/ConfirmDialog';
import { EmptyState } from '@/shared/components/EmptyState';
import { HEADER_PILL } from '@/shared/components/HeaderMenu';
import { LinkButton } from '@/shared/components/LinkButton';
import { LoadError } from '@/shared/components/LoadError';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { Pager, usePages } from '@/shared/components/Pager';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { day } from '@/shared/utils/dates';
import { count } from '@/shared/utils/numbers';
import type { ApiError } from '@/shared/utils/request';
import type { TrashEntry } from '@/stores/trash';

interface TrashScreenProps {
  /** The latest first. Left out while they load. */
  readonly entries?: readonly TrashEntry[];
  /** Why they could not be loaded. Shown while there are no entries to show. */
  readonly error?: string;
  readonly onRetry: () => void;
  /** These reject with an `ApiError`. */
  readonly onRestore: ( id: number ) => Promise< void >;
  readonly onDelete: ( id: number ) => Promise< void >;
  readonly onEmpty: () => Promise< void >;
}

const TYPES = {
  doc: __( 'Doc', 'wedocs' ),
  section: __( 'Section', 'wedocs' ),
  article: __( 'Article', 'wedocs' ),
} as const;

// What it is, and where it was.
function placeOf( { type, parent }: TrashEntry ): string {
  if ( ! parent || parent.title === null ) {
    return TYPES[ type ];
  }

  return parent.trashed
    ? sprintf(
        /* translators: 1: "Section" or "Article", 2: title of the doc or section it was in. */
        __( '%1$s in %2$s, which is in Trash, too', 'wedocs' ),
        TYPES[ type ],
        parent.title
      )
    : sprintf(
        /* translators: 1: "Section" or "Article", 2: title of the doc or section it was in. */
        __( '%1$s in %2$s', 'wedocs' ),
        TYPES[ type ],
        parent.title
      );
}

function Row( {
  entry,
  onRestore,
  onDelete,
}: {
  readonly entry: TrashEntry;
  readonly onRestore: () => Promise< void >;
  readonly onDelete: () => void;
} ): JSX.Element {
  const [ busy, setBusy ] = useState( false );
  const title = useId();
  const { id, entries, trashed_at: trashedAt, deleted_at: deletedAt } = entry;

  return (
    <li
      data-testid={ `wedocs-trash-row-${ id }` }
      className="flex flex-col gap-3 border-b px-4 py-4 last:border-b-0 md:px-5 lg:flex-row lg:items-center lg:gap-5"
    >
      <div className="min-w-0 flex-1 text-[13px] leading-5 text-muted-foreground [overflow-wrap:anywhere]">
        <h2
          id={ title }
          className="inline text-[15px] font-medium text-foreground"
        >
          { entry.title }
        </h2>{ ' ' }
        { entries ? (
          <span className="whitespace-nowrap">
            { sprintf(
              /* translators: %s: number of sections and articles that are in Trash with a doc. */
              _n( 'and %s entry', 'and %s entries', entries, 'wedocs' ),
              count( entries )
            ) }
          </span>
        ) : null }
        <p className="mt-1">{ placeOf( entry ) }</p>
        { trashedAt && deletedAt ? (
          <p>
            { sprintf(
              /* translators: 1: date, 2: date. */
              __(
                'Moved to Trash on %1$s. Deleted for good after %2$s.',
                'wedocs'
              ),
              day( trashedAt ),
              day( deletedAt )
            ) }
          </p>
        ) : null }
      </div>
      <div className="flex shrink-0 flex-wrap gap-2">
        <Button
          data-testid={ `wedocs-trash-restore-${ id }` }
          variant="outline"
          size="sm"
          aria-describedby={ title }
          disabled={ busy }
          onClick={ () => {
            setBusy( true );
            void onRestore().finally( () => setBusy( false ) );
          } }
        >
          { busy ? __( 'Restoring…', 'wedocs' ) : __( 'Restore', 'wedocs' ) }
        </Button>
        <Button
          data-testid={ `wedocs-trash-delete-${ id }` }
          variant="outline-destructive"
          size="sm"
          aria-describedby={ title }
          disabled={ busy }
          onClick={ onDelete }
        >
          { __( 'Delete permanently', 'wedocs' ) }
        </Button>
      </div>
    </li>
  );
}

// Asks before something is deleted for good, and says how much.
function DeleteDialog( {
  entry,
  total,
  onDelete,
  ...dialog
}: {
  readonly open: boolean;
  /** Left out, it is everything. */
  readonly entry?: TrashEntry;
  /** Entries in Trash, with what went along. */
  readonly total: number;
  readonly onDelete: () => Promise< void >;
  readonly onClose: () => void;
  readonly finalFocus: () => HTMLElement | boolean | null;
} ): JSX.Element {
  const [ busy, setBusy ] = useState( false );
  const along = entry?.entries ?? 0;
  let consequence: string = __( 'This cannot be undone.', 'wedocs' );

  if ( ! entry ) {
    consequence = sprintf(
      /* translators: %s: number of docs, sections and articles. */
      _n(
        '%s entry is deleted for good. This cannot be undone.',
        '%s entries are deleted for good. This cannot be undone.',
        total,
        'wedocs'
      ),
      count( total )
    );
  } else if ( along ) {
    consequence = sprintf(
      /* translators: %s: number of sections and articles. */
      _n(
        'The %s entry that went to Trash with it is deleted, too. This cannot be undone.',
        'The %s entries that went to Trash with it are deleted, too. This cannot be undone.',
        along,
        'wedocs'
      ),
      count( along )
    );
  }

  const label = entry
    ? __( 'Delete permanently', 'wedocs' )
    : __( 'Empty Trash', 'wedocs' );

  return (
    <ConfirmDialog
      { ...dialog }
      title={
        entry
          ? sprintf(
              /* translators: %s: title of a doc, a section or an article. */
              __( 'Delete “%s” permanently?', 'wedocs' ),
              entry.title
            )
          : __( 'Empty Trash?', 'wedocs' )
      }
      description={ consequence }
      confirm={ busy ? __( 'Deleting…', 'wedocs' ) : label }
      destructive
      busy={ busy }
      onConfirm={ () => {
        setBusy( true );
        onDelete()
          .then( () => {
            toast.success(
              entry
                ? __( 'Deleted permanently.', 'wedocs' )
                : __( 'Trash emptied.', 'wedocs' )
            );
            dialog.onClose();
          } )
          .catch( ( { message }: ApiError ) => toast.error( message ) )
          .finally( () => setBusy( false ) );
      } }
    />
  );
}

export function TrashScreen( {
  entries,
  error,
  onRetry,
  onRestore,
  onDelete,
  onEmpty,
}: TrashScreenProps ): JSX.Element {
  const [ search, setSearch ] = useState( '' );
  // The entry stays while its dialog closes.
  const [ dialog, setDialog ] = useState< {
    readonly open: boolean;
    readonly entry?: TrashEntry;
  } >( { open: false } );
  const list = useRef< HTMLDivElement >( null );
  const words = search.trim().toLocaleLowerCase();
  const shown = ( entries ?? [] ).filter( ( { title } ) =>
    title.toLocaleLowerCase().includes( words )
  );
  const pages = usePages( shown, search );
  // Gone once it was deleted, here or by somebody else: nothing is left to ask about.
  const isThere = dialog.entry
    ? entries?.some( ( { id } ) => id === dialog.entry?.id )
    : entries?.length;

  let instead: ReactNode = null;

  if ( ! entries ) {
    instead = error ? (
      <LoadError
        title={ __( 'The Trash could not be loaded', 'wedocs' ) }
        message={ error }
        onRetry={ onRetry }
      />
    ) : (
      <TableSkeleton />
    );
  } else if ( ! entries.length ) {
    instead = (
      <EmptyState
        icon={ Trash2 }
        title={ __( 'Trash is empty', 'wedocs' ) }
        description={ __(
          'Docs, sections and articles you move to Trash show here.',
          'wedocs'
        ) }
      />
    );
  } else if ( ! shown.length ) {
    instead = (
      <EmptyState
        icon={ SearchX }
        title={ __( 'Nothing in Trash matches', 'wedocs' ) }
        description={ __( 'Try another word.', 'wedocs' ) }
        action={
          <Button
            data-testid="wedocs-show-all"
            variant="outline"
            onClick={ () => setSearch( '' ) }
          >
            { __( 'Show everything in Trash', 'wedocs' ) }
          </Button>
        }
      />
    );
  }

  return (
    <>
      <PageHeader
        title={ __( 'Trash', 'wedocs' ) }
        search={
          entries?.length
            ? {
                label: __( 'Search Trash', 'wedocs' ),
                value: search,
                onChange: setSearch,
              }
            : undefined
        }
        actions={
          entries?.length ? (
            <Button
              data-testid="wedocs-trash-empty"
              variant="outline-destructive"
              className="h-12 px-5 text-[15px] font-semibold"
              onClick={ () => setDialog( { open: true } ) }
            >
              <Trash2 aria-hidden="true" className="size-5" />
              { __( 'Empty Trash', 'wedocs' ) }
            </Button>
          ) : null
        }
      >
        <LinkButton
          data-testid="wedocs-trash-back"
          variant="ghost"
          className={ HEADER_PILL }
          to="/"
        >
          <ArrowLeft aria-hidden="true" className="rtl:rotate-180" />
          { __( 'Back to Docs', 'wedocs' ) }
        </LinkButton>
      </PageHeader>
      { /* Another page starts at its first row, not where the last one was scrolled to. */ }
      <PageBody key={ `page-${ pages.page }` }>
        <div ref={ list } tabIndex={ -1 } className="outline-none">
          <Card className="gap-0 py-0 shadow-card ring-0">
            { instead ?? (
              <ul data-testid="wedocs-trash-list">
                { pages.rows.map( ( entry ) => (
                  <Row
                    key={ entry.id }
                    entry={ entry }
                    onRestore={ () =>
                      onRestore( entry.id ).then(
                        () => {
                          toast.success( __( 'Restored.', 'wedocs' ) );
                          // The button went away with its row.
                          list.current?.focus();
                        },
                        ( { message }: ApiError ) => {
                          toast.error( message );
                        }
                      )
                    }
                    onDelete={ () => setDialog( { open: true, entry } ) }
                  />
                ) ) }
              </ul>
            ) }
          </Card>
        </div>
      </PageBody>
      <Pager
        { ...pages }
        label={ __( 'Pages of the Trash', 'wedocs' ) }
        className="shrink-0 border-t px-5 py-2.5 md:px-7.5"
      />
      <DeleteDialog
        open={ dialog.open && Boolean( isThere ) }
        entry={ dialog.entry }
        total={ ( entries ?? [] ).reduce(
          ( sum, entry ) => sum + 1 + entry.entries,
          0
        ) }
        onDelete={ () =>
          dialog.entry ? onDelete( dialog.entry.id ) : onEmpty()
        }
        onClose={ () => setDialog( { ...dialog, open: false } ) }
        finalFocus={ () => Boolean( isThere ) || list.current }
      />
    </>
  );
}
