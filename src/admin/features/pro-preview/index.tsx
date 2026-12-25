/** The page a Pro navigation entry opens while weDocs Pro is absent. */

import { Card } from '@wedevs/plugin-ui';
import type { JSX } from 'react';

import { PageBody } from '@/shared/components/PageBody';
import { PageHeader } from '@/shared/components/PageHeader';
import { ProBadge } from '@/shared/components/ProBadge';
import type { NavItem } from '@/shared/nav';

import { ProLocked } from './ProLocked';
import { Sample } from './samples';

export default function ProPreviewPage( {
  item,
}: {
  readonly item: NavItem;
} ): JSX.Element {
  return (
    <>
      <PageHeader
        title={ item.label }
        description={ item.description }
        badge={ <ProBadge /> }
      />
      <PageBody>
        <div className="flex flex-col gap-6">
          <Card className="gap-0 py-0 shadow-card ring-0">
            <ProLocked label={ item.label } />
          </Card>
          <Sample id={ item.id } />
        </div>
      </PageBody>
    </>
  );
}
