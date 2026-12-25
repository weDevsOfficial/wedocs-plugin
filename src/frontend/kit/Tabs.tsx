import { useId, useState } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';

import { cx } from './cx';

interface Tab {
  id: string;
  label: string;
  content: ReactNode;
}

// Tabs with their panels. The arrow keys, Home and End move between them.
export function Tabs( {
  tabs,
  label,
  initial,
}: {
  tabs: Tab[];
  label: string;
  initial?: string;
} ) {
  const base = useId();
  const [ open, setOpen ] = useState( initial ?? tabs[ 0 ]?.id );

  const onKeyDown = ( event: KeyboardEvent< HTMLDivElement > ) => {
    const at = tabs.findIndex( ( tab ) => tab.id === open );
    const rtl = getComputedStyle( event.currentTarget ).direction === 'rtl';
    const to = {
      ArrowRight: rtl ? at - 1 : at + 1,
      ArrowLeft: rtl ? at + 1 : at - 1,
      Home: 0,
      End: tabs.length - 1,
    }[ event.key ];
    const next =
      to === undefined ? undefined : tabs[ ( to + tabs.length ) % tabs.length ];

    if ( next ) {
      event.preventDefault();
      setOpen( next.id );
      document.getElementById( `${ base }-${ next.id }` )?.focus();
    }
  };

  return (
    <div className="wedocs-fe-tabs">
      <div
        className="wedocs-fe-tabs__list"
        role="tablist"
        aria-label={ label }
        tabIndex={ -1 }
        onKeyDown={ onKeyDown }
      >
        { tabs.map( ( { id, label: name } ) => (
          <button
            key={ id }
            id={ `${ base }-${ id }` }
            type="button"
            role="tab"
            aria-selected={ id === open }
            aria-controls={ `${ base }-${ id }-panel` }
            tabIndex={ id === open ? 0 : -1 }
            className={ cx(
              'wedocs-fe-tabs__tab',
              id === open && 'wedocs-fe-tabs__tab--open'
            ) }
            onClick={ () => setOpen( id ) }
          >
            { name }
          </button>
        ) ) }
      </div>
      { tabs.map( ( { id, content } ) => (
        <div
          key={ id }
          id={ `${ base }-${ id }-panel` }
          role="tabpanel"
          aria-labelledby={ `${ base }-${ id }` }
          hidden={ id !== open }
          className="wedocs-fe-tabs__panel"
        >
          { content }
        </div>
      ) ) }
    </div>
  );
}
