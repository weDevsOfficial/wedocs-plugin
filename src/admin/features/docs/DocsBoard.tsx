/** The docs as a board or as cards: a column or a group per doc, a card per section. */

import { Badge } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { memo, useMemo } from 'react';
import type { JSX } from 'react';

import { Board } from '@/shared/board/Board';
import type { BoardProps } from '@/shared/board/Board';
import { CardGrid } from '@/shared/board/CardGrid';
import type { Move } from '@/shared/board/layout';
import { StatusDot } from '@/shared/components/StatusDot';
import type { View } from '@/shared/components/ViewSwitch';

import { useEditing } from './editing';
import { AddButton, EntryItems, TrashItem } from './EntryMenu';
import { DocBadges, DocMenu, docItem } from './extras';
import { articleCount } from './model';
import type { DocColumn } from './model';
import { ArticleCount, EntryIcon } from './parts';
import { CardFace } from './SectionCard';
import { SectionMenu } from './SectionMenu';
import type { Section } from './types';

interface DocsBoardProps {
  readonly view: Exclude< View, 'list' >;
  readonly docs: readonly DocColumn[];
  readonly onOpen: ( section: Section ) => void;
  /** Left out, the cards stay where they are. */
  readonly onMove?: Move< Section >;
  /** Text for screen readers while a card is in the hand. */
  readonly onAnnounce: ( message: string ) => void;
}

const Head = memo(
  ( {
    doc,
    wide,
  }: {
    readonly doc: DocColumn;
    /** Whether there is room for the marks beside the title. A column of the board has none. */
    readonly wide: boolean;
  } ): JSX.Element => {
    const count = articleCount( doc );
    const item = docItem( doc );

    return (
      <>
        <StatusDot status={ doc.status } />
        <EntryIcon name={ doc.icon } className="size-5.5 text-primary" />
        <h2
          title={ doc.title }
          className={ `min-w-0 truncate text-xl leading-7.5 font-medium ${
            wide ? '' : 'flex-1'
          }` }
        >
          { doc.title }
        </h2>
        { wide ? <DocBadges item={ item } /> : null }
        <Badge variant="secondary" className="ms-auto h-7.5 px-3.5 text-sm">
          <span aria-hidden="true">{ count }</span>
          <span className="sr-only">
            <ArticleCount count={ count } className="" />
          </span>
        </Badge>
        <DocMenu
          item={ item }
          after={ useEditing() && <TrashItem type="doc" entry={ doc } /> }
        >
          <EntryItems type="doc" entry={ doc } />
        </DocMenu>
        { wide ? null : (
          <div className="flex basis-full items-center gap-2 ps-4.5 empty:hidden">
            <DocBadges item={ item } />
          </div>
        ) }
      </>
    );
  }
);

export function DocsBoard( {
  view,
  docs,
  onOpen,
  onMove,
  onAnnounce,
}: DocsBoardProps ): JSX.Element {
  const shared = useMemo<
    Pick<
      BoardProps< Section, DocColumn >,
      'columns' | 'head' | 'face' | 'menu' | 'foot' | 'emptyLabel'
    >
  >(
    () => ( {
      columns: docs,
      head: ( doc ) => <Head doc={ doc } wide={ view === 'cards' } />,
      face: ( section, { lifted, live } ) => (
        <CardFace
          section={ section }
          lifted={ lifted }
          onOpen={ live ? onOpen : undefined }
        />
      ),
      menu: ( section, doc ) => <SectionMenu section={ section } doc={ doc } />,
      foot: ( doc ) => <AddButton type="doc" entry={ doc } />,
      emptyLabel: __( 'No sections yet', 'wedocs' ),
    } ),
    [ docs, onOpen, view ]
  );

  return view === 'cards' ? (
    <CardGrid { ...shared } />
  ) : (
    <Board
      { ...shared }
      dragHelp={ __(
        'Press Space to pick up the section, the arrow keys to move it, Space again to drop it and Escape to put it back.',
        'wedocs'
      ) }
      onMove={ onMove }
      onAnnounce={ onAnnounce }
    />
  );
}
