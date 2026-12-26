import type { MouseEvent, ReactNode } from 'react';

import { cx } from './cx';
import { Icon } from './Icon';

const DURATION = 200;

// Turns the arrow at the start of the motion, not when the panel is gone.
const CLOSING = 'wedocs-fe-accordion__item--closing';

// Open or close a `<details>` with a short motion. The browser does it at once
// when the reader wants no motion.
function slide( event: MouseEvent< HTMLElement > ) {
  const details = event.currentTarget.parentElement as HTMLDetailsElement;
  const panel = event.currentTarget.nextElementSibling as HTMLElement;

  if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
    return;
  }

  event.preventDefault();

  // While it closes the item still counts as open; a click then opens it again, from where it is.
  const closing = details.open && ! details.classList.contains( CLOSING );
  const from = details.open ? panel.offsetHeight : 0;

  panel.getAnimations().forEach( ( motion ) => motion.cancel() );
  details.classList.toggle( CLOSING, closing );
  details.open = true;

  const motion = panel.animate(
    [
      { height: `${ from }px`, overflow: 'hidden' },
      {
        height: closing ? '0' : `${ panel.offsetHeight }px`,
        overflow: 'hidden',
      },
    ],
    { duration: DURATION, easing: 'ease' }
  );

  if ( closing ) {
    motion.onfinish = () => {
      details.open = false;
      details.classList.remove( CLOSING );
    };
  }
}

// The frame around the items of an accordion.
export function Accordion( {
  className,
  children,
}: {
  className?: string;
  children: ReactNode;
} ) {
  return (
    <div className={ cx( 'wedocs-fe-accordion', className ) }>{ children }</div>
  );
}

// One item: a native `<details>`, so it works before and without the script.
export function AccordionItem( {
  label,
  open,
  html,
  hooks = [],
  testIds,
}: {
  label: string;
  open: boolean;
  /** Content, markup that the server has made safe. */
  html: string;
  /** More classes for the item, its head, its panel and its body. */
  hooks?: string[];
  /** Test ids of the item, its head and its body, unique on the page. */
  testIds: [ string, string, string ];
} ) {
  return (
    <details
      className={ cx( 'wedocs-fe-accordion__item', hooks[ 0 ] ) }
      open={ open }
      data-testid={ testIds[ 0 ] }
    >
      {  }
      <summary
        className={ cx( 'wedocs-fe-accordion__head', hooks[ 1 ] ) }
        data-testid={ testIds[ 1 ] }
        onClick={ slide }
      >
        <span className="wedocs-fe-accordion__label">{ label }</span>
        <Icon name="chevron" />
      </summary>
      <div className={ cx( 'wedocs-fe-accordion__panel', hooks[ 2 ] ) }>
        <div
          className={ cx( 'wedocs-fe-accordion__body', hooks[ 3 ] ) }
          data-testid={ testIds[ 2 ] }
          dangerouslySetInnerHTML={ { __html: html } }
        />
      </div>
    </details>
  );
}
