/**
 * What changed in weDocs, in a window at its button. The list is a page of
 * Headway, and nothing is asked of that service before the window is opened.
 */

import { Popover, PopoverContent, PopoverTrigger } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { Megaphone } from 'lucide-react';
import { useState } from 'react';
import type { ComponentProps, JSX } from 'react';

import { useBoot } from '@/shared/hooks/useBoot';

const LIST = 'https://headway-widget.net/widgets/7kzePx';
const SEEN = 'wedocs-whats-new';

interface WhatsNewProps {
  /** Only the icon. Its name shows under the mouse. */
  readonly slim?: boolean;
  readonly side?: ComponentProps< typeof PopoverContent >[ 'side' ];
  readonly className: string;
}

export function WhatsNew( {
  slim = false,
  side,
  className,
}: WhatsNewProps ): JSX.Element {
  const { version } = useBoot();
  const label = __( 'What’s new', 'wedocs' );
  // Until somebody has looked since the last update.
  const [ isNew, setNew ] = useState( () => {
    try {
      return window.localStorage.getItem( SEEN ) !== version;
    } catch {
      // A browser that stores nothing would show it forever.
      return false;
    }
  } );

  return (
    <Popover
      onOpenChange={ ( isOpen ) => {
        if ( isOpen ) {
          setNew( false );
          try {
            window.localStorage.setItem( SEEN, version );
          } catch {}
        }
      } }
    >
      <PopoverTrigger
        data-testid="wedocs-admin-news"
        title={ slim ? label : undefined }
        className={ `cursor-pointer ${ className }` }
      >
        <span className="relative flex">
          <Megaphone
            aria-hidden="true"
            className={ slim ? 'size-5' : 'size-4' }
          />
          { isNew ? (
            <span
              data-testid="wedocs-admin-news-dot"
              className="absolute -end-0.5 -top-0.5 size-2 rounded-full bg-destructive"
            />
          ) : null }
        </span>
        <span className={ slim ? 'sr-only' : undefined }>{ label }</span>
      </PopoverTrigger>
      <PopoverContent
        side={ side }
        // In the frame the keyboard belongs to its page, and Escape would not close this.
        initialFocus={ false }
        align="end"
        sideOffset={ 8 }
        className="w-100 max-w-[calc(100vw-2rem)] gap-0 overflow-hidden rounded-xl p-0"
      >
        <iframe
          src={ LIST }
          title={ label }
          // The address of this site is not for them.
          referrerPolicy="no-referrer"
          sandbox="allow-same-origin allow-scripts allow-popups allow-popups-to-escape-sandbox allow-forms"
          className="block h-105 max-h-[60vh] w-full bg-white"
        />
      </PopoverContent>
    </Popover>
  );
}
