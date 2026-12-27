/** The question before a doc goes to Trash, when somebody else was faster. */

import { act } from 'react';
import type { JSX } from 'react';

import { Providers } from '@/app/Providers';
import { EditingProvider, useEditing } from '@/features/docs/editing';

import { DOCS } from './fixtures/docs';
import { render } from './render';

const find = ( id: string ) =>
  document.querySelector< HTMLElement >( `[data-testid="${ id }"]` );

async function click( id: string ): Promise< void > {
  await act( async () => {
    find( id )!.click();
    await new Promise( ( resolve ) => setTimeout( resolve, 50 ) );
  } );
}

function Ask(): JSX.Element {
  const editing = useEditing()!;

  return (
    <button
      type="button"
      data-testid="ask"
      onClick={ () => editing.trash( 'doc', DOCS[ 1 ]! ) }
    >
      Ask
    </button>
  );
}

test.each( [
  [ 'deleted it', { code: 'rest_post_invalid_id', status: 404 }, false ],
  [ 'trashed it', { code: 'wedocs_doc_in_trash', status: 409 }, false ],
  [ 'broke the server', { code: 'wedocs_db_error', status: 500 }, true ],
] )(
  'the window is open after somebody else %s only when a second try makes sense',
  async ( _what, error, isOpen ) => {
    const actions = {
      save: jest.fn(),
      trash: jest.fn().mockRejectedValue( { message: 'No.', ...error } ),
      setPrivate: jest.fn(),
      order: jest.fn(),
    };
    await render(
      <Providers>
        <EditingProvider docs={ DOCS } actions={ actions }>
          <Ask />
        </EditingProvider>
      </Providers>
    );

    await click( 'ask' );
    await click( 'wedocs-confirm-yes' );
    // The window fades before it is gone.
    await act(
      async () =>
        void ( await new Promise( ( resolve ) => setTimeout( resolve, 300 ) ) )
    );

    expect( actions.trash ).toHaveBeenCalledTimes( 1 );
    expect( Boolean( find( 'wedocs-confirm' ) ) ).toBe( isOpen );
  }
);
