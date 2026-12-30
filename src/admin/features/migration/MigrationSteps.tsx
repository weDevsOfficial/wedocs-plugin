/** A migration from what is there to move to the finished one. */

import {
  Alert,
  AlertDescription,
  Button,
  Input,
  Progress,
  ProgressIndicator,
  ProgressTrack,
} from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ArrowRightLeft, CircleAlert, CircleCheck, Folder } from 'lucide-react';
import { useId, useState } from 'react';
import type { JSX } from 'react';

import { ConfirmDialog } from '@/shared/components/ConfirmDialog';
import { EmptyState } from '@/shared/components/EmptyState';
import { HELP, HelpLink } from '@/shared/components/HelpLink';
import { LinkButton } from '@/shared/components/LinkButton';
import { count, percent } from '@/shared/utils/numbers';
import type { Migration } from '@/stores/migration';

interface MigrationStepsProps {
  readonly migration: Migration;
  /** What stopped the last request. */
  readonly error?: string;
  /** Gets the title of the doc that takes everything. */
  readonly onStart: ( title: string ) => void;
  /** Loads how far it is, and goes on when it is running. */
  readonly onRetry: () => void;
}

const articles = ( number: number ): string =>
  sprintf(
    /* translators: %s: number of articles. */
    _n( '%s article', '%s articles', number, 'wedocs' ),
    count( number )
  );

const sections = ( number: number ): string =>
  sprintf(
    /* translators: %s: number of sections. */
    _n( '%s section', '%s sections', number, 'wedocs' ),
    count( number )
  );

function Problem( {
  error,
  action,
  onRetry,
}: {
  readonly error: string;
  readonly action: string;
  readonly onRetry: () => void;
} ): JSX.Element {
  return (
    <Alert variant="destructive" className="mb-6 text-start">
      <CircleAlert aria-hidden="true" className="text-destructive" />
      <AlertDescription className="flex flex-wrap items-center justify-between gap-3">
        <span className="text-foreground">{ error }</span>
        <Button
          data-testid="wedocs-retry"
          variant="outline"
          size="sm"
          onClick={ onRetry }
        >
          { action }
        </Button>
      </AlertDescription>
    </Alert>
  );
}

function Ready( {
  migration: { categories, parent, source },
  error,
  onStart,
  onRetry,
}: MigrationStepsProps ): JSX.Element {
  const [ title, setTitle ] = useState< string >(
    __( 'Untitled Docs', 'wedocs' )
  );
  const [ asking, setAsking ] = useState( false );
  const field = useId();
  const total = categories.reduce( ( sum, { articles: own } ) => sum + own, 0 );
  const summary = sprintf(
    /* translators: 1: for example "3 sections", 2: for example "12 articles". */
    __( '%1$s with %2$s', 'wedocs' ),
    sections( categories.length ),
    articles( total )
  );

  return (
    <div className="p-6">
      { error ? (
        <Problem
          error={ error }
          action={ __( 'Check again', 'wedocs' ) }
          onRetry={ onRetry }
        />
      ) : null }
      <h2 className="text-lg font-semibold">
        { sprintf(
          /* translators: %s: name of another documentation plugin. */
          __( 'Move your docs from %s', 'wedocs' ),
          source
        ) }
      </h2>
      <p className="mt-1">
        <HelpLink to={ HELP.migration }>
          { __( 'How the migration works', 'wedocs' ) }
        </HelpLink>
      </p>
      <ul className="mt-3 max-w-2xl list-disc space-y-1.5 ps-5 text-sm leading-6">
        <li>
          { __(
            'Each category becomes a section, and its articles move into it. They keep their text and their date.',
            'wedocs'
          ) }
        </li>
        <li>
          { __(
            'Only articles with a category move. Give the others one first.',
            'wedocs'
          ) }
        </li>
        <li>
          { sprintf(
            /* translators: %s: name of another documentation plugin. */
            __( '%s is turned off when everything is over.', 'wedocs' ),
            source
          ) }
        </li>
      </ul>
      { parent ? (
        <p className="mt-6 text-sm [overflow-wrap:anywhere]">
          { sprintf(
            /* translators: %s: title of a doc. */
            __( 'They go into your doc “%s”.', 'wedocs' ),
            parent
          ) }
        </p>
      ) : (
        <div className="mt-6 max-w-md">
          <label htmlFor={ field } className="text-sm font-medium">
            { __( 'Title of the new doc', 'wedocs' ) }
          </label>
          <p
            id={ `${ field }-help` }
            className="mt-0.5 text-sm leading-6 text-muted-foreground"
          >
            { __(
              'It takes all the sections. You can rename it later.',
              'wedocs'
            ) }
          </p>
          <Input
            data-testid="wedocs-migration-doc"
            id={ field }
            type="text"
            aria-describedby={ `${ field }-help` }
            value={ title }
            onChange={ ( event ) => setTitle( event.target.value ) }
            className="mt-2 h-10 rounded-md px-3.5 text-sm"
          />
        </div>
      ) }
      <Button
        data-testid="wedocs-migration-start"
        size="lg"
        className="mt-6"
        onClick={ () => setAsking( true ) }
      >
        <ArrowRightLeft aria-hidden="true" />
        { __( 'Start migration', 'wedocs' ) }
      </Button>
      <h3 className="mt-8 border-t pt-6 font-semibold">{ summary }</h3>
      <ul className="mt-2 divide-y divide-border">
        { categories.map( ( category, index ) => (
          // Two categories can have the same title.
          <li key={ index } className="flex min-h-12 items-center gap-3">
            <Folder
              aria-hidden="true"
              className="size-4.5 shrink-0 fill-violet-500 text-violet-500"
            />
            <span
              title={ category.title }
              className="min-w-0 flex-1 truncate text-sm font-medium"
            >
              { category.title }
            </span>
            <span className="shrink-0 text-[13px] text-muted-foreground">
              { articles( category.articles ) }
            </span>
          </li>
        ) ) }
      </ul>
      <ConfirmDialog
        open={ asking }
        title={ __( 'Start the migration?', 'wedocs' ) }
        description={ sprintf(
          /* translators: 1: for example "3 sections with 12 articles", 2: name of another documentation plugin. */
          __(
            '%1$s move to weDocs, and %2$s is turned off at the end. There is no button to undo it, so make a backup of your site first.',
            'wedocs'
          ),
          summary,
          source
        ) }
        confirm={ __( 'Start migration', 'wedocs' ) }
        onConfirm={ () => {
          setAsking( false );
          onStart( title );
        } }
        onClose={ () => setAsking( false ) }
      />
    </div>
  );
}

