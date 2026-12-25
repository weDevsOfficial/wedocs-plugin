/** A choice between templates, its options, and a live picture of a page with both. */

import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { JSX, ReactNode } from 'react';

import { settingsStore } from '@/stores/settings';

/** Width the page in the picture is drawn at, before it is made smaller. */
const PAGE_WIDTH = 1280;

export function TemplateSection( {
  choice,
  options,
  url,
  note,
}: {
  readonly choice: ReactNode;
  readonly options: readonly ReactNode[];
  /** Address of the page to show, '' for none. */
  readonly url: string;
  /** Why there is none. */
  readonly note: string;
} ): JSX.Element {
  return (
    <div className="pb-6">
      { choice }
      <div
        className={
          options.length
            ? 'grid items-start gap-x-8 gap-y-4 xl:grid-cols-[17rem_minmax(0,1fr)]'
            : ''
        }
      >
        { options.length ? (
          <div className="divide-y divide-border">{ options }</div>
        ) : null }
        { url ? (
          <Preview url={ url } />
        ) : (
          <p
            data-testid="wedocs-template-note"
            className="rounded-xl border border-dashed border-border px-5 py-8 text-center text-sm leading-6 text-muted-foreground"
          >
            { note }
          </p>
        ) }
      </div>
    </div>
  );
}

function Preview( { url }: { readonly url: string } ): JSX.Element {
  const { settings, draft } = useSelect( ( select ) => {
    const store = select( settingsStore );
    return { settings: store.getSettings(), draft: store.getDraft() };
  }, [] );
  const address = useMemo( () => {
    const values = Object.entries( { ...settings?.values, ...draft } ).filter(
      ( [ key ] ) => key.startsWith( 'templates.' )
    );
    const page = new URL( url );
    page.searchParams.set(
      'wedocs_preview',
      JSON.stringify( Object.fromEntries( values ) )
    );
    return page.href;
  }, [ url, settings, draft ] );
  const [ shown, setShown ] = useState( address );
  const [ loading, setLoading ] = useState( true );
  const [ scale, setScale ] = useState( 0 );
  const frame = useRef< HTMLDivElement >( null );

  useEffect( () => {
    if ( address === shown ) {
      return undefined;
    }

    // Not a page for every letter that is typed.
    const timer = setTimeout( () => {
      setLoading( true );
      setShown( address );
    }, 400 );
    return () => clearTimeout( timer );
  }, [ address, shown ] );

  useEffect( () => {
    const measure = new ResizeObserver( ( [ entry ] ) =>
      setScale( entry!.contentRect.width / PAGE_WIDTH )
    );
    measure.observe( frame.current! );
    return () => measure.disconnect();
  }, [] );

  return (
    <div
      ref={ frame }
      aria-busy={ loading }
      className="sticky top-4 h-[26rem] overflow-hidden rounded-xl border border-border bg-white"
    >
      { /* Only a picture: nothing in it can be clicked or reached with Tab. */ }
      <iframe
        data-testid="wedocs-template-preview"
        title={ __( 'Preview of the template', 'wedocs' ) }
        src={ shown }
        tabIndex={ -1 }
        onLoad={ () => setLoading( false ) }
        className="pointer-events-none origin-top-left border-0 transition-opacity rtl:origin-top-right"
        style={ {
          width: PAGE_WIDTH,
          height: scale ? 416 / scale : 0,
          opacity: loading ? 0.4 : 1,
          transform: `scale(${ scale })`,
        } }
      />
    </div>
  );
}
