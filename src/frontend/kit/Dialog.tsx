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
  className,
  onClose,
  children,
}: {
  title: string;
  /** Keep the title for screen readers only. */
  hideTitle?: boolean;
  className?: string;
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

    // The page behind stays where it is, also where the scroll bar has a width.
    page.style.paddingRight = `${ window.innerWidth - page.clientWidth }px`;
    page.style.overflow = 'hidden';

    dialog.showModal();
    dialog.querySelector< HTMLElement >( '[data-autofocus]' )?.focus();

    return () => {
      page.style.overflow = overflow;
      page.style.paddingRight = paddingRight;
      dialog.close();
    };
  }, [] );

  return (
    // eslint-disable-next-line jsx-a11y/no-noninteractive-element-interactions -- a click on the backdrop; Escape and the button do the same.
    <dialog
      ref={ ref }
      className={ cx( 'wedocs-fe-dialog', className ) }
      aria-labelledby={ id }
      onClose={ onClose }
      onMouseDown={ ( event: MouseEvent ) =>
        event.target === event.currentTarget && onClose()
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
