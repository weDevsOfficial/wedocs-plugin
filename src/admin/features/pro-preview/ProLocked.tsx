/** What a screen or a settings panel shows in place of its content while it needs weDocs Pro. */

import { __, sprintf } from '@wordpress/i18n';
import { Lock } from 'lucide-react';
import type { JSX } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { UPGRADE_URL } from '@/shared/components/ProBadge';

export function ProLocked( {
  label,
}: {
  readonly label: string;
} ): JSX.Element {
  return (
    <EmptyState
      icon={ Lock }
      /* translators: %s: name of a screen or a settings panel, for example "Changelogs". */
      title={ sprintf( __( '%s is part of weDocs Pro', 'wedocs' ), label ) }
      description={ __(
        'Upgrade to weDocs Pro to use it on this site.',
        'wedocs'
      ) }
      action={
        <LinkButton href={ UPGRADE_URL } external>
          { __( 'Upgrade to Pro', 'wedocs' ) }
        </LinkButton>
      }
    />
  );
}
