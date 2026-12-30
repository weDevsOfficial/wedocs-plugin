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
import { useId } from 'react';
import type { JSX } from 'react';

import { count } from '@/shared/utils/numbers';

import { SEARCH_FROM, SearchSelect } from './SearchSelect';

/** The look of a pill, for a header control that is not a menu. */
export const HEADER_PILL =
  'h-9.5 border border-input bg-card px-4 text-sm font-normal text-foreground hover:bg-muted focus-visible:ring-ring';

/** The look of the action beside the title. */
export const HEADER_ACTION = 'h-9.5 px-4 text-sm font-normal';

interface HeaderMenuProps< Value extends string > {
  /** Name for tests; the options add their value to it. */
  readonly testId: string;
  readonly icon?: LucideIcon;
  readonly label: string;
  /** Value and name of each choice. The first is the default. */
  readonly options: readonly ( readonly [ Value, string ] )[];
  /** How many each choice would show. Not in a long list with a search. */
  readonly counts?: Readonly< Partial< Record< Value, number > > >;
  readonly value: Value;
  readonly onChange: ( value: Value ) => void;
}

export function HeaderMenu< Value extends string >( {
  testId,
  icon: Icon,
  label,
  options,
  counts,
  value,
  onChange,
}: HeaderMenuProps< Value > ): JSX.Element {
  const id = useId();
  const chosen = options.find( ( [ option ] ) => option === value );

  // A list from the site, such as channels, can be too long for a menu.
  if ( options.length > SEARCH_FROM ) {
    const [ [ first = '' ] = [] ] = options;

    return (
      <div className="w-56 max-w-full">
        <SearchSelect
          aria={ {
            id,
            'data-testid': testId,
            'aria-label':
              chosen && value !== first
                ? `${ label }: ${ chosen[ 1 ] }`
                : label,
          } }
          options={ options.map( ( [ option, name ] ) => ( {
            value: option,
            label: name,
          } ) ) }
          // The default needs no words.
          value={ value === first ? '' : value }
          onChange={ ( next ) => onChange( next as Value ) }
          placeholder={ label }
          className={ HEADER_PILL }
        />
      </div>
    );
  }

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
              { counts ? (
                <span className="ms-auto ps-6 text-muted-foreground tabular-nums">
                  { count( counts[ option ] ?? 0 ) }
                </span>
              ) : null }
            </DropdownMenuRadioItem>
          ) ) }
        </DropdownMenuRadioGroup>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
