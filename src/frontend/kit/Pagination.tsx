import type { MouseEvent } from 'react';

import { buttonClass } from './Button';
import { cx } from './cx';
import { Icon } from './Icon';

/** What `Frontend\Kit::pagination_data()` answers. */
export interface PaginationData {
  page: number;
  /** `page` 0 stands for the pages left out in between. */
  items: { page: number; url?: string }[];
  prev: string;
  next: string;
  text: { label: string; prev: string; next: string; info: string };
}

// Page numbers. Every one of them is a link, which `onOpen` may follow without
// loading the page. The PHP drawing is `Frontend\Kit::pagination()`.
export function Pagination( {
  data,
  testId,
  onOpen,
}: {
  data: PaginationData;
  /** Test id, unique on the page. */
  testId: string;
  onOpen: ( url: string ) => void;
} ) {
  const open = ( event: MouseEvent< HTMLAnchorElement > ) => {
    // A click that asks for a new tab or window stays with the browser.
    if ( event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
      return;
    }

    event.preventDefault();
    onOpen( event.currentTarget.href );
  };

  const step = ( name: 'prev' | 'next' ) => {
    const url = data[ name ];
    const label = (
      <span className="wedocs-fe-btn__label">{ data.text[ name ] }</span>
    );
    const content = (
      <>
        { name === 'prev' && <Icon name="prev" /> }
        { label }
        { name === 'next' && <Icon name="next" /> }
      </>
    );
    const look = buttonClass( {
      variant: 'secondary',
      className: cx(
        `wedocs-pagination__${ name }`,
        ! url && 'wedocs-fe-btn--off wedocs-pagination__disabled'
      ),
    } );

    return url ? (
      <a
        className={ look }
        href={ url }
        data-testid={ `${ testId }-${ name }` }
        onClick={ open }
      >
        { content }
      </a>
    ) : (
      <span className={ look } data-testid={ `${ testId }-${ name }` }>
        { content }
      </span>
    );
  };

  return (
    <nav
      className="wedocs-fe-pagination wedocs-pagination"
      aria-label={ data.text.label }
      data-testid={ testId }
    >
      { step( 'prev' ) }
      <ul className="wedocs-fe-pages">
        { data.items.map( ( { page, url }, index ) => (
          <li
            key={ page || `gap-${ index }` }
            className="wedocs-fe-pages__item"
          >
            { page ? (
              <a
                className={ cx(
                  'wedocs-fe-page',
                  page === data.page && 'wedocs-fe-page--current'
                ) }
                href={ url }
                aria-current={ page === data.page ? 'page' : undefined }
                data-testid={ `${ testId }-page-${ page }` }
                onClick={ open }
              >
                { page }
              </a>
            ) : (
              '…'
            ) }
          </li>
        ) ) }
      </ul>
      <span
        className="wedocs-fe-pagination__info wedocs-pagination__info"
        data-testid={ `${ testId }-info` }
      >
        { data.text.info }
      </span>
      { step( 'next' ) }
    </nav>
  );
}
