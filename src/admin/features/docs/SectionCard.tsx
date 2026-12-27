/** A section on the board. */

import { __ } from '@wordpress/i18n';
import { memo } from 'react';
import type { JSX } from 'react';

import { CardSurface } from '@/shared/board/SortableCard';
import { LastChange } from '@/shared/components/LastChange';
import { StatusDot } from '@/shared/components/StatusDot';

import { ArticleCount, LastEditor, SectionIcon } from './parts';
import type { Section } from './types';

interface CardFaceProps {
  readonly section: Section;
  /** In the hand: tilted and light violet. */
  readonly lifted?: boolean;
  /** Left out, it is a picture of the card, with nothing to press. */
  readonly onOpen?: ( section: Section ) => void;
}

export const CardFace = memo(
  ( { section, lifted = false, onOpen }: CardFaceProps ): JSX.Element => {
    const { articles, editor, modified, status, title } = section;

    return (
      <CardSurface
        id={ section.id }
        title={ title }
        icon={ <SectionIcon section={ section } className="size-5" /> }
        // Published is what a section normally is; anything else is worth a mark.
        mark={ status === 'publish' ? null : <StatusDot status={ status } /> }
        lifted={ lifted }
        onOpen={ onOpen && ( () => onOpen( section ) ) }
      >
        <p className="mt-3 text-[15px] leading-5.5 font-semibold">
          <ArticleCount
            count={ articles.length }
            className={ lifted ? '' : 'text-success' }
          />
        </p>
        <hr
          className={ `mt-4.5 mb-5.5 border-0 border-t ${
            lifted ? 'border-foreground/20' : ''
          }` }
        />
        <div className="min-h-5.5 text-[15px] leading-5.5">
          { articles.length ? (
            articles.slice( 0, 2 ).map( ( article ) => (
              <p key={ article.id } className="truncate">
                { article.title }
              </p>
            ) )
          ) : (
            <p className="text-muted-foreground">
              { __( 'No articles yet', 'wedocs' ) }
            </p>
          ) }
        </div>
        <div className="mt-3.5 flex min-h-6 items-center gap-3 text-[13px]">
          { editor ? <LastEditor editor={ editor } /> : null }
          <span
            className={ `ms-auto shrink-0 ${
              lifted ? 'text-foreground/75' : 'text-muted-foreground'
            }` }
          >
            <LastChange date={ modified } />
          </span>
        </div>
      </CardSurface>
    );
  }
);
