import type {
  AnchorHTMLAttributes,
  ButtonHTMLAttributes,
  ReactNode,
} from 'react';

import { cx } from './cx';

interface Look {
  variant?: 'primary' | 'secondary' | 'ghost';
  size?: 'md' | 'sm';
  className?: string;
  children?: ReactNode;
}

// Class list of a button, also for an element that only looks like one.
export const buttonClass = ( {
  variant = 'primary',
  size = 'md',
  className,
}: Look = {} ) =>
  cx(
    'wedocs-fe-btn',
    `wedocs-fe-btn--${ variant }`,
    size === 'sm' && 'wedocs-fe-btn--sm',
    className
  );

// A button, or a link that looks like one when it has an `href`.
export function Button( {
  variant,
  size,
  className,
  ...props
}: Look &
  (
    | ( { href: string } & AnchorHTMLAttributes< HTMLAnchorElement > )
    | ( { href?: undefined } & ButtonHTMLAttributes< HTMLButtonElement > )
  ) ) {
  const look = buttonClass( { variant, size, className } );

  if ( props.href !== undefined ) {
    // eslint-disable-next-line jsx-a11y/anchor-has-content -- the content is in the props.
    return <a className={ look } { ...props } />;
  }

  return <button type="button" className={ look } { ...props } />;
}
