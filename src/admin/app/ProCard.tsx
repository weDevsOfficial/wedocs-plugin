/** At the foot of the navigation while weDocs Pro is absent: what it adds, and the way to it. */

import { __ } from '@wordpress/i18n';
import { Crown } from 'lucide-react';
import type { JSX } from 'react';

import { LinkButton } from '@/shared/components/LinkButton';
import { PREMIUM } from '@/shared/nav';

// In a low window only the button stays, so that the way out below it does.
const LOW = '[@media(max-height:860px)]:hidden';

export function ProCard( {
  onNavigate,
}: {
  readonly onNavigate: () => void;
} ): JSX.Element {
  return (
    <section
      aria-labelledby="wedocs-pro-card-title"
      data-testid="wedocs-pro-card"
      className="rounded-lg bg-sidebar-accent p-3.5 [@media(max-height:860px)]:bg-transparent [@media(max-height:860px)]:p-0"
    >
      <div className={ `flex items-center gap-3 ${ LOW }` }>
        <span className="flex size-9.5 shrink-0 items-center justify-center rounded-sm bg-primary text-primary-foreground">
          <Crown aria-hidden="true" className="size-5" />
        </span>
        <h2
          id="wedocs-pro-card-title"
          className="text-sm leading-5 font-medium text-white"
        >
          { __( 'Get more with weDocs Pro', 'wedocs' ) }
        </h2>
      </div>
      <p
        className={ `mt-2.5 mb-3 text-[13px] leading-5 text-sidebar-foreground ${ LOW }` }
      >
        { __(
          'A.I. chat, permissions, glossaries, changelogs and more templates.',
          'wedocs'
        ) }
      </p>
      <LinkButton
        to={ PREMIUM.path }
        size="sm"
        className="w-full"
        onClick={ onNavigate }
      >
        { __( 'Upgrade to Pro', 'wedocs' ) }
      </LinkButton>
    </section>
  );
}
