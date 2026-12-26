/** The small "Pro" pill beside a nav entry, a settings panel or a page title that needs weDocs Pro. */

import { Badge, CrownIcon } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import type { JSX } from 'react';

export function ProBadge( {
  compact = false,
}: {
  /** The crown alone, where the word would cut off the name beside it. */
  readonly compact?: boolean;
} ): JSX.Element {
  return (
    <Badge
      variant="warning"
      className={ compact ? 'px-1.5' : 'uppercase' }
      title={ compact ? __( 'Part of weDocs Pro', 'wedocs' ) : undefined }
    >
      <CrownIcon />
      <span className={ compact ? 'sr-only' : undefined }>
        { __( 'Pro', 'wedocs' ) }
      </span>
    </Badge>
  );
}
