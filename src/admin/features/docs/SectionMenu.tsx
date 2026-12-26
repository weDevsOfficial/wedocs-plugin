/** The menu of a section, on its card and on its row. */

import { memo } from 'react';
import type { JSX } from 'react';

import { CardMenu } from '@/shared/board/CardMenu';

import { useEditing } from './editing';
import { EntryItems, TrashItem } from './EntryMenu';
import { sectionItem, useAddOns } from './extras';
import type { DocColumn } from './model';
import type { Section } from './types';

interface SectionMenuProps {
  readonly section: Section;
  /** The doc the section is in. */
  readonly doc: DocColumn;
}

export const SectionMenu = memo(
  ( { section, doc }: SectionMenuProps ): JSX.Element => {
    const { entries, dialog } = useAddOns( sectionItem( section ) );

    return (
      <>
        <CardMenu
          card={ section }
          column={ doc }
          after={
            useEditing() && <TrashItem type="section" entry={ section } />
          }
        >
          <EntryItems type="section" entry={ section } />
          { entries }
        </CardMenu>
        { dialog }
      </>
    );
  }
);
