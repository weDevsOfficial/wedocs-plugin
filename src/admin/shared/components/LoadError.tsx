/** What a screen shows when its data could not be loaded. */

import { Button } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { CircleAlert } from 'lucide-react';
import type { JSX } from 'react';

import { EmptyState } from './EmptyState';

interface LoadErrorProps {
  readonly title: string;
  /** What the server said. */
  readonly message: string;
  readonly onRetry: () => void;
}

export function LoadError( {
  title,
  message,
  onRetry,
}: LoadErrorProps ): JSX.Element {
  return (
    <EmptyState
      role="alert"
      icon={ CircleAlert }
      title={ title }
      description={ message }
      action={
        <Button data-testid="wedocs-retry" onClick={ onRetry }>
          { __( 'Try again', 'wedocs' ) }
        </Button>
      }
    />
  );
}
