/** The Migration route: brings the docs of another documentation plugin over. */

import { Card } from '@wedevs/plugin-ui';
import { useDispatch, useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { useEffect } from 'react';
import type { JSX } from 'react';

import { LoadError } from '@/shared/components/LoadError';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { TableSkeleton } from '@/shared/components/TableSkeleton';
import { migrationStore } from '@/stores/migration';

import { MigrationSteps } from './MigrationSteps';

export default function MigrationPage(): JSX.Element {
  const { migration, error } = useSelect( ( select ) => {
    const store = select( migrationStore );
    return { migration: store.getMigration(), error: store.getError() };
  }, [] );
  const { load, start } = useDispatch( migrationStore );

  // Goes on with a migration that was started before.
  useEffect( () => void load(), [ load ] );

  let body = <TableSkeleton />;

  if ( migration ) {
    body = (
      <MigrationSteps
        migration={ migration }
        error={ error }
        onStart={ ( title ) => void start( title ) }
        onRetry={ () => void load() }
      />
    );
  } else if ( error ) {
    body = (
      <LoadError
        title={ __( 'The migration could not be loaded', 'wedocs' ) }
        message={ error }
        onRetry={ () => void load() }
      />
    );
  }

  return (
    <>
      <PageHeader
        title={ __( 'Migration', 'wedocs' ) }
        description={ __(
          'Bring your docs over from another documentation plugin.',
          'wedocs'
        ) }
      />
      <PageBody>
        <Card className="gap-0 py-0 shadow-card ring-0">{ body }</Card>
      </PageBody>
    </>
  );
}
