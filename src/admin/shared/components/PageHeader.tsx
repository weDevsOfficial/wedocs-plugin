/**
 * The top of every screen: the title with the screen's action beside it, a
 * search field and under them a row of controls. A screen passes only the parts it needs; a part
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
  /** The way back to the screen above it, in the place of the title. */
  readonly back?: ReactNode;
  readonly description?: string;
  /** Shown beside the title, for example a `ProBadge`. */
  readonly badge?: ReactNode;
  readonly search?: {
    /** The field's name and its placeholder, for example "Search docs". */
    readonly label: string;
    readonly value: string;
    readonly onChange: ( value: string ) => void;
  };
  /** Before the search field, for example a link. */
  readonly aside?: ReactNode;
  /** The screen's action: a Button or LinkButton with the `HEADER_ACTION` classes. */
  readonly actions?: ReactNode;
  /** The pills: `HeaderMenu`s, or controls with the `HEADER_PILL` classes. */
  readonly children?: ReactNode;
}

export function PageHeader( {
  title,
  back,
  description,
  badge,
  search,
  actions,
  aside,
  children,
}: PageHeaderProps ): JSX.Element {
  return (
    <header className="shrink-0 px-5 pt-7 pb-1 md:px-6.5">
      <div className="flex flex-wrap items-center gap-x-5 gap-y-3 sm:min-h-10">
        <div className="flex min-w-0 flex-wrap items-center gap-2.5">
          <h1
            data-testid="wedocs-admin-title"
            className={
              back
                ? 'sr-only'
                : 'min-w-0 text-[23px] font-normal leading-8 text-foreground [overflow-wrap:anywhere]'
            }
          >
            { title }
          </h1>
          { back }
          { badge }
        </div>
        { actions }
        { aside || search ? (
          <span className="hidden sm:me-auto sm:block" />
        ) : null }
        { aside }
        { search ? (
          <InputGroup className="h-10 min-w-0 basis-full bg-card shadow-none sm:max-w-80 sm:flex-1 sm:basis-50">
            <InputGroupInput
              data-testid="wedocs-admin-search"
              type="search"
              aria-label={ search.label }
              placeholder={ search.label }
              value={ search.value }
              onChange={ ( event ) => search.onChange( event.target.value ) }
              className="h-full ps-4 text-sm"
            />
            <InputGroupAddon align="inline-end" className="pe-3.5">
              <Search aria-hidden="true" className="size-5" />
            </InputGroupAddon>
          </InputGroup>
        ) : null }
        { description ? (
          <p className="-mt-2 basis-full text-sm leading-6 text-muted-foreground">
            <span className="block max-w-2xl">{ description }</span>
          </p>
        ) : null }
      </div>
      { children ? (
        // Negative margins: the row scrolls to the edge of a phone, and a
        // focus ring is not cut off.
        <div className="-mx-5 mt-4 flex items-center gap-2.5 overflow-x-auto px-5 py-1 md:-mx-6.5 md:px-6.5">
          { children }
        </div>
      ) : null }
    </header>
  );
}
