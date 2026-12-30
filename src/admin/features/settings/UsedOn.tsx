/** The pages that show a shortcode, each with the ways to it. */

import { Badge, Button } from '@wedevs/plugin-ui';
import { decodeEntities } from '@wordpress/html-entities';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ExternalLink, Pencil } from 'lucide-react';
import { useState } from 'react';
import type { JSX } from 'react';

import type { ShortcodePage } from '@/stores/settings';

const FEW = 3;
const LINK =
  'inline-flex items-center gap-1.5 rounded-sm text-sm text-primary outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring';

const STATUS: Readonly< Record< string, string > > = {
  draft: __( 'Draft', 'wedocs' ),
  pending: __( 'Pending', 'wedocs' ),
  private: __( 'Private', 'wedocs' ),
  future: __( 'Scheduled', 'wedocs' ),
};

export function UsedOn( {
  tag,
  pages,
}: {
  readonly tag: string;
  readonly pages: readonly ShortcodePage[];
} ): JSX.Element {
  const [ all, setAll ] = useState( false );

  if ( ! pages.length ) {
    return (
      <p
        data-testid={ `wedocs-used-on-${ tag }` }
        className="mt-3 text-sm text-muted-foreground"
      >
        { __( 'Not on any page yet.', 'wedocs' ) }
      </p>
    );
  }

  return (
    <div data-testid={ `wedocs-used-on-${ tag }` } className="mt-4">
      <p className="text-sm font-medium text-foreground">
        { sprintf(
          /* translators: %d: number of pages. */
          _n( 'On %d page', 'On %d pages', pages.length, 'wedocs' ),
          pages.length
        ) }
      </p>
      <ul className="mt-1 divide-y divide-border">
        { ( all ? pages : pages.slice( 0, FEW ) ).map( ( page ) => {
          const title =
            decodeEntities( page.title ) || __( '(no title)', 'wedocs' );

          return (
            <li
              key={ page.id }
              className="flex flex-wrap items-center gap-x-4 gap-y-1 py-2"
            >
              <span className="flex min-w-0 flex-1 basis-40 items-center gap-2 text-sm text-foreground">
                <span className="truncate" title={ title }>
                  { title }
                </span>
                { STATUS[ page.status ] ? (
                  <Badge variant="secondary">{ STATUS[ page.status ] }</Badge>
                ) : null }
              </span>
              { page.view ? (
                <a
                  data-testid={ `wedocs-used-on-view-${ page.id }` }
                  href={ page.view }
                  target="_blank"
                  rel="noreferrer"
                  className={ LINK }
                  aria-label={ sprintf(
                    /* translators: %s: title of a page. */
                    __( 'View %s', 'wedocs' ),
                    title
                  ) }
                >
                  { __( 'View', 'wedocs' ) }
                  <ExternalLink aria-hidden="true" className="size-3.5" />
                </a>
              ) : null }
              <a
                data-testid={ `wedocs-used-on-edit-${ page.id }` }
                href={ page.edit }
                target="_blank"
                rel="noreferrer"
                className={ LINK }
                aria-label={ sprintf(
                  /* translators: %s: title of a page. */
                  __( 'Edit %s', 'wedocs' ),
                  title
                ) }
              >
                { __( 'Edit', 'wedocs' ) }
                <Pencil aria-hidden="true" className="size-3.5" />
              </a>
            </li>
          );
        } ) }
      </ul>
      { pages.length > FEW && ! all ? (
        <Button
          data-testid={ `wedocs-used-on-all-${ tag }` }
          type="button"
          variant="outline"
          size="sm"
          className="mt-2"
          onClick={ () => setAll( true ) }
        >
          { __( 'Show all pages', 'wedocs' ) }
        </Button>
      ) : null }
    </div>
  );
}
