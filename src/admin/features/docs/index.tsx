/** The Docs route. The docs and the saving of a move arrive with the `wedocs/v1` data layer. */

import type { JSX } from 'react';

import { DocsScreen } from './DocsScreen';

export default function DocsPage(): JSX.Element {
  return <DocsScreen docs={ [] } />;
}
