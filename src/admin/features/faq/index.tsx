/** FAQ: the question groups shown on the docs home. The list arrives with the `wedocs/v1` data layer. */

import { Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { CircleHelp } from 'lucide-react';
import type { JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';

export default function FaqPage(): JSX.Element {
  return (
    <>
      <PageHeader
        title={ __( 'FAQ', 'wedocs' ) }
        description={ __(
          'Groups of questions and answers for your docs home.',
          'wedocs'
        ) }
      />
      <PageBody>
        <Card className="shadow-card ring-0">
          <EmptyState
            icon={ CircleHelp }
            title={ __( 'No FAQ groups yet', 'wedocs' ) }
            description={ __(
              'Collect the questions your readers ask most into a group.',
              'wedocs'
            ) }
          />
        </Card>
      </PageBody>
    </>
  );
}
