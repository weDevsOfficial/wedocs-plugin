/** Dashboard: how the documentation is doing. The figures arrive with the `wedocs/v1` data layer. */

import { Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { ChartNoAxesColumn } from 'lucide-react';
import type { JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';

export default function DashboardPage(): JSX.Element {
  return (
    <>
      <PageHeader
        title={ __( 'Dashboard', 'wedocs' ) }
        description={ __( 'How your documentation is doing.', 'wedocs' ) }
      />
      <PageBody>
        <Card className="shadow-card ring-0">
          <EmptyState
            icon={ ChartNoAxesColumn }
            title={ __( 'Nothing to report yet', 'wedocs' ) }
            description={ __(
              'Figures show here once your docs have articles and readers.',
              'wedocs'
            ) }
            action={
              <LinkButton to="/">{ __( 'Go to Docs', 'wedocs' ) }</LinkButton>
            }
          />
        </Card>
      </PageBody>
    </>
  );
}
