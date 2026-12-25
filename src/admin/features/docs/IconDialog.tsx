/** The dialog that gives a doc or a section an icon, or takes it away. */

import {
  Button,
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  InputGroup,
  InputGroupAddon,
  InputGroupInput,
  ToggleGroup,
  ToggleGroupItem,
  toast,
} from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __, _n, sprintf } from '@wordpress/i18n';
import { CircleAlert, Search, SearchX } from 'lucide-react';
import { useId, useState } from 'react';
import type { JSX, KeyboardEvent } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { useLeaveGuard } from '@/shared/hooks/useLeaveGuard';
import type { ApiError } from '@/shared/utils/request';
import { docsStore } from '@/stores/docs';

import { findIcons, setOf } from './model';
import type { IconSet } from './model';
import { Drawing, EntryIcon } from './parts';
import type { Entry, EntryActions } from './types';

const SETS: readonly ( readonly [ IconSet, string ] )[] = [
  [ 'lucide', 'Lucide' ],
  [ 'hugeicons', 'Hugeicons' ],
];

// The next doc most likely gets an icon of the same set.
const LAST_SET = 'wedocs-icon-set';

function lastSet(): IconSet {
  try {
    return window.localStorage.getItem( LAST_SET ) === 'hugeicons'
      ? 'hugeicons'
      : 'lucide';
  } catch {
    return 'lucide';
  }
}

interface IconDialogProps {
  readonly open: boolean;
  readonly entry: Entry;
  readonly onSave: EntryActions[ 'save' ];
  readonly onClose: () => void;
}

// The group moves with the left and right arrows itself; up and down go to the
// icon in the next row.
function moveByRow( event: KeyboardEvent< HTMLElement > ): void {
  const step = { ArrowUp: -1, ArrowDown: 1 }[ event.key ];

  if ( ! step ) {
    return;
  }

  event.preventDefault();
  const group = event.currentTarget;
  const columns = window
    .getComputedStyle( group )
    .gridTemplateColumns.split( ' ' ).length;
  const icons = [ ...group.children ] as HTMLElement[];

  icons[
    icons.indexOf( event.target as HTMLElement ) + step * columns
  ]?.focus();
}

const showChosen = ( box: HTMLElement | null ): void =>
  box
    ?.querySelector( '[aria-pressed="true"]' )
    ?.scrollIntoView( { block: 'nearest' } );

