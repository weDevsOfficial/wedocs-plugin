/** The panel a card opens on the side of the window: its title, a close button and what the screen puts under them. */

import {
  Button,
  Sheet,
  SheetClose,
  SheetContent,
  SheetTitle,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { Maximize2, Minimize2, X } from 'lucide-react';
import { useState } from 'react';
import type { JSX, ReactNode } from 'react';

const usedInside = new WeakSet< Event >();

/**
 * For an Escape that something inside the panel uses, for example a drag: it does not close the panel.
 * @param event
 */
export const keepPanelOpen = ( event: Event ): void => {
  usedInside.add( event );
};

const STORAGE_KEY = 'wedocs-panel-big';

// Whether the user has made the panels big. The browser remembers it.
function useBig(): [ boolean, () => void ] {
  const [ isBig, setIsBig ] = useState( () => {
    try {
      return window.localStorage.getItem( STORAGE_KEY ) === '1';
    } catch {
      // A browser that stores nothing.
      return false;
    }
  } );

  return [
    isBig,
    () => {
      setIsBig( ! isBig );
      try {
        window.localStorage.setItem( STORAGE_KEY, isBig ? '0' : '1' );
      } catch {}
    },
  ];
}

interface SidePanelProps {
  readonly open: boolean;
  readonly title: string;
  readonly icon: ReactNode;
  /** Room for a form. */
  readonly wide?: boolean;
  readonly onClose: () => void;
  readonly children: ReactNode;
}

export function SidePanel( {
  open,
  title,
  icon,
  wide = false,
  onClose,
  children,
}: SidePanelProps ): JSX.Element {
  const [ isBig, toggleBig ] = useBig();
  const width = wide
    ? 'data-[side=right]:sm:max-w-160'
    : 'data-[side=right]:sm:max-w-107';
  const Resize = isBig ? Minimize2 : Maximize2;

  return (
    <Sheet
      open={ open }
      onOpenChange={ ( next, details ) => {
        if ( usedInside.has( details.event ) ) {
          details.cancel();
          // Or the drag would not hear of it.
          details.allowPropagation();
        } else if ( ! next ) {
          onClose();
        }
      } }
    >
      <SheetContent
        data-testid="wedocs-panel"
        // Base UI keeps the arrow keys inside a dialog, so a row that is dragged
        // with the keyboard would never hear of them.
        onKeyDown={ ( event ) =>
          event.key.startsWith( 'Arrow' ) && event.preventBaseUIHandler()
        }
        showCloseButton={ false }
        // Inset like the content panel, under the WordPress admin bar.
        // plugin-ui places a sheet with physical sides; the RTL sheet mirrors them.
        className={ `gap-0 overflow-hidden rounded-3xl border-0 transition-[max-width] bg-card text-[15px] text-foreground data-[side=right]:inset-y-3.5 data-[side=right]:top-[calc(var(--wp-admin--admin-bar--height,0px)+0.875rem)] data-[side=right]:right-3.5 data-[side=right]:h-auto data-[side=right]:w-[calc(100%-1.75rem)] data-[side=right]:border-0 ${
          isBig ? 'data-[side=right]:sm:max-w-6xl' : width
        }` }
      >
        <div className="flex shrink-0 items-start gap-3.5 ps-6 pe-5 pt-7 pb-5">
          { icon }
          <SheetTitle className="line-clamp-4 min-w-0 flex-1 text-[26px] leading-9 font-semibold [overflow-wrap:anywhere]">
            { title }
          </SheetTitle>
          <Button
            data-testid="wedocs-panel-resize"
            variant="ghost"
            size="icon-lg"
            aria-label={
              isBig
                ? __( 'Make the panel smaller', 'wedocs' )
                : __( 'Make the panel bigger', 'wedocs' )
            }
            onClick={ toggleBig }
            // On a phone it fills the window already.
            className="-mt-1.5 -me-2 size-12 rounded-full bg-background max-sm:hidden"
          >
            <Resize aria-hidden="true" className="rtl:-scale-x-100" />
          </Button>
          <SheetClose
            data-testid="wedocs-panel-close"
            aria-label={ __( 'Close', 'wedocs' ) }
            render={
              <Button
                variant="ghost"
                size="icon-lg"
                className="-mt-1.5 size-12 rounded-full bg-background"
              />
            }
          >
            <X aria-hidden="true" />
          </SheetClose>
        </div>
        { children }
      </SheetContent>
    </Sheet>
  );
}
