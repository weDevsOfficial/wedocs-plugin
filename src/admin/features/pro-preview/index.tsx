/** The page a Pro navigation entry opens while weDocs Pro is absent. */

import { Card } from '@wedevs/plugin-ui';
import type { JSX } from 'react';

import { PageHeader } from '@/shared/components/PageHeader';
import { ProBadge } from '@/shared/components/ProBadge';
import type { NavItem } from '@/shared/nav';

import { ProLocked } from './ProLocked';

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
      <Card>
        <ProLocked label={ item.label } />
      </Card>
    </>
  );
}
