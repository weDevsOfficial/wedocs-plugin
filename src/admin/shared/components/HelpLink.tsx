/** A line under a text that leads to an article about it on the site of weDocs. */

import { __ } from '@wordpress/i18n';
import type { JSX } from 'react';

export const HELP = {
  docs: 'https://wedocs.co/docs/',
  createDoc: 'https://wedocs.co/docs/wedocs/how-to/how-to-create-a-doc/',
  shortcodes: 'https://wedocs.co/docs/wedocs/shortcodes/',
  migration:
    'https://wedocs.co/docs/wedocs/migration/how-to-migrate-documentation-from-betterdocs-to-wedocs/',
} as const;

export function HelpLink( {
  to,
  children = __( 'Learn more', 'wedocs' ),
}: {
  readonly to: string;
  readonly children?: string;
} ): JSX.Element {
  return (
    <a
      data-testid="wedocs-help-link"
      href={ to }
      target="_blank"
      rel="noreferrer"
      className="rounded-sm text-sm font-medium text-primary! outline-none hover:underline! focus-visible:ring-2 focus-visible:ring-ring"
    >
      { children }
    </a>
  );
}
