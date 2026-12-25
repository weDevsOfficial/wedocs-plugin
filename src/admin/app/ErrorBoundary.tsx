/**
 * Catches an error thrown while a screen renders, so one broken screen shows
 * a message and a way out instead of a blank app. The router wraps every
 * route in one; the shell wraps the page area in another.
 */

import { Button } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { TriangleAlert } from 'lucide-react';
import { Component } from 'react';
import type { ReactNode } from 'react';

import { EmptyState } from '@/shared/components/EmptyState';

interface ErrorBoundaryProps {
  readonly children: ReactNode;
}

interface ErrorBoundaryState {
  readonly failed: boolean;
}

export class ErrorBoundary extends Component<
  ErrorBoundaryProps,
  ErrorBoundaryState
> {
  public override state: ErrorBoundaryState = { failed: false };

  public static getDerivedStateFromError(): ErrorBoundaryState {
    return { failed: true };
  }

  public override render(): ReactNode {
    if ( ! this.state.failed ) {
      return this.props.children;
    }

    return (
      <EmptyState
        role="alert"
        icon={ TriangleAlert }
        title={ __( 'Something went wrong', 'wedocs' ) }
        description={ __(
          'This screen could not be shown. Reload the page to try again.',
          'wedocs'
        ) }
        action={
          <Button onClick={ () => window.location.reload() }>
            { __( 'Reload', 'wedocs' ) }
          </Button>
        }
      />
    );
  }
}