function Running( {
  migration: { done, total, parent },
  error,
  onRetry,
}: MigrationStepsProps ): JSX.Element {
  const share = total ? ( done / total ) * 100 : 0;

  return (
    <div className="px-6 py-10">
      { error ? (
        <Problem
          error={ error }
          action={ __( 'Go on', 'wedocs' ) }
          onRetry={ onRetry }
        />
      ) : null }
      <h2
        id="wedocs-migration-progress"
        className="text-lg font-semibold [overflow-wrap:anywhere]"
      >
        { error
          ? sprintf(
              /* translators: %s: title of a doc. */
              __( 'Moving your docs into “%s” has stopped', 'wedocs' ),
              parent
            )
          : sprintf(
              /* translators: %s: title of a doc. */
              __( 'Moving your docs into “%s”', 'wedocs' ),
              parent
            ) }
      </h2>
      <Progress
        value={ share }
        aria-labelledby="wedocs-migration-progress"
        className="mt-5"
      >
        <ProgressTrack>
          <ProgressIndicator />
        </ProgressTrack>
      </Progress>
      <p role="status" className="mt-3 flex justify-between gap-4 text-sm">
        <span>
          { sprintf(
            /* translators: 1: number of sections and articles that were moved, 2: number of all of them. */
            __( '%1$s of %2$s sections and articles', 'wedocs' ),
            count( done ),
            count( total )
          ) }
        </span>
        <span className="font-semibold text-foreground">
          { percent( share ) }
        </span>
      </p>
      <p className="mt-5 max-w-2xl text-sm leading-6 text-muted-foreground">
        { __(
          'You can open another weDocs screen meanwhile. If you close this tab, the migration goes on when you open Migration again.',
          'wedocs'
        ) }
      </p>
    </div>
  );
}

export function MigrationSteps( props: MigrationStepsProps ): JSX.Element {
  const { status, source, parent } = props.migration;

  switch ( status ) {
    case 'ready':
      return <Ready { ...props } />;
    case 'running':
      return <Running { ...props } />;
    case 'done':
      return (
        <EmptyState
          icon={ CircleCheck }
          title={ __( 'Your docs are in weDocs', 'wedocs' ) }
          description={ sprintf(
            /* translators: %s: name of another documentation plugin. */
            __( 'Everything was moved from %s.', 'wedocs' ),
            source
          ) }
          action={
            <LinkButton to="/docs">{ __( 'Go to Docs', 'wedocs' ) }</LinkButton>
          }
        />
      );
    case 'empty':
      return (
        <EmptyState
          icon={ ArrowRightLeft }
          title={ __( 'Nothing to move', 'wedocs' ) }
          description={ sprintf(
            /* translators: %s: name of another documentation plugin. */
            __(
              '%s has no categories on this site. Only articles with a category can move.',
              'wedocs'
            ),
            source
          ) }
        />
      );
    default:
      return (
        <EmptyState
          icon={ ArrowRightLeft }
          title={
            parent
              ? __( 'The migration is not finished', 'wedocs' )
              : __( 'No migration to run', 'wedocs' )
          }
          description={
            parent
              ? sprintf(
                  /* translators: %s: name of another documentation plugin. */
                  __( 'Turn %s on again to go on.', 'wedocs' ),
                  source
                )
              : sprintf(
                  /* translators: %s: name of another documentation plugin. */
                  __(
                    'weDocs can bring over the docs of %s. Turn that plugin on to start.',
                    'wedocs'
                  ),
                  source
                )
          }
          action={
            <HelpLink to={ HELP.migration }>
              { __( 'How the migration works', 'wedocs' ) }
            </HelpLink>
          }
        />
      );
  }
}
