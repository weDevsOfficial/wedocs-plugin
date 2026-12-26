/** The card at the top of the navigation: which site this is, and the ways out of the app. */

import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { ArrowLeft, ChevronDown, ExternalLink, Globe } from 'lucide-react';
import type { JSX } from 'react';

import { useBoot } from '@/shared/hooks/useBoot';

export function SiteSwitcher(): JSX.Element {
  const { siteName, urls } = useBoot();

  return (
    <DropdownMenu>
      <DropdownMenuTrigger
        data-testid="wedocs-admin-site"
        className="flex h-14.5 w-full shrink-0 cursor-pointer items-center gap-3 rounded-lg bg-sidebar-accent px-2.5 text-start outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring"
      >
        <span
          aria-hidden="true"
          className="flex size-9.5 shrink-0 items-center justify-center rounded-sm bg-[#384566] text-white"
        >
          <Globe className="size-5" />
        </span>
        <span className="min-w-0 flex-1 text-[13px] leading-5">
          <span className="block text-sidebar-foreground/75">
            { __( 'Site', 'wedocs' ) }
          </span>
          <span className="block truncate text-white">{ siteName }</span>
        </span>
        <ChevronDown
          aria-hidden="true"
          className="size-4 shrink-0 text-sidebar-foreground"
        />
      </DropdownMenuTrigger>
      <DropdownMenuContent>
        <DropdownMenuItem
          data-testid="wedocs-admin-site-view"
          render={
            // eslint-disable-next-line jsx-a11y/anchor-has-content -- the item renders its children inside this link.
            <a
              href={ urls.docsHome }
              target="_blank"
              rel="noreferrer noopener"
            />
          }
        >
          <ExternalLink aria-hidden="true" />
          { __( 'View docs', 'wedocs' ) }
        </DropdownMenuItem>
        <DropdownMenuItem
          data-testid="wedocs-admin-site-exit"
          // eslint-disable-next-line jsx-a11y/anchor-has-content -- the item renders its children inside this link.
          render={ <a href={ urls.admin } /> }
        >
          <ArrowLeft aria-hidden="true" className="rtl:rotate-180" />
          { __( 'Back to WordPress', 'wedocs' ) }
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
