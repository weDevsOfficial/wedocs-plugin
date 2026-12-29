/** The docs as a board: a column per doc, a card per section. */

import { __ } from '@wordpress/i18n';
import { BookOpen } from 'lucide-react';
import { memo, useMemo } from 'react';
import type { JSX } from 'react';

import { Board } from '@/shared/board/Board';
import type { BoardProps } from '@/shared/board/Board';
import { ColumnHead } from '@/shared/board/ColumnHead';
import type { Move } from '@/shared/board/layout';
import { StatusDot } from '@/shared/components/StatusDot';

import { useEditing } from './editing';
import { AddButton, EntryItems, TrashItem } from './EntryMenu';
import { DocBadges, DocMenu, docItem } from './extras';
import { articleCount, isKeptBack } from './model';
import type { DocColumn } from './model';
import { ArticleCount, EntryIcon, VendorMark } from './parts';
import { CardFace } from './SectionCard';
import { SectionMenu } from './SectionMenu';
import type { Section } from './types';

interface DocsBoardProps {
  readonly docs: readonly DocColumn[];
  readonly onOpen: ( section: Section ) => void;
  /** Left out, the cards stay where they are. */
  readonly onMove?: Move< Section >;
  /** Text for screen readers while a card is in the hand. */
  readonly onAnnounce: ( message: string ) => void;
}

const Head = memo( ( { doc }: { readonly doc: DocColumn } ): JSX.Element => {
  const count = articleCount( doc );
  const item = docItem( doc );

  const editing = useEditing();
  const menu = (
    <DocMenu
      item={ item }
      after={ editing && <TrashItem type="doc" entry={ doc } /> }
    >
      <EntryItems type="doc" entry={ doc } />
    </DocMenu>
  );

  return (
    <ColumnHead
      icon={
        <EntryIcon
          name={ doc.icon }
          className="size-5"
          fallback={ <BookOpen aria-hidden="true" className="size-5" /> }
        />
      }
      title={ doc.title }
      facts={
        <>
          { isKeptBack( doc ) ? null : (
            <span className="shrink-0">
              <ArticleCount count={ count } className="" />
            </span>
          ) }
          { doc.status === 'publish' ? null : (
            <StatusDot status={ doc.status } />
          ) }
          <VendorMark doc={ doc } />
        </>
      }
      marks={ <DocBadges item={ item } /> }
      menu={ menu }
    />
  );
} );

export function DocsBoard( {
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
      head: ( doc ) => <Head doc={ doc } />,
      face: ( section, { lifted, live } ) => (
        <CardFace
          section={ section }
          lifted={ lifted }
          onOpen={ live ? onOpen : undefined }
        />
      ),
      menu: ( section, doc ) => <SectionMenu section={ section } doc={ doc } />,
      foot: ( doc ) => <AddButton type="doc" entry={ doc } />,
      emptyLabel: ( doc ) =>
        isKeptBack( doc )
          ? __( 'Nothing for you to edit here', 'wedocs' )
          : __( 'No sections yet', 'wedocs' ),
    } ),
    [ docs, onOpen ]
  );

  return (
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
