/** The pictures beside the words of the upgrade window, one after the other: what weDocs Pro adds, drawn small. */

import { __, sprintf } from '@wordpress/i18n';
import {
  Bot,
  ChevronDown,
  FileText,
  Folder,
  Layers,
  Send,
  Shield,
  Tag,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { JSX, ReactNode } from 'react';

const PACE = 3500;

// A line of text that is not there to be read.
function Line( { className }: { readonly className: string } ): JSX.Element {
  return (
    <span className={ `block h-1.5 rounded-full bg-muted ${ className }` } />
  );
}

function Head( {
  icon,
  children,
}: {
  readonly icon: ReactNode;
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <p className="flex items-center gap-2 border-b border-border px-4 py-3 text-[13px] leading-5 font-semibold text-foreground [&>svg]:size-4 [&>svg]:text-primary">
      { icon }
      { children }
    </p>
  );
}

function Permissions(): JSX.Element {
  const edit = __( 'Can edit', 'wedocs' );
  const view = __( 'Can view', 'wedocs' );

  return (
    <>
      <Head icon={ <Shield /> }>{ __( 'Permissions', 'wedocs' ) }</Head>
      <div className="flex flex-col gap-2.5 p-4">
        { [
          [ __( 'Administrator', 'wedocs' ), edit ],
          [ __( 'Editor', 'wedocs' ), edit ],
          [ __( 'Author', 'wedocs' ), view ],
          [ __( 'Subscriber', 'wedocs' ), view ],
        ].map( ( [ role, right ] ) => (
          <p
            key={ role }
            className="flex items-center justify-between gap-2 text-xs leading-5"
          >
            { role }
            <span className="flex items-center gap-1 rounded-md border border-border px-2 py-0.5 text-[11px] text-muted-foreground">
              { right }
              <ChevronDown className="size-3" />
            </span>
          </p>
        ) ) }
      </div>
    </>
  );
}

function Levels(): JSX.Element {
  return (
    <>
      <Head icon={ <Layers /> }>
        { __( 'Seven levels in a doc', 'wedocs' ) }
      </Head>
      <div className="flex flex-col gap-2 p-4">
        { [ 'w-20', 'w-16', 'w-18', 'w-14', 'w-16', 'w-12', 'w-14' ].map(
          ( width, level ) => (
            <span
              key={ level }
              style={ { marginInlineStart: level * 14 } }
              className="relative flex items-center gap-2"
            >
              { level ? (
                <span className="absolute -start-2 -top-2.5 h-4.5 w-1.5 rounded-es-md border-s border-b border-dashes" />
              ) : null }
              { level ? (
                <FileText
                  className={ `size-3.5 ${
                    level === 6 ? 'text-muted-foreground' : 'text-primary'
                  }` }
                />
              ) : (
                <Folder className="size-3.5 text-primary" />
              ) }
              <Line className={ width } />
              { level < 6 ? (
                <span className="rounded-full bg-primary/10 px-1.5 text-[10px] leading-4 font-medium text-primary">
                  { 6 - level }
                </span>
              ) : null }
            </span>
          )
        ) }
      </div>
    </>
  );
}

function Chat(): JSX.Element {
  return (
    <>
      <Head icon={ <Bot /> }>{ __( 'A.I. Chat', 'wedocs' ) }</Head>
      <div className="flex flex-col gap-2.5 p-4 text-[11px] leading-4">
        <p className="ms-auto max-w-[80%] rounded-xl rounded-ee-sm bg-primary px-3 py-2 text-primary-foreground">
          { __( 'How do I get a refund?', 'wedocs' ) }
        </p>
        <div className="me-auto max-w-[85%] rounded-xl rounded-es-sm bg-muted px-3 py-2">
          { __( 'Open Billing and choose the order.', 'wedocs' ) }
          <span className="mt-1.5 flex items-center gap-1 text-primary">
            <FileText className="size-3" />
            { __( 'Refunds', 'wedocs' ) }
          </span>
        </div>
        <span className="mt-1 flex items-center justify-between rounded-lg border border-border px-3 py-2 text-muted-foreground">
          { __( 'Ask a question', 'wedocs' ) }
          <Send className="size-3.5 text-primary" />
        </span>
      </div>
    </>
  );
}

function Changelog(): JSX.Element {
  return (
    <>
      <Head icon={ <Tag /> }>{ __( 'Changelog', 'wedocs' ) }</Head>
      <div className="flex flex-col gap-3.5 p-4">
        { (
          [
            [ '2.5.0', __( 'New', 'wedocs' ), 'bg-[#DDF5E4] text-[#17663A]' ],
            [ '2.4.3', __( 'Fixed', 'wedocs' ), 'bg-[#FFE9CC] text-[#8A4B00]' ],
            [
              '2.4.2',
              __( 'Improved', 'wedocs' ),
              'bg-[#DCE8FF] text-[#1E4596]',
            ],
          ] as const
         ).map( ( [ version, kind, color ] ) => (
          <div key={ version }>
            <p className="flex items-center gap-2 text-xs leading-5 font-semibold">
              { version }
              <span
                className={ `rounded-full px-2 text-[10px] leading-4 font-medium ${ color }` }
              >
                { kind }
              </span>
            </p>
            <Line className="mt-1.5 w-full" />
            <Line className="mt-1.5 w-2/3" />
          </div>
        ) ) }
      </div>
    </>
  );
}

const SLIDES = [
  [
    __( 'Permissions', 'wedocs' ),
    Permissions,
    'bg-[#FFF0D1]',
    'border-[#D9B25F] bg-[#FBE3AE]',
  ],
  [
    __( 'Seven levels in a doc', 'wedocs' ),
    Levels,
    'bg-[#F1DFFF]',
    'border-[#B98BDB] bg-[#E8CDFD]',
  ],
  [
    __( 'A.I. Chat', 'wedocs' ),
    Chat,
    'bg-[#DCE4FF]',
    'border-[#8A9FE0] bg-[#CBD7FF]',
  ],
  [
    __( 'Changelog', 'wedocs' ),
    Changelog,
    'bg-[#FFDCDC]',
    'border-[#DE9494] bg-[#FFCACA]',
  ],
] as const;

export function UpgradeSlides(): JSX.Element {
  const [ shown, setShown ] = useState( 0 );
  // They stand still under the mouse, once one was chosen, and for who wants less motion.
  const [ isHeld, setHeld ] = useState( false );
  const [ isChosen, setChosen ] = useState(
    () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
  );

  useEffect( () => {
    if ( isHeld || isChosen ) {
      return undefined;
    }

    const timer = setInterval(
      () => setShown( ( now ) => ( now + 1 ) % SLIDES.length ),
      PACE
    );

    return () => clearInterval( timer );
  }, [ isHeld, isChosen ] );

  return (
    <div
      onMouseEnter={ () => setHeld( true ) }
      onMouseLeave={ () => setHeld( false ) }
      className="hidden w-80 shrink-0 md:block"
    >
      <div
        aria-hidden="true"
        className="relative h-86 overflow-hidden rounded-2xl select-none"
      >
        { SLIDES.map( ( [ name, Picture, ground, frame ], index ) => (
          <div
            key={ name }
            className={ `absolute inset-0 flex items-center justify-center transition-opacity duration-500 ${ ground } ${
              index === shown ? 'opacity-100' : 'opacity-0'
            }` }
          >
            <div className="relative w-56">
              <span
                className={ `absolute -start-5 top-5 -bottom-5 end-5 rounded-lg border-2 border-dashed ${ frame }` }
              />
              <div className="relative rounded-lg bg-card text-foreground shadow-card">
                <Picture />
              </div>
            </div>
          </div>
        ) ) }
      </div>
      <div className="mt-2 flex justify-center">
        { SLIDES.map( ( [ name ], index ) => (
          <button
            key={ name }
            type="button"
            data-testid={ `wedocs-upgrade-slide-${ index + 1 }` }
            aria-label={ sprintf(
              /* translators: %s: what a picture shows. */
              __( 'Show the picture: %s', 'wedocs' ),
              name
            ) }
            aria-current={ index === shown }
            onClick={ () => {
              setShown( index );
              setChosen( true );
            } }
            className="flex size-6 cursor-pointer items-center justify-center rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring"
          >
            <span
              className={ `size-2 rounded-full ${
                index === shown ? 'bg-primary' : 'bg-muted-foreground/40'
              }` }
            />
          </button>
        ) ) }
      </div>
    </div>
  );
}
