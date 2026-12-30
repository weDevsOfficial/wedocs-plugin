/** Small drawings of the templates. One we do not know, from another plugin, gets a plain page. */

import type { JSX } from 'react';

import type { Look } from './TemplateControl';

// x, y, width, height, and the class of the fill, by default the quiet grey.
type Bar = readonly [ number, number, number, number, string? ];

const ACCENT = 'fill-primary/70';
const SOFT = 'fill-primary/30';
const PAPER = 'fill-card';
const DARK = 'fill-muted-foreground/60';

const times = ( count: number, bars: ( index: number ) => readonly Bar[] ) =>
  Array.from( { length: count }, ( _, index ) => bars( index ) ).flat();

const nav = times( 6, ( i ) => [ [ 6, 8 + i * 10, 26, 3 ] ] );
const text = ( x: number, width: number ) =>
  times( 6, ( i ) => [ [ x, 24 + i * 8, width, 3 ] ] );
const headings = times( 3, ( i ) => [ [ 128, 10 + i * 8, 24, 3 ] ] );
const side = times( 6, ( i ) => [
  [ 4, 8 + i * 11, 30, 6, i === 1 ? SOFT : undefined ],
] );

const THUMBS: Readonly< Record< string, readonly Bar[] > > = {
  'home-cards': [
    [ 4, 4, 152, 10, PAPER ],
    ...times( 2, ( i ) => [
      [ 4 + i * 78, 20, 74, 54, PAPER ],
      [ 10 + i * 78, 26, 9, 9, ACCENT ],
      [ 24 + i * 78, 29, 36, 4, DARK ],
      [ 10 + i * 78, 44, 50, 3 ],
      [ 10 + i * 78, 52, 44, 3 ],
      [ 10 + i * 78, 60, 48, 3 ],
    ] ),
  ],
  'home-help-desk': [
    [ 4, 3, 152, 34, ACCENT ],
    [ 12, 10, 60, 5, PAPER ],
    [ 12, 21, 74, 9, PAPER ],
    ...times( 6, ( i ) => {
      const x = 6 + ( i % 3 ) * 52;
      const y = 44 + Math.floor( i / 3 ) * 17;
      return [
        [ x, y, 11, 11, SOFT ],
        [ x + 15, y + 2, 26, 3, DARK ],
        [ x + 15, y + 8, 18, 2 ],
      ];
    } ),
  ],
  'home-tiles': [
    ...times( 2, ( doc ) => [
      [ 6, 6 + doc * 36, 42, 5, DARK ],
      ...times( 3, ( i ): readonly Bar[] => [
        [ 6 + i * 50, 16 + doc * 36, 47, 18, PAPER ],
        [ 10 + i * 50, 20 + doc * 36, 10, 10, SOFT ],
        [ 24 + i * 50, 22 + doc * 36, 22, 3, DARK ],
        [ 24 + i * 50, 28 + doc * 36, 14, 2 ],
      ] ),
    ] ),
  ],
  'home-directory': [
    [ 4, 5, 50, 6, DARK ],
    [ 104, 4, 52, 8, PAPER ],
    ...times( 9, ( i ) => [ [ 4 + i * 9, 18, 5, 5, i ? undefined : ACCENT ] ] ),
    ...times( 6, ( i ) => {
      const x = 4 + ( i % 3 ) * 54;
      const y = 31 + Math.floor( i / 3 ) * 24;
      return [
        [ x, y, 5, 5, ACCENT ],
        [ x, y + 7, 44, 1 ],
        [ x, y + 10, 34, 2, DARK ],
        [ x, y + 15, 28, 2, DARK ],
      ];
    } ),
  ],
  'home-tabs': [
    [ 50, 4, 60, 6, DARK ],
    [ 6, 17, 148, 12, PAPER ],
    ...times( 4, ( i ) => [
      [ 9 + i * 36, 20, 32, 6, i ? undefined : ACCENT ],
    ] ),
    ...times( 3, ( i ) => [
      [ 6 + i * 50, 36, 46, 38, PAPER ],
      [ 11 + i * 50, 42, 26, 4, DARK ],
      ...times( 3, ( line ): readonly Bar[] => [
        [ 11 + i * 50, 51 + line * 7, 34 - line * 4, 2 ],
      ] ),
    ] ),
  ],
  'home-blueprint': [
    [ 6, 8, 54, 7, DARK ],
    ...times( 2, ( i ) => [
      [ 0, 24 + i * 26, 160, 1 ],
      [ 6, 30 + i * 26, 9, 9, ACCENT ],
      [ 6, 43 + i * 26, 24, 3 ],
      [ 46, 31 + i * 26, 20, 3, DARK ],
      [ 46, 38 + i * 26, 28, 2 ],
      [ 86, 31 + i * 26, 20, 3, DARK ],
      [ 86, 38 + i * 26, 28, 2 ],
      [ 126, 31 + i * 26, 20, 3, DARK ],
      [ 126, 38 + i * 26, 28, 2 ],
    ] ),
    ...times( 3, ( i ) => [ [ 40 + i * 40, 24, 1, 52 ] ] ),
  ],
  'home-panel': [
    ...side,
    [ 42, 4, 114, 72, PAPER ],
    [ 52, 11, 12, 12, SOFT ],
    [ 52, 29, 44, 5, DARK ],
    ...times( 4, ( i ) => [
      [ 52, 42 + i * 8, 40, 3 ],
      [ 104, 42 + i * 8, 40, 3 ],
    ] ),
  ],
  'home-library': [
    ...[ ACCENT, 'fill-success', DARK, SOFT ].flatMap(
      ( fill, i ): readonly Bar[] => [
        [ 8 + i * 38, 10, 30, 48, fill ],
        [ 15 + i * 38, 17, 9, 9, PAPER ],
      ]
    ),
    [ 2, 58, 156, 5 ],
  ],
  'home-gallery': [
    [ 50, 4, 60, 6, DARK ],
    [ 40, 14, 80, 7, PAPER ],
    ...times( 3, ( i ) => [
      [ 6 + i * 50, 27, 46, 48, PAPER ],
      [ 6 + i * 50, 27, 46, 26, i === 1 ? ACCENT : SOFT ],
      [ 11 + i * 50, 58, 28, 4, DARK ],
      [ 11 + i * 50, 66, 34, 2 ],
    ] ),
  ],
  'article-classic': [
    ...nav,
    [ 38, 0, 1, 76 ],
    [ 48, 10, 56, 7, DARK ],
    ...text( 48, 66 ),
    ...headings,
  ],
  'article-reader': [
    [ 0, 0, 160, 10, PAPER ],
    [ 0, 9, 70, 2, ACCENT ],
    [ 46, 18, 66, 8, DARK ],
    ...times( 5, ( i ): readonly Bar[] => [ [ 46, 34 + i * 8, 68, 3 ] ] ),
  ],
  'article-compact': [
    ...times( 9, ( i ) => [ [ 5, 6 + i * 8, 24, 2 ] ] ),
    [ 34, 0, 1, 76 ],
    [ 41, 6, 44, 5, DARK ],
    ...times( 5, ( i ) => [ [ 41, 16 + i * 5, 72, 2 ] ] ),
    [ 41, 44, 30, 4, DARK ],
    ...times( 4, ( i ) => [ [ 41, 53 + i * 5, 72, 2 ] ] ),
    ...times( 5, ( i ) => [ [ 126, 8 + i * 6, 26, 2 ] ] ),
  ],
  'article-blueprint': [
    ...nav,
    [ 38, 0, 1, 76 ],
    [ 118, 0, 1, 76 ],
    [ 38, 20, 80, 1 ],
    [ 36, 18, 4, 4, ACCENT ],
    [ 116, 18, 4, 4, ACCENT ],
    [ 48, 8, 50, 6, DARK ],
    ...text( 48, 58 ).slice( 1 ),
    ...headings,
  ],
  'article-panel': [
    ...side,
    [ 42, 4, 114, 72, PAPER ],
    [ 52, 12, 44, 6, DARK ],
    ...text( 52, 60 ),
    ...headings,
  ],
  'article-banner': [
    [ 4, 3, 152, 13, ACCENT ],
    [ 10, 7, 30, 5, PAPER ],
    [ 98, 6, 52, 7, PAPER ],
    ...times( 5, ( i ): readonly Bar[] => [
      [ 6, 25 + i * 10, 26, 3 ],
      [ 46, 36 + i * 8, 68, 3 ],
    ] ),
    [ 46, 24, 50, 6, DARK ],
    ...times( 3, ( i ): readonly Bar[] => [ [ 128, 25 + i * 8, 24, 3 ] ] ),
  ],
};