export function IconDialog( {
  open,
  entry,
  onSave,
  onClose,
}: IconDialogProps ): JSX.Element {
  const current = entry.icon ?? '';
  const [ picked, setPicked ] = useState( current );
  const [ set, setSet ] = useState( () =>
    current ? setOf( current ) : lastSet()
  );
  const [ search, setSearch ] = useState( '' );
  // The icon that is being saved, empty while it is removed.
  const [ saving, setSaving ] = useState< string >();
  const [ error, setError ] = useState( '' );
  const searchId = useId();
  const { icons, problem } = useSelect( ( select ) => {
    const { getIcons, getResolutionError } = select( docsStore );

    return {
      icons: getIcons(),
      problem: getResolutionError( 'getIcons' ) as ApiError | undefined,
    };
  }, [] );
  const { invalidateResolution } = useDispatch( docsStore );
  const isBusy = saving !== undefined;
  const isDirty = picked !== current;
  const [ question, leave ] = useLeaveGuard( open && isDirty, onClose );
  const found = icons && findIcons( icons, set, search );

  const save = ( icon: string ) => {
    setSaving( icon );
    setError( '' );
    onSave( entry.id, { icon } )
      .then( () => {
        toast.success(
          icon ? __( 'Icon saved.', 'wedocs' ) : __( 'Icon removed.', 'wedocs' )
        );
        if ( icon ) {
          try {
            window.localStorage.setItem( LAST_SET, setOf( icon ) );
          } catch {
            // Storage is switched off.
          }
        }

        onClose();
      } )
      .catch( ( { message }: ApiError ) => setError( message ) )
      .finally( () => setSaving( undefined ) );
  };

  return (
    <Dialog
      open={ open }
      // A click beside it must not throw away what was chosen.
      disablePointerDismissal
      onOpenChange={ ( next ) => next || isBusy || leave() }
    >
      <DialogContent
        data-testid="wedocs-form"
        showCloseButton={ false }
        className="max-h-[calc(100dvh-2*var(--wp-admin--admin-bar--height,0px)-1rem)] max-w-[calc(100%-2rem)] overflow-y-auto bg-card text-[15px] sm:max-w-lg"
      >
        <DialogHeader>
          <DialogTitle className="flex items-start gap-2.5 text-start text-xl leading-7">
            { /* A search can hide the chosen one below. */ }
            <EntryIcon name={ picked } className="mt-0.5 size-6 text-primary" />
            <span className="line-clamp-3 min-w-0 [overflow-wrap:anywhere]">
              { sprintf(
                /* translators: %s: title of a doc or a section. */
                __( 'Icon for %s', 'wedocs' ),
                entry.title
              ) }
            </span>
          </DialogTitle>
        </DialogHeader>
        <ToggleGroup
          aria-label={ __( 'Icon set', 'wedocs' ) }
          value={ [ set ] }
          // Pressing the open one again would leave none.
          onValueChange={ ( [ next ] ) => next && setSet( next as IconSet ) }
          spacing={ 1 }
          className="w-full rounded-xl bg-muted p-1"
        >
          { SETS.map( ( [ name, label ] ) => (
            <ToggleGroupItem
              data-testid={ `wedocs-form-set-${ name }` }
              key={ name }
              value={ name }
              className="h-9 flex-1 rounded-lg text-sm text-muted-foreground aria-pressed:bg-card aria-pressed:text-foreground aria-pressed:shadow-card"
            >
              { label }
            </ToggleGroupItem>
          ) ) }
        </ToggleGroup>
        <InputGroup className="h-11 rounded-xl">
          <InputGroupAddon className="ps-3.5 pe-1">
            <Search aria-hidden="true" className="size-4.5" />
          </InputGroupAddon>
          <InputGroupInput
            data-testid="wedocs-form-search"
            id={ searchId }
            type="search"
            aria-label={ __( 'Search icons', 'wedocs' ) }
            placeholder={ __( 'Search icons, for example “money”', 'wedocs' ) }
            value={ search }
            onChange={ ( event ) => setSearch( event.target.value ) }
            className="h-full text-sm"
          />
        </InputGroup>
        <div className="-mx-1 h-72 max-h-[42dvh] overflow-y-auto">
          { problem && ! icons ? (
            <EmptyState
              size="compact"
              role="alert"
              icon={ CircleAlert }
              title={ __( 'The icons could not be loaded', 'wedocs' ) }
              description={ problem.message }
              action={
                <Button
                  data-testid="wedocs-retry"
                  onClick={ () => void invalidateResolution( 'getIcons', [] ) }
                >
                  { __( 'Try again', 'wedocs' ) }
                </Button>
              }
            />
          ) : null }
          { ! problem && ! icons ? <TableSkeleton rows={ 5 } /> : null }
          { found?.length ? (
            <div ref={ showChosen }>
              <ToggleGroup
                // Other icons: the Tab key starts at the chosen or the first one again.
                key={ `${ set } ${ search }` }
                aria-label={ __( 'Icons', 'wedocs' ) }
                value={ [ picked ] }
                // Pressing the chosen one again would leave none.
                onValueChange={ ( [ next ] ) => next && setPicked( next ) }
                onKeyDown={ moveByRow }
                spacing={ 1 }
                className="grid w-full grid-cols-6 p-1 sm:grid-cols-9"
              >
                { found.map( ( { name, shapes } ) => (
                  <ToggleGroupItem
                    data-testid={ `wedocs-icon-${ name }` }
                    key={ name }
                    value={ name }
                    aria-label={ name.replace( `${ set }:`, '' ) }
                    title={ name.replace( `${ set }:`, '' ) }
                    className="aspect-square h-auto scroll-m-1 rounded-lg text-muted-foreground aria-pressed:bg-primary/10 aria-pressed:text-primary aria-pressed:ring-1 aria-pressed:ring-primary"
                  >
                    <Drawing shapes={ shapes } className="size-5.5" />
                  </ToggleGroupItem>
                ) ) }
              </ToggleGroup>
            </div>
          ) : null }
          { found?.length === 0 ? (
            <EmptyState
              size="compact"
              icon={ SearchX }
              title={ __( 'No icons match', 'wedocs' ) }
              description={ __( 'Try another word.', 'wedocs' ) }
              action={
                <Button
                  data-testid="wedocs-form-search-clear"
                  variant="outline"
                  onClick={ () => {
                    setSearch( '' );
                    document.getElementById( searchId )?.focus();
                  } }
                >
                  { __( 'Clear the search', 'wedocs' ) }
                </Button>
              }
            />
          ) : null }
        </div>
        <p role="status" className="sr-only">
          { found
            ? sprintf(
                /* translators: %d: number of icons. */
                _n( '%d icon', '%d icons', found.length, 'wedocs' ),
                found.length
              )
            : '' }
        </p>
        <p role="alert" className="text-sm text-destructive empty:hidden">
          { error }
        </p>
        <DialogFooter>
          { current ? (
            <Button
              data-testid="wedocs-form-remove"
              variant="outline"
              disabled={ isBusy }
              onClick={ () => save( '' ) }
              className="sm:me-auto"
            >
              { saving === ''
                ? __( 'Removing…', 'wedocs' )
                : __( 'Remove icon', 'wedocs' ) }
            </Button>
          ) : null }
          <Button
            data-testid="wedocs-form-cancel"
            variant="outline"
            disabled={ isBusy }
            onClick={ onClose }
          >
            { __( 'Cancel', 'wedocs' ) }
          </Button>
          <Button
            data-testid="wedocs-form-save"
            disabled={ isBusy || ! isDirty }
            onClick={ () => save( picked ) }
          >
            { saving
              ? __( 'Saving…', 'wedocs' )
              : __( 'Use this icon', 'wedocs' ) }
          </Button>
        </DialogFooter>
        { question }
      </DialogContent>
    </Dialog>
  );
}
