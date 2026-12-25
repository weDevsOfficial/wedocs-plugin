/** The menu of a section, on its card and on its row. Its Move entries do what dragging does. */

import {
  Button,
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuSub,
  DropdownMenuSubContent,
  DropdownMenuSubTrigger,
  DropdownMenuTrigger,
} from '@wedevs/plugin-ui';
import { __, sprintf } from '@wordpress/i18n';
import {
  ArrowDown,
  ArrowUp,
  EllipsisVertical,
  FolderInput,
  Pencil,
} from 'lucide-react';
import type { JSX } from 'react';

import type { Doc, Section } from './types';

/** Puts a section at `index` among the sections of a doc. */
export type Move = ( section: Section, docId: number, index: number ) => void;

interface SectionMenuProps {
  readonly section: Section;
  /** The doc the section is in, and all docs it can move to. */
  readonly doc: Doc;
  readonly docs: readonly Doc[];
  /** Left out, the menu offers no Move. */
  readonly onMove?: Move;
}

const menuButtonId = ( sectionId: number ): string =>
  `wedocs-section-${ sectionId }-menu`;

export function SectionMenu( {
  section,
  doc,
  docs,
  onMove,
}: SectionMenuProps ): JSX.Element {
  const index = doc.sections.indexOf( section );
  const others = docs.filter( ( { id } ) => id !== doc.id );

  return (
    <DropdownMenu>
      <DropdownMenuTrigger
        id={ menuButtonId( section.id ) }
        render={ <Button variant="ghost" size="icon-sm" /> }
        aria-label={ sprintf(
          /* translators: %s: title of a section. */
          __( 'Actions for %s', 'wedocs' ),
          section.title
        ) }
      >
        <EllipsisVertical aria-hidden="true" />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" className="w-auto min-w-44">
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
        { onMove ? (
          <>
            <DropdownMenuSeparator />
            <DropdownMenuItem
              disabled={ index === 0 }
              onClick={ () => onMove( section, doc.id, index - 1 ) }
            >
              <ArrowUp aria-hidden="true" />
              { __( 'Move up', 'wedocs' ) }
            </DropdownMenuItem>
            <DropdownMenuItem
              disabled={ index === doc.sections.length - 1 }
              onClick={ () => onMove( section, doc.id, index + 1 ) }
            >
              <ArrowDown aria-hidden="true" />
              { __( 'Move down', 'wedocs' ) }
            </DropdownMenuItem>
            { others.length ? (
              <DropdownMenuSub>
                <DropdownMenuSubTrigger>
                  <FolderInput aria-hidden="true" />
                  { __( 'Move to', 'wedocs' ) }
                </DropdownMenuSubTrigger>
                <DropdownMenuSubContent className="max-w-64">
                  { others.map( ( other ) => (
                    <DropdownMenuItem
                      key={ other.id }
                      onClick={ () => {
                        onMove( section, other.id, other.sections.length );
                        // The menu gives the focus back to its own button, and that
                        // one is gone: the card is a new element in the other doc.
                        requestAnimationFrame(
                          () =>
                            document
                              .getElementById( menuButtonId( section.id ) )
                              ?.focus()
                        );
                      } }
                    >
                      <span className="truncate">{ other.title }</span>
                    </DropdownMenuItem>
                  ) ) }
                </DropdownMenuSubContent>
              </DropdownMenuSub>
            ) : null }
          </>
        ) : null }
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
