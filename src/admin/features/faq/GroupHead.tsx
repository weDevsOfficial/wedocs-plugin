/** The top of a column: whether readers see the group, its name, its size and its menu. */

import {
  Badge,
  Button,
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@wedevs/plugin-ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
  ArrowLeft,
  ArrowRight,
  CircleHelp,
  Copy,
  EllipsisVertical,
  Eye,
  EyeOff,
  Pencil,
  Trash2,
} from 'lucide-react';
import type { JSX } from 'react';

import { ColumnHead } from '@/shared/board/ColumnHead';
import { slide } from '@/shared/board/slide';
import { Dot, Mark } from '@/shared/components/StatusDot';

import type { Group } from './model';

interface GroupHeadProps {
  readonly group: Group;
  /** At the top of a column of the board, and not over a list. */
  readonly inColumn: boolean;
  readonly isFirst: boolean;
  readonly isLast: boolean;
  /** Left out while a search hides groups: a place between hidden ones cannot be shown. */
  readonly onShift?: ( by: -1 | 1 ) => void;
  readonly onSetActive: ( active: boolean ) => void;
  readonly onEdit: () => void;
  readonly onDuplicate: () => void;
  readonly onDelete: () => void;
}

export function GroupHead( {
  group: { id, active, icon_url: icon, name, questions },
  inColumn,
  isFirst,
  isLast,
  onShift,
  onSetActive,
  onEdit,
  onDuplicate,
  onDelete,
}: GroupHeadProps ): JSX.Element {
  const size = sprintf(
    /* translators: %d: number of questions. */
    _n( '%d question', '%d questions', questions.length, 'wedocs' ),
    questions.length
  );
  const menu = (
    <DropdownMenu>
      <DropdownMenuTrigger
        data-testid={ `wedocs-faq-group-menu-${ id }` }
        render={ <Button variant="ghost" size="icon-sm" /> }
        aria-label={ sprintf(
          /* translators: %s: name of a FAQ group. */
          __( 'Actions for the group %s', 'wedocs' ),
          name
        ) }
      >
        <EllipsisVertical aria-hidden="true" />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" className="w-auto min-w-48">
        <DropdownMenuItem data-testid="wedocs-action-edit" onClick={ onEdit }>
          <Pencil aria-hidden="true" />
          { __( 'Edit group', 'wedocs' ) }
        </DropdownMenuItem>
        <DropdownMenuItem
          data-testid="wedocs-action-toggle"
          onClick={ () => onSetActive( ! active ) }
        >
          { active ? (
            <EyeOff aria-hidden="true" />
          ) : (
            <Eye aria-hidden="true" />
          ) }
          { active
            ? __( 'Hide from the site', 'wedocs' )
            : __( 'Show on the site', 'wedocs' ) }
        </DropdownMenuItem>
        { onShift ? (
          <>
            <DropdownMenuSeparator />
            <DropdownMenuItem
              data-testid="wedocs-action-move-back"
              disabled={ isFirst }
              onClick={ () => slide( () => onShift( -1 ) ) }
            >
              <ArrowLeft aria-hidden="true" className="rtl:rotate-180" />
              { __( 'Move earlier', 'wedocs' ) }
            </DropdownMenuItem>
            <DropdownMenuItem
              data-testid="wedocs-action-move-on"
              disabled={ isLast }
              onClick={ () => slide( () => onShift( 1 ) ) }
            >
              <ArrowRight aria-hidden="true" className="rtl:rotate-180" />
              { __( 'Move later', 'wedocs' ) }
            </DropdownMenuItem>
          </>
        ) : null }
        <DropdownMenuSeparator />
        <DropdownMenuItem
          data-testid="wedocs-action-duplicate"
          onClick={ onDuplicate }
        >
          <Copy aria-hidden="true" />
          { __( 'Duplicate', 'wedocs' ) }
        </DropdownMenuItem>
        <DropdownMenuItem
          data-testid="wedocs-action-delete"
          variant="destructive"
          onClick={ onDelete }
        >
          <Trash2 aria-hidden="true" />
          { __( 'Delete', 'wedocs' ) }
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );

  if ( inColumn ) {
    return (
      <ColumnHead
        icon={
          icon ? (
            <img src={ icon } alt="" className="size-6 object-contain" />
          ) : (
            <CircleHelp aria-hidden="true" className="size-5" />
          )
        }
        title={ name }
        muted={ ! active }
        facts={
          <>
            <span className="shrink-0">{ size }</span>
            { active ? null : (
              <span className="flex min-w-0 items-center gap-1.5">
                <Mark
                  icon={ EyeOff }
                  label={ __( 'Hidden from the site', 'wedocs' ) }
                />
                <span aria-hidden="true" className="truncate">
                  { __( 'Hidden', 'wedocs' ) }
                </span>
              </span>
            ) }
          </>
        }
        menu={ menu }
      />
    );
  }

  return (
    <>
      { active ? (
        <Dot
          label={ __( 'Shown on the site', 'wedocs' ) }
          className="bg-status-publish"
        />
      ) : (
        <Mark
          icon={ EyeOff }
          label={ __( 'Hidden from the site', 'wedocs' ) }
        />
      ) }
      { icon ? (
        <img src={ icon } alt="" className="size-6 shrink-0 object-contain" />
      ) : null }
      <h2
        title={ name }
        className={ `min-w-0 flex-1 truncate text-xl leading-7.5 font-medium ${
          active ? '' : 'text-muted-foreground'
        }` }
      >
        { name }
      </h2>
      <Badge variant="secondary" className="h-7.5 px-3.5 text-sm">
        <span aria-hidden="true">{ questions.length }</span>
        <span className="sr-only">{ size }</span>
      </Badge>
      { menu }
    </>
  );
}
