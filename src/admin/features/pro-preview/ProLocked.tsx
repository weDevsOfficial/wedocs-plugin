/** What a screen or a settings panel shows in place of its content while it needs weDocs Pro. */

import { __, sprintf } from '@wordpress/i18n';
import { Check, Lock } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';
import { LinkButton } from '@/shared/components/LinkButton';
import { useBoot } from '@/shared/hooks/useBoot';

const UPGRADE_URL =
  'https://wedocs.co/pricing/?utm_source=wp-admin&utm_medium=admin-app&utm_campaign=upgrade';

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
            <LinkButton
              data-testid="wedocs-pro-upgrade"
              href={ offer?.button_url || UPGRADE_URL }
              external
            >
              { offer?.button_text || __( 'Upgrade to Pro', 'wedocs' ) }
            </LinkButton>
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
      { children }
      { offer?.features?.length ? (
        <div className="border-t border-border px-6 py-6">
          <p className="mx-auto mb-4 max-w-3xl text-[15px] leading-7 font-semibold">
            { offer.title } weDocs Pro { offer.subtitle }
          </p>
          <ul className="mx-auto grid max-w-3xl gap-x-8 gap-y-3 text-sm leading-6 md:grid-cols-2">
            { offer.features.map( ( { title, description }, index ) => (
              <li key={ index } className="flex items-start gap-2.5">
                <Check
                  aria-hidden="true"
                  className="mt-1 size-4 shrink-0 text-success"
                />
                <span className="min-w-0">
                  <span className="font-medium">{ title }</span>
                  { title && description ? ' ' : null }
                  { description }
                </span>
              </li>
            ) ) }
          </ul>
          { offer.footer_features?.length ? (
            <p className="mx-auto mt-5 max-w-3xl text-[13px] leading-6 text-muted-foreground">
              { offer.footer_features.join( ' · ' ) }
            </p>
          ) : null }
        </div>
      ) : null }
    </>
  );
}
