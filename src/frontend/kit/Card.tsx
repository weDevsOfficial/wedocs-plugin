import type { HTMLAttributes } from 'react';

import { cx } from './cx';

// The white box everything of a part sits in.
export function Card( {
  as: Tag = 'div',
  className,
  ...props
}: { as?: 'div' | 'li' | 'section' } & HTMLAttributes< HTMLElement > ) {
  return <Tag className={ cx( 'wedocs-fe-card', className ) } { ...props } />;
}
