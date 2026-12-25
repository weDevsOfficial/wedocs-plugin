/** Docs: every documentation of the site. The list arrives with the `wedocs/v1` data layer. */

import { Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { BookOpen, Plus } from 'lucide-react';
import type { JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageHeader } from '@/shared/components/PageHeader';
import { useBoot } from '@/shared/hooks/useBoot';

export default function DocsPage(): JSX.Element {
  const { urls } = useBoot();

  return (
    <>
      <PageHeader
        title={ __( 'Docs', 'wedocs' ) }
        description={ __(
          'Every documentation of this site, with its sections and articles.',
          'wedocs'
        ) }
      />
      <Card>
        <EmptyState
          icon={ BookOpen }
          title={ __( 'No docs yet', 'wedocs' ) }
          description={ __(
            'Start with your first doc. Its sections and articles go inside it.',
            'wedocs'
          ) }
          action={
            <LinkButton href={ `${ urls.admin }post-new.php?post_type=docs` }>
              <Plus aria-hidden="true" />
              { __( 'New doc', 'wedocs' ) }
            </LinkButton>
          }
        />
      </Card>
    </>
  );
}