const UNKNOWN: readonly Bar[] = [ [ 20, 10, 60, 7, DARK ], ...text( 20, 120 ) ];

// The same bars on a dark page.
const ON_DARK: Readonly< Record< string, string > > = {
  [ PAPER ]: 'fill-white/10',
  [ DARK ]: 'fill-white/75',
};

function Page( {
  bars,
  dark = false,
  className = '',
}: {
  readonly bars: readonly Bar[];
  readonly dark?: boolean;
  readonly className?: string;
} ): JSX.Element {
  const quiet = dark ? 'fill-white/25' : 'fill-muted-foreground/25';

  return (
    <svg
      viewBox="0 0 160 80"
      className={ `block w-full p-2 ${
        dark ? 'bg-[#14171e]' : 'bg-muted'
      } ${ className }` }
    >
      { bars.map( ( [ x, y, width, height, fill = quiet ], key ) => (
        <rect
          key={ key }
          x={ x }
          y={ y }
          width={ width }
          height={ height }
          rx={ Math.min( 2, height / 2 ) }
          className={ dark ? ON_DARK[ fill ] ?? fill : fill }
        />
      ) ) }
    </svg>
  );
}

export function TemplateThumb( {
  kind,
  name,
  look = 'light',
}: {
  /** `home`, `article` or `scheme`. */
  readonly kind: string;
  readonly name: string;
  readonly look?: Look;
} ): JSX.Element {
  const bars =
    THUMBS[ kind === 'scheme' ? 'home-panel' : `${ kind }-${ name }` ] ??
    UNKNOWN;
  const shown = kind === 'scheme' ? name : look;

  return (
    <span aria-hidden="true" className="relative block">
      <Page bars={ bars } dark={ shown === 'dark' } />
      { shown === 'auto' ? (
        <Page
          bars={ bars }
          dark
          className="absolute inset-0 [clip-path:polygon(60%_0,100%_0,100%_100%,40%_100%)]"
        />
      ) : null }
    </span>
  );
}
