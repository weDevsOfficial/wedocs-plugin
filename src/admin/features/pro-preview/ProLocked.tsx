/** What a screen or a settings panel shows in place of its content while it needs weDocs Pro. */

import { Button } from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import { Lock } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { ProCover, useUpgrade } from '@/shared/components/Upgrade';
import { useBoot } from '@/shared/hooks/useBoot';

export function ProLocked( {
  label,
  children,
}: {
  readonly label: string;
  /** What it looks like. */
  readonly children?: ReactNode;
} ): JSX.Element {
  // The site can change its words with the PHP filter `wedocs_upgrade_popup_content`.
  const { offer } = useBoot();
  const upgrade = useUpgrade();

  return (
    <>
      <EmptyState
        icon={ Lock }
        /* translators: %s: name of a screen or a settings panel, for example "Changelogs". */
        title={ sprintf( __( '%s is part of weDocs Pro', 'wedocs' ), label ) }
        description={ __(
          'Upgrade to weDocs Pro to use it on this site.',
          'wedocs'
        ) }
        action={
          <div className="flex flex-wrap justify-center gap-3">
            <Button
              data-testid="wedocs-pro-upgrade"
              onClick={ () => upgrade( label ) }
            >
              { offer?.button_text || __( 'Upgrade to Pro', 'wedocs' ) }
            </Button>
            <LinkButton
              data-testid="wedocs-pro-premium"
              to="/premium"
              variant="outline"
            >
              { __( 'See what is in it', 'wedocs' ) }
            </LinkButton>
          </div>
        }
      />
      { children ? (
        <div className="relative">
          { children }
          <ProCover label={ label } testId="wedocs-pro-sample-open" quiet />
        </div>
      ) : null }
    </>
  );
}
