/**
 * Puts the Docs screen with sample docs on the `/` route of the preview, the
 * way an add-on adds a screen: through `wedocs.routes`, on the shared layer
 * the app publishes. `?docs=extreme` shows the long and lopsided docs.
 */

import { addFilter } from '@wordpress/hooks';
import { useState } from 'react';

import { DocsScreen } from '@/features/docs/DocsScreen';
import type { MoveSection } from '@/features/docs/types';
import { FILTERS } from '@/shared/filters';

import { DOCS, EXTREME_DOCS, applyMove } from '../fixtures/docs';

const query = new URLSearchParams( window.location.search );

function SampleDocs() {
  const [ docs, setDocs ] = useState(
    query.get( 'docs' ) === 'extreme' ? EXTREME_DOCS : DOCS
  );
  const move: MoveSection = ( ...args ) =>
    setDocs( ( current ) => applyMove( current, ...args ) );

  return (
    <DocsScreen
      docs={ query.get( 'docs' ) === 'loading' ? undefined : docs }
      onMoveSection={ move }
    />
  );
}

addFilter( FILTERS.ROUTES, 'wedocs/preview', ( routes: { path?: string }[] ) =>
  routes.map( ( route ) =>
    route.path === '/' ? { ...route, element: SampleDocs } : route
  )
);
