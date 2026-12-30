/**
 * A plugin-ui Button that goes somewhere: a screen of the app (`to`) or
 * another page (`href`, opened in a new tab when `external`).
 *
 * plugin-ui has no such part. Its Button rendered as a link announces itself
 * as a button; this one keeps the link's own role, so it reads as what it does.
 */

import { Button } from '@wedevs/plugin-ui';
import type { ComponentProps, JSX } from 'react';
import { Link } from 'react-router-dom';

type LinkButtonProps = Omit<
  ComponentProps< typeof Button >,
  'render' | 'nativeButton' | 'role'
> &
  (
    | { readonly to: string }
    | { readonly href: string; readonly external?: boolean }
  );

export function LinkButton( props: LinkButtonProps ): JSX.Element {
  if ( 'to' in props ) {
    const { to, ...button } = props;

    return (
      <Button
        { ...button }
        nativeButton={ false }
        role={ undefined }
        render={ <Link to={ to } /> }
      />
    );
  }

  const { href, external, ...button } = props;
  const newTab = external
    ? { target: '_blank', rel: 'noreferrer noopener' }
    : {};

  return (
    <Button
      { ...button }
      nativeButton={ false }
      role={ undefined }
      // eslint-disable-next-line jsx-a11y/anchor-has-content -- the Button renders its children inside this link.
      render={ <a href={ href } { ...newTab } /> }
    />
  );
}
