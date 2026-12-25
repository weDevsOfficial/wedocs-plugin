/** FAQ: the question groups shown on the docs home. The list arrives with the `wedocs/v1` data layer. */

import { Button, Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { CircleHelp, Plus } from 'lucide-react';
import type { JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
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
      <Card>
        <EmptyState
          icon={ CircleHelp }
          title={ __( 'No FAQ groups yet', 'wedocs' ) }
          description={ __(
            'Collect the questions your readers ask most into a group.',
            'wedocs'
          ) }
          action={
            // Creating a group is a request to `wedocs/v1`; the button turns on with the data layer.
            <Button disabled>
              <Plus aria-hidden="true" />
              { __( 'New FAQ group', 'wedocs' ) }
            </Button>
          }
        />
      </Card>
    </>
  );
}
