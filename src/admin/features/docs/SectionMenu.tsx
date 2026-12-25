/** The menu of a section, on its card and on its row. */

import type { JSX } from 'react';

import { CardMenu } from '@/shared/board/CardMenu';
import type { Move } from '@/shared/board/layout';

import { EntryItems, TrashItem, useEditing } from './editing';
import type { DocColumn } from './model';
import type { Section } from './types';

interface SectionMenuProps {
  readonly section: Section;
  /** The doc the section is in, and all docs it can move to. */
  readonly doc: DocColumn;
  readonly docs: readonly DocColumn[];
  /** Left out, the menu offers no Move. */
  readonly onMove?: Move< Section >;
}

export function SectionMenu( {
  section,
  doc,
  docs,
  onMove,
}: SectionMenuProps ): JSX.Element {
  return (
    <CardMenu
      card={ section }
      column={ doc }
      columns={ docs }
      onMove={ onMove }
      after={ useEditing() && <TrashItem type="section" entry={ section } /> }
    >
      <EntryItems type="section" entry={ section } />
    </CardMenu>
  );
}
