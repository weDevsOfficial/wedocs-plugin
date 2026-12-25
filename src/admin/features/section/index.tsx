/** A section of a doc and the articles in it. The list arrives with the `wedocs/v1` data layer. */

import { Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { ArrowLeft, FileText, Plus } from 'lucide-react';
import type { JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { HEADER_PILL } from '@/shared/components/HeaderMenu';
import { LinkButton } from '@/shared/components/LinkButton';
import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { useBoot } from '@/shared/hooks/useBoot';

export default function SectionPage(): JSX.Element {
  const { urls } = useBoot();

  return (
    <>
      <PageHeader
        title={ __( 'Section', 'wedocs' ) }
        description={ __(
          'The articles of this section, in the order readers see them.',
          'wedocs'
        ) }
      >
        <LinkButton variant="ghost" to="/" className={ HEADER_PILL }>
          <ArrowLeft aria-hidden="true" className="rtl:rotate-180" />
          { __( 'All docs', 'wedocs' ) }
        </LinkButton>
      </PageHeader>
      <PageBody>
        <Card className="shadow-card ring-0">
          <EmptyState
            icon={ FileText }
            title={ __( 'No articles in this section yet', 'wedocs' ) }
            description={ __(
              'Write the first article of this section.',
              'wedocs'
            ) }
            action={
              <LinkButton href={ `${ urls.admin }post-new.php?post_type=docs` }>
                <Plus aria-hidden="true" />
                { __( 'New article', 'wedocs' ) }
              </LinkButton>
            }
          />
        </Card>
      </PageBody>
    </>
  );
}
