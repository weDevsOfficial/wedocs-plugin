/**
 * A picture of each screen of weDocs Pro, with made-up content. Nothing in it
 * can be pressed, and screen readers skip it: the page says in words what the
 * screen does.
 */

import { Badge, Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { EllipsisVertical, GripVertical } from 'lucide-react';
import type { ComponentType, JSX, ReactNode } from 'react';

function Row( {
  title,
  text,
  children,
}: {
  readonly title: string;
  readonly text: string;
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <div className="flex items-center gap-3 px-5 py-4">
      <GripVertical className="size-4.5 shrink-0 text-muted-foreground/60" />
      <div className="min-w-0 flex-1">
        <p className="truncate text-[15px] font-semibold leading-6">
          { title }
        </p>
        <p className="truncate text-sm leading-6 text-muted-foreground">
          { text }
        </p>
      </div>
      { children }
      <EllipsisVertical className="size-4.5 shrink-0 text-muted-foreground" />
    </div>
  );
}

function Rows( {
  title,
  children,
}: {
  readonly title: string;
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <Card className="gap-0 py-0 shadow-card ring-0">
      <p className="border-b border-border px-5 py-4 text-base font-semibold">
        { title }
      </p>
      <div className="divide-y divide-border">{ children }</div>
    </Card>
  );
}

// Drawn, because a real one could be reached with the keyboard.
export function SwitchPicture( { on }: { readonly on: boolean } ): JSX.Element {
  return (
    <span
      className={ `flex h-5 w-9 shrink-0 items-center rounded-full p-0.5 ${
        on ? 'justify-end bg-primary' : 'bg-muted-foreground/30'
      }` }
    >
      <span className="size-4 rounded-full bg-white" />
    </span>
  );
}

function Changelogs(): JSX.Element {
  const entries = [
    {
      title: 'v2.5.0',
      text: __( 'Released 12 August', 'wedocs' ),
      category: __( 'New feature', 'wedocs' ),
      className: 'bg-sky-100 text-sky-800',
    },
    {
      title: 'v2.4.3',
      text: __( 'Released 29 July', 'wedocs' ),
      category: __( 'Fixes', 'wedocs' ),
      className: 'bg-amber-100 text-amber-800',
    },
    {
      title: 'v2.4.2',
      text: __( 'Released 15 July', 'wedocs' ),
      category: __( 'Improvements', 'wedocs' ),
      className: 'bg-emerald-100 text-emerald-800',
    },
  ];

  return (
    <Rows title={ __( 'Releases', 'wedocs' ) }>
      { entries.map( ( { title, text, category, className } ) => (
        <Row key={ title } title={ title } text={ text }>
          <Badge className={ className }>{ category }</Badge>
        </Row>
      ) ) }
    </Rows>
  );
}

function Glossaries(): JSX.Element {
  const terms = [
    {
      term: __( 'Cloudflare', 'wedocs' ),
      text: __(
        'A service that sits in front of your site to speed it up and keep it online.',
        'wedocs'
      ),
      on: true,
    },
    {
      term: __( 'DNS', 'wedocs' ),
      text: __(
        'The address book of the internet: it turns a domain name into a server address.',
        'wedocs'
      ),
      on: true,
    },
    {
      term: __( 'SSL', 'wedocs' ),
      text: __(
        'The padlock in the address bar: it encrypts traffic between a reader and your site.',
        'wedocs'
      ),
      on: false,
    },
  ];

  return (
    <Rows title={ __( 'Terms', 'wedocs' ) }>
      { terms.map( ( { term, text, on } ) => (
        <Row key={ term } title={ term } text={ text }>
          <SwitchPicture on={ on } />
        </Row>
      ) ) }
    </Rows>
  );
}

function Permissions(): JSX.Element {
  const edit = __( 'Can edit', 'wedocs' );
  const view = __( 'Can view', 'wedocs' );
  const roles = [
    [ __( 'Administrators', 'wedocs' ), edit ],
    [ __( 'Editors', 'wedocs' ), edit ],
    [ __( 'Authors', 'wedocs' ), view ],
    [ __( 'Subscribers', 'wedocs' ), view ],
  ] as const;

  return (
    <Rows title={ __( 'Who can edit this doc', 'wedocs' ) }>
      { roles.map( ( [ role, can ] ) => (
        <div
          key={ role }
          className="flex items-center justify-between gap-4 px-5 py-3"
        >
          <span className="text-[15px] font-medium">{ role }</span>
          <span className="w-36 rounded-xl border border-border px-3.5 py-2 text-sm">
            { can }
          </span>
        </div>
      ) ) }
    </Rows>
  );
}

const SAMPLES: Readonly< Record< string, ComponentType > > = {
  changelogs: Changelogs,
  glossaries: Glossaries,
  permissions: Permissions,
};

export function Sample( {
  id,
}: {
  /** Id of the navigation entry. */
  readonly id: string;
} ): JSX.Element | null {
  const Picture = SAMPLES[ id ];

  return Picture ? (
    <div
      aria-hidden="true"
      className="pointer-events-none select-none px-6 pb-8 opacity-70"
    >
      <Picture />
    </div>
  ) : null;
}
