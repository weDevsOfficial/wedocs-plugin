/**
 * The top of every screen: the title, a search field, the screen's action and
 * under them a row of pills. A screen passes only the parts it needs; a part
 * left out is not drawn.
 */

import {
  InputGroup,
  InputGroupAddon,
  InputGroupInput,
} from '@wedevs/plugin-ui';
import { Search } from 'lucide-react';
import type { JSX, ReactNode } from 'react';

interface PageHeaderProps {
  readonly title: string;
  readonly description?: string;
  /** Shown beside the title, for example a `ProBadge`. */
  readonly badge?: ReactNode;
  readonly search?: {
    /** The field's name and its placeholder, for example "Search docs". */
    readonly label: string;
    readonly value: string;
    readonly onChange: ( value: string ) => void;
  };
  /** The screen's action: an outline Button or LinkButton of size `lg`. */
  readonly actions?: ReactNode;
  /** The pills: `HeaderMenu`s, or controls with the `HEADER_PILL` classes. */
  readonly children?: ReactNode;
}

export function PageHeader( {
  title,
  description,
  badge,
  search,
  actions,
  children,
}: PageHeaderProps ): JSX.Element {
  return (
    <header className="shrink-0 border-b border-border bg-card px-5 py-5 md:px-7.5">
      <div className="flex flex-wrap items-center gap-x-4.5 gap-y-4">
        <div className="flex min-w-0 basis-full flex-wrap items-center gap-2.5 sm:min-h-12 sm:flex-1 sm:basis-0">
          <h1
            data-testid="wedocs-admin-title"
            className="min-w-0 text-2xl font-semibold leading-8 text-foreground [overflow-wrap:anywhere]"
          >
            { title }
          </h1>
          { badge }
        </div>
        { description ? (
          // Under the title: on a phone before the search field, else after the row.
          <p className="-mt-3 basis-full text-sm leading-6 text-muted-foreground sm:order-last">
            <span className="block max-w-2xl">{ description }</span>
          </p>
        ) : null }
        { search ? (
          <InputGroup className="h-12 min-w-0 flex-1 border-transparent bg-muted shadow-none sm:max-w-67 sm:min-w-50">
            <InputGroupAddon className="ps-3.5 pe-1">
              <Search aria-hidden="true" className="size-5" />
            </InputGroupAddon>
            <InputGroupInput
              data-testid="wedocs-admin-search"
              type="search"
              aria-label={ search.label }
              placeholder={ search.label }
              value={ search.value }
              onChange={ ( event ) => search.onChange( event.target.value ) }
              className="h-full text-sm"
            />
          </InputGroup>
        ) : null }
        { actions }
      </div>
      { children ? (
        // Negative margins: the row scrolls to the edge of a phone, and a
        // focus ring is not cut off.
        <div className="-mx-5 -mb-1 mt-4 flex items-center gap-3 overflow-x-auto px-5 py-1 md:-mx-7.5 md:px-7.5">
          { children }
        </div>
      ) : null }
    </header>
  );
}
