/** A pill in the header that opens a list to choose one value from: Filter, Sort. */

import {
  Button,
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuTrigger,
} from '@wedevs/plugin-ui';
import { ChevronDown } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { JSX } from 'react';

/** The look of a pill, for a header control that is not a menu. */
export const HEADER_PILL =
  'h-12 border-0 bg-muted px-5 text-[15px] font-medium text-foreground hover:bg-border focus-visible:ring-ring';

interface HeaderMenuProps< Value extends string > {
  /** Name for tests; the options add their value to it. */
  readonly testId: string;
  readonly icon?: LucideIcon;
  readonly label: string;
  /** Value and name of each choice. The first is the default. */
  readonly options: readonly ( readonly [ Value, string ] )[];
  readonly value: Value;
  readonly onChange: ( value: Value ) => void;
}

export function HeaderMenu< Value extends string >( {
  testId,
  icon: Icon,
  label,
  options,
  value,
  onChange,
}: HeaderMenuProps< Value > ): JSX.Element {
  const chosen = options.find( ( [ option ] ) => option === value );

  return (
    <DropdownMenu>
      <DropdownMenuTrigger
        data-testid={ testId }
        render={ <Button variant="ghost" className={ HEADER_PILL } /> }
      >
        { Icon ? <Icon aria-hidden="true" /> : null }
        { /* The default needs no words; a choice is always in sight. */ }
        { value === options[ 0 ]?.[ 0 ] ? (
          label
        ) : (
          <>
            <span className="text-muted-foreground">{ label }:</span>
            { chosen?.[ 1 ] }
          </>
        ) }
        <ChevronDown aria-hidden="true" className="ms-1.5" />
      </DropdownMenuTrigger>
      <DropdownMenuContent className="w-auto min-w-48">
        <DropdownMenuRadioGroup value={ value } onValueChange={ onChange }>
          { options.map( ( [ option, name ] ) => (
            <DropdownMenuRadioItem
              key={ option }
              data-testid={ `${ testId }-${ option }` }
              value={ option }
              closeOnClick
            >
              { name }
            </DropdownMenuRadioItem>
          ) ) }
        </DropdownMenuRadioGroup>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
