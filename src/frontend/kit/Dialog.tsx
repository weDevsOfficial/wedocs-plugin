import { useId, useLayoutEffect, useRef } from 'react';
import type { MouseEvent, ReactNode } from 'react';

import { text } from '../config';
import { cx } from './cx';
import { Icon } from './Icon';

// A modal dialog: the browser's own, which keeps the focus inside, closes on
// Escape, lies above everything whatever the theme's z-index, and gives the
// focus back. It is open as long as it is drawn.
//
// The element with `data-autofocus` gets the focus first.
export function Dialog( {
  title,
  hideTitle = false,
  keepScroll = false,
  className,
  testId,
  onClose,
  children,
}: {
  title: string;
  /** Keep the title for screen readers only. */
  hideTitle?: boolean;
  /** Let the page behind scroll, for a dialog that leaves it in view. */
  keepScroll?: boolean;
  className?: string;
  /** Test id, unique on the page. */
  testId: string;
  onClose: () => void;
  children: ReactNode;
} ) {
  const ref = useRef< HTMLDialogElement >( null );
  const id = useId();

  // Not useEffect(): its clean-up runs when the element is gone, and the focus could not go back.
  useLayoutEffect( () => {
    const dialog = ref.current as HTMLDialogElement;
    const page = document.documentElement;
    const { overflow, paddingRight } = page.style;

    if ( ! keepScroll ) {
      // The page behind stays where it is, also where the scroll bar has a width.
      page.style.paddingRight = `${ window.innerWidth - page.clientWidth }px`;
      page.style.overflow = 'hidden';
    }

    dialog.showModal();
    dialog.querySelector< HTMLElement >( '[data-autofocus]' )?.focus();

    return () => {
      page.style.overflow = overflow;
      page.style.paddingRight = paddingRight;
      dialog.close();
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps -- only when it opens and closes.
  }, [] );

  return (
    // eslint-disable-next-line jsx-a11y/no-noninteractive-element-interactions -- a click on the backdrop; Escape and the button do the same.
    <dialog
      ref={ ref }
      className={ cx( 'wedocs-fe-dialog', className ) }
      aria-labelledby={ id }
      data-testid={ testId }
      onClose={ onClose }
      onMouseDown={ ( event: MouseEvent ) =>
        // Not on the second half of the double click that has opened it.
        event.target === event.currentTarget && event.detail < 2 && onClose()
      }
    >
      <div className="wedocs-fe-dialog__box">
        <div className="wedocs-fe-dialog__head">
          <h2
            id={ id }
            className={ cx(
              'wedocs-fe-dialog__title',
              hideTitle && 'wedocs-fe-hidden'
            ) }
          >
            { title }
          </h2>
          <button
            type="button"
            className="wedocs-fe-dialog__close"
            aria-label={ text( 'close' ) }
            data-testid={ `${ testId }-close` }
            onClick={ onClose }
          >
            <Icon name="close" />
          </button>
        </div>
        { children }
      </div>
    </dialog>
  );
}
