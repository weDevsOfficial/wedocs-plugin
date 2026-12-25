/** The small "Pro" pill beside a nav entry, a settings panel or a page title that needs weDocs Pro. */

import { Badge, CrownIcon } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import type { JSX } from 'react';

export function ProBadge(): JSX.Element {
  return (
    <Badge variant="warning" className="uppercase">
      <CrownIcon />
      { __( 'Pro', 'wedocs' ) }
    </Badge>
  );
}
