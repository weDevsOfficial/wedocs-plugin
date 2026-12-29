/** The mark of a status: a dot for what everybody can read, and an icon of its own for the others. */

import { StatusDot } from '@/shared/components/StatusDot';

import { render } from './render';

test.each( [
  [ 'publish', 'Published', null ],
  [ 'draft', 'Draft', 'lucide-file-pen-line' ],
  [ 'private', 'Private', 'lucide-lock' ],
  [ 'pending', 'Pending review', 'lucide-hourglass' ],
  [ 'future', 'Scheduled', 'lucide-calendar-clock' ],
] as const )( '%s has its name and its icon', async ( status, name, icon ) => {
  const mark = await render( <StatusDot status={ status } /> );
  const classes = mark.querySelector( 'svg' )?.getAttribute( 'class' );

  expect( mark.textContent ).toBe( name );
  expect( icon ? classes : undefined ).toEqual(
    icon ? expect.stringContaining( icon ) : undefined
  );
} );

test( 'a status of another plugin is a plain dot', async () => {
  const mark = await render( <StatusDot status={ 'embargo' as 'draft' } /> );

  expect( mark.querySelector( 'svg' ) ).toBeNull();
  expect( mark.innerHTML ).toContain( 'bg-muted-foreground' );
  expect( mark.textContent ).toBe( 'embargo' );
} );
