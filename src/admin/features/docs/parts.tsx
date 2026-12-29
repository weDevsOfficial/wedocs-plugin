/** The small pieces the board, the list and the side panel share. */

import { Avatar, AvatarFallback, AvatarImage } from '@wedevs/plugin-ui';
import { useSelect } from '@wordpress/data';
import { createInterpolateElement } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Folder, Store } from 'lucide-react';
import { createElement } from 'react';
import type { JSX } from 'react';

import { Mark } from '@/shared/components/StatusDot';
import { docsStore } from '@/stores/docs';

import type { Section, Shape } from './types';

// What an icon is made of. Any other tag is not drawn.
const TAGS = [ 'path', 'circle', 'rect', 'line', 'polyline', 'ellipse' ];

/**
 * The shapes of an icon, drawn like the other icons of the app.
 * @param root0
 * @param root0.shapes
 * @param root0.className
 */
export function Drawing( {
  shapes,
  className,
}: {
  readonly shapes: readonly Shape[];
  readonly className: string;
} ): JSX.Element {
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={ 2 }
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      className={ `shrink-0 ${ className }` }
    >
      { shapes.map( ( [ tag, attributes ], key ) =>
        TAGS.includes( tag )
          ? createElement( tag, { key, ...attributes } )
          : null
      ) }
    </svg>
  );
}

const NO_SHAPES: readonly Shape[] = [];

/**
 * The icon somebody chose for a doc or a section, or what is there without one.
 * @param root0
 * @param root0.name
 * @param root0.className
 * @param root0.fallback
 */
export function EntryIcon( {
  name,
  className,
  fallback = null,
}: {
  readonly name?: string;
  readonly className: string;
  readonly fallback?: JSX.Element | null;
} ): JSX.Element | null {
  const shapes = useSelect(
    ( select ) => {
      if ( ! name ) {
        return undefined;
      }

      const { getIcons, getResolutionError } = select( docsStore );
      const icons = getIcons();

      if ( ! icons && ! getResolutionError( 'getIcons' ) ) {
        // They are on their way: keep the room, so that nothing jumps.
        return NO_SHAPES;
      }

      return icons?.find( ( icon ) => icon.name === name )?.shapes;
    },
    [ name ]
  );

  return shapes ? (
    <Drawing shapes={ shapes } className={ className } />
  ) : (
    fallback
  );
}

const COLOURS = [
  'text-violet-500',
  'text-sky-500',
  'text-orange-500',
  'text-emerald-500',
  'text-pink-500',
] as const;

/**
 * Its own icon or a folder, in a colour that stays with the section wherever it moves.
 * @param root0
 * @param root0.section
 * @param root0.className
 */
export function SectionIcon( {
  section: { id, icon },
  className,
}: {
  readonly section: Section;
  readonly className: string;
} ): JSX.Element | null {
  const look = `${ COLOURS[ id % COLOURS.length ] } ${ className }`;

  return (
    <EntryIcon
      name={ icon }
      className={ look }
      fallback={
        <Folder
          aria-hidden="true"
          className={ `shrink-0 fill-current ${ look }` }
        />
      }
    />
  );
}

/**
 * "12 articles" with the number in a style of its own.
 * @param root0
 * @param root0.count
 * @param root0.className
 */
export function ArticleCount( {
  count,
  className,
}: {
  readonly count: number;
  readonly className: string;
} ): JSX.Element {
  return createInterpolateElement(
    sprintf(
      /* translators: %d: number of articles. Keep the <count> tags around it. */
      _n(
        '<count>%d</count> article',
        '<count>%d</count> articles',
        count,
        'wedocs'
      ),
      count
    ),
    { count: <span className={ className } /> }
  );
}

/**
 * The last editor's avatar and name; the first letter while there is no picture.
 * @param root0
 * @param root0.editor
 */
export function LastEditor( {
  editor,
}: {
  readonly editor: NonNullable< Section[ 'editor' ] >;
} ): JSX.Element {
  return (
    <span className="flex min-w-0 items-center gap-2">
      <Avatar size={ 22 }>
        <AvatarImage src={ editor.avatarUrl } alt="" />
        <AvatarFallback
          aria-hidden="true"
          className="bg-secondary font-semibold text-secondary-foreground"
        >
          { [ ...editor.name ][ 0 ]?.toLocaleUpperCase() }
        </AvatarFallback>
      </Avatar>
      <span className="truncate">{ editor.name }</span>
    </span>
  );
}

/**
 * Says that readers of the site do not see a doc, because it is for Dokan vendors.
 * @param root0
 * @param root0.doc
 */
export function VendorMark( {
  doc,
}: {
  readonly doc: { readonly isVendor?: boolean };
} ): JSX.Element | null {
  return doc.isVendor ? (
    <Mark icon={ Store } label={ __( 'Only for vendors', 'wedocs' ) } />
  ) : null;
}
