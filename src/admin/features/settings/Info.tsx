/** A sign beside a name that explains it: on a pointer, with the keyboard and by touch. */

import {
  Tooltip,
  TooltipContent,
  TooltipProvider,
  TooltipTrigger,
} from '@wedevs/plugin-ui';
import { Info as InfoIcon } from 'lucide-react';
import { useState } from 'react';
import type { JSX } from 'react';

export function Info( { text }: { readonly text: string } ): JSX.Element {
  const [ open, setOpen ] = useState( false );

  return (
    <TooltipProvider>
      <Tooltip open={ open } onOpenChange={ setOpen }>
        <TooltipTrigger
          type="button"
          aria-label={ text }
          // A finger has no hover.
          onClick={ () => setOpen( true ) }
          className="inline-flex size-6 shrink-0 items-center justify-center rounded-full text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
        >
          <InfoIcon aria-hidden="true" className="size-4.5 stroke-[1.75]" />
        </TooltipTrigger>
        <TooltipContent className="max-w-72 text-[13px] leading-5">
          { text }
        </TooltipContent>
      </Tooltip>
    </TooltipProvider>
  );
}
