/** What weDocs Pro adds to the dashboard, with made-up numbers. Screen readers skip the picture. */

import { Badge, Button, Card } from '@wedevs/plugin-ui';
import { __ } from '@wordpress/i18n';
import type { JSX, ReactNode } from 'react';

import { ProBadge } from '@/shared/components/ProBadge';
import { ProCover, useUpgrade } from '@/shared/components/Upgrade';
import { count, percent } from '@/shared/utils/numbers';

function Part( {
  title,
  children,
}: {
  readonly title: string;
  readonly children: ReactNode;
} ): JSX.Element {
  return (
    <div className="min-w-0 rounded-xl border border-border p-4">
      <p className="mb-3 text-[15px] font-semibold">{ title }</p>
      { children }
    </div>
  );
}

export function DashboardSample(): JSX.Element {
  const upgrade = useUpgrade();
  const title = __( 'Votes, contributors and tags', 'wedocs' );
  const people = [
    [ __( 'Editor', 'wedocs' ), 48 ],
    [ __( 'Author', 'wedocs' ), 31 ],
    [ __( 'Administrator', 'wedocs' ), 12 ],
  ] as const;
  const tags = [
    [ __( 'Billing', 'wedocs' ), 24 ],
    [ __( 'Install', 'wedocs' ), 18 ],
    [ __( 'Security', 'wedocs' ), 9 ],
  ] as const;

  return (
    <Card
      data-testid="wedocs-dashboard-pro"
      className="gap-4 p-5 shadow-card ring-0"
    >
      <div className="flex flex-wrap items-center gap-x-2.5 gap-y-2">
        <h2 className="text-base font-semibold">{ title }</h2>
        <ProBadge />
        <Button
          data-testid="wedocs-dashboard-premium"
          onClick={ () => upgrade( title ) }
          variant="outline"
          size="sm"
          className="ms-auto"
        >
          { __( 'See what is in it', 'wedocs' ) }
        </Button>
      </div>
      <div className="relative">
        <div
          aria-hidden="true"
          className="grid select-none gap-4 opacity-60 lg:grid-cols-3"
        >
          <Part title={ __( 'Votes of all time', 'wedocs' ) }>
            <p className="text-2xl font-semibold text-success">
              { percent( 86 ) }
            </p>
            <span className="mt-3 flex h-3 overflow-hidden rounded-full bg-destructive/60">
              <span className="w-[86%] bg-success" />
            </span>
          </Part>
          <Part title={ __( 'Top contributors', 'wedocs' ) }>
            { people.map( ( [ name, docs ] ) => (
              <p
                key={ name }
                className="flex justify-between gap-3 py-1 text-sm leading-6"
              >
                { name }
                <span className="font-semibold">{ count( docs ) }</span>
              </p>
            ) ) }
          </Part>
          <Part title={ __( 'Top tags', 'wedocs' ) }>
            <p className="flex flex-wrap gap-2">
              { tags.map( ( [ name, used ] ) => (
                <Badge key={ name } variant="outline" className="gap-2">
                  { name }
                  <span className="font-semibold">{ count( used ) }</span>
                </Badge>
              ) ) }
            </p>
          </Part>
        </div>
        <ProCover label={ title } testId="wedocs-dashboard-pro-open" quiet />
      </div>
    </Card>
  );
}
