/** Migration: bring docs over from another documentation plugin. The run arrives with the `wedocs/v1` data layer. */

import { Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { ArrowRightLeft } from 'lucide-react';
import type { JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';

export default function MigrationPage(): JSX.Element {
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
        <Card className="shadow-card ring-0">
          <EmptyState
            icon={ ArrowRightLeft }
            title={ __( 'No migration to run', 'wedocs' ) }
            description={ __(
              'When another documentation plugin has docs on this site, you can move them into weDocs from here.',
              'wedocs'
            ) }
          />
        </Card>
      </PageBody>
    </>
  );
}
