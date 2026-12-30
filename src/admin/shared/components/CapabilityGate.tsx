/**
 * Renders its children when the current user holds every capability in
 * `caps`, and the "no access" state otherwise. An empty list always passes.
 *
 * The router wraps every route in one, so a screen never checks for itself.
 */

import { __ } from '@wordpress/i18n';
import { Lock } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

import { useCan } from '@/shared/hooks/useCan';

import { EmptyState } from './EmptyState';

interface CapabilityGateProps {
  readonly caps: readonly string[];
  readonly children: ReactNode;
}

export function CapabilityGate( {
  caps,
  children,
}: CapabilityGateProps ): JSX.Element {
  if ( useCan( caps ) ) {
    return <>{ children }</>;
  }

  return (
    <EmptyState
      role="alert"
      icon={ Lock }
      title={ __( 'You do not have access to this page', 'wedocs' ) }
      description={ __(
        'Ask a site administrator for the permission if you need it.',
        'wedocs'
      ) }
    />
  );
}
