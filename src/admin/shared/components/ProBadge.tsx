/** The small "Pro" pill beside a nav entry, a settings panel or a page title that needs weDocs Pro. */

import { Badge, CrownIcon } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import type { JSX } from 'react';

/** Where every "Upgrade" link goes. */
export const UPGRADE_URL =
  'https://wedocs.co/pricing/?utm_source=wp-admin&utm_medium=admin-app&utm_campaign=upgrade';

export function ProBadge(): JSX.Element {
  return (
    <Badge variant="warning" className="uppercase">
      <CrownIcon />
      { __( 'Pro', 'wedocs' ) }
    </Badge>
  );
}
