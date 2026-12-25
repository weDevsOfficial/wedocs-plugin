/** The panel a card opens on the side of the window: its title, a close button and what the screen puts under them. */

import {
  Button,
  Sheet,
  SheetClose,
  SheetContent,
  SheetTitle,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { X } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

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
  return (
    <Sheet open={ open } onOpenChange={ ( next ) => next || onClose() }>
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
        className={ `gap-0 overflow-hidden rounded-3xl border-0 bg-card text-[15px] text-foreground data-[side=right]:inset-y-3.5 data-[side=right]:top-[calc(var(--wp-admin--admin-bar--height,0px)+0.875rem)] data-[side=right]:right-3.5 data-[side=right]:h-auto data-[side=right]:w-[calc(100%-1.75rem)] data-[side=right]:border-0 ${
          wide
            ? 'data-[side=right]:sm:max-w-160'
            : 'data-[side=right]:sm:max-w-107'
        }` }
      >
        <div className="flex shrink-0 items-start gap-3.5 ps-6 pe-5 pt-7 pb-5">
          { icon }
          <SheetTitle className="line-clamp-4 min-w-0 flex-1 text-[26px] leading-9 font-semibold [overflow-wrap:anywhere]">
            { title }
          </SheetTitle>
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
