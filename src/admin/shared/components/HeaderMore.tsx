/** Links and actions in the header beside its filters. Where there is little room they are in one menu. */

import {
  Button,
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { EllipsisVertical } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { JSX } from 'react';

import { HEADER_PILL } from './HeaderMenu';
import { LinkButton } from './LinkButton';

export interface HeaderAction {
  readonly testId: string;
  readonly label: string;
  readonly icon: LucideIcon;
  /** Another page. Left out, `onClick` says what happens. */
  readonly href?: string;
  /** Whether the page opens in a new tab. */
  readonly external?: boolean;
  readonly onClick?: () => void;
}

export function HeaderMore( {
  testId,
  items,
}: {
  readonly testId: string;
  readonly items: readonly HeaderAction[];
} ): JSX.Element {
  return (
    <>
      <div className="hidden gap-3 xl:flex">
        { items.map(
          ( { testId: id, label, icon: Icon, href, external, onClick } ) =>
            href ? (
              <LinkButton
                key={ id }
                data-testid={ id }
                variant="ghost"
                className={ HEADER_PILL }
                href={ href }
                external={ external }
              >
                <Icon aria-hidden="true" />
                { label }
              </LinkButton>
            ) : (
              <Button
                key={ id }
                data-testid={ id }
                variant="ghost"
                className={ HEADER_PILL }
                onClick={ onClick }
              >
                <Icon aria-hidden="true" />
                { label }
              </Button>
            )
        ) }
      </div>
      <div className="xl:hidden">
        <DropdownMenu>
          <DropdownMenuTrigger
            data-testid={ testId }
            render={ <Button variant="ghost" className={ HEADER_PILL } /> }
          >
            <EllipsisVertical aria-hidden="true" />
            { __( 'More', 'wedocs' ) }
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" className="w-auto min-w-48">
            { items.map(
              ( {
                testId: id,
                label,
                icon: Icon,
                href,
                external,
                onClick,
              } ) => (
                <DropdownMenuItem
                  key={ id }
                  data-testid={ `${ id }-in-menu` }
                  onClick={ onClick }
                  render={
                    href ? (
                      // eslint-disable-next-line jsx-a11y/anchor-has-content -- the item renders its children inside this link.
                      <a
                        href={ href }
                        { ...( external
                          ? { target: '_blank', rel: 'noreferrer' }
                          : {} ) }
                      />
                    ) : undefined
                  }
                >
                  <Icon aria-hidden="true" />
                  { label }
                </DropdownMenuItem>
              )
            ) }
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    </>
  );
}
