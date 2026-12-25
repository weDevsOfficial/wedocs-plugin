/** The menu of a section, on its card and on its row. */

import { DropdownMenuItem } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import { Pencil } from 'lucide-react';
import type { JSX } from 'react';

import { CardMenu } from '@/shared/board/CardMenu';
import type { Move } from '@/shared/board/layout';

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
    >
      <DropdownMenuItem
        disabled={ ! section.editUrl }
        render={
          // eslint-disable-next-line jsx-a11y/anchor-has-content -- the item renders its children inside this link.
          section.editUrl ? <a href={ section.editUrl } /> : undefined
        }
      >
        <Pencil aria-hidden="true" />
        { __( 'Edit', 'wedocs' ) }
      </DropdownMenuItem>
    </CardMenu>
  );
}
