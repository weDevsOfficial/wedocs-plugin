/** The vote on a doc: React takes over what PHP has drawn, and a vote does not lose the focus. */

import { act } from 'react';
import { hydrateRoot } from 'react-dom/client';
import type { Root } from 'react-dom/client';

import Feedback from '../../src/frontend/parts/feedback';

const mockRequest = jest.fn();

jest.mock( '../../src/frontend/config', () => ( {
  config: {},
  text: ( name: string ) => name,
} ) );
jest.mock( '../../src/frontend/request', () => ( {
  request: ( ...args: unknown[] ) => mockRequest( ...args ),
} ) );
jest.mock( '../../src/frontend/dialogs/open', () => ( {
  openHelp: jest.fn(),
} ) );

const data = {
  doc: 7,
  help: false,
  votes: [ { vote: 'yes', label: 'Yes', count: '', title: 'No votes yet' } ],
  text: { question: 'Was this helpful?', stuck: '', help: '' },
};

// As `Frontend\FeedbackPart::html()` prints it.
const PRINTED =
  '<div class="wedocs-fe-card wedocs-fe-feedback" data-testid="wedocs-feedback"><div class="wedocs-fe-feedback__row"><p class="wedocs-fe-feedback__text" data-testid="wedocs-feedback-message">Was this helpful?</p><div class="wedocs-fe-feedback__votes"><button class="wedocs-fe-btn wedocs-fe-btn--secondary" type="button" title="No votes yet" data-testid="wedocs-feedback-vote-yes"><span class="wedocs-fe-btn__label">Yes</span></button></div></div></div>';

const find = ( id: string ) =>
  document.querySelector< HTMLElement >(
    `[data-testid="wedocs-feedback-${ id }"]`
  );

const focused = () => document.body.ownerDocument.activeElement;

const differences = jest.fn();
let root: Root;

beforeEach( async () => {
  document.body.innerHTML = `<div id="part">${ PRINTED }</div>`;
  await act( async () => {
    root = hydrateRoot(
      document.getElementById( 'part' )!,
      <Feedback data={ data } root={ document.body } />,
      { onRecoverableError: differences }
    );
  } );
} );

afterEach( () => act( async () => root.unmount() ) );

async function vote( answer: Promise< { message: string } > ) {
  mockRequest.mockReset().mockReturnValue( answer );
  find( 'vote-yes' )!.focus();
  await act( async () => find( 'vote-yes' )!.click() );
}

test( 'the first drawing is the one of PHP, and the text is ready to be read out', () => {
  expect( differences ).not.toHaveBeenCalled();
  expect( find( 'message' )!.getAttribute( 'role' ) ).toBe( 'status' );
} );

test( 'after a vote the focus is on the thanks', async () => {
  await vote( Promise.resolve( { message: 'Thanks' } ) );

  expect( find( 'vote-yes' ) ).toBeNull();
  expect( find( 'message' )!.textContent ).toBe( 'Thanks' );
  expect( focused() ).toBe( find( 'message' ) );
} );

test( 'a vote is sent once, and one that failed leaves the focus on its button', async () => {
  let refuse = ( reason: Error ): void => void reason;
  await vote( new Promise( ( _, reject ) => ( refuse = reject ) ) );
  await act( async () => find( 'vote-yes' )!.click() );
  expect( mockRequest ).toHaveBeenCalledTimes( 1 );

  await act( async () => refuse( new Error( 'Not now' ) ) );
  expect( find( 'message' )!.textContent ).toBe( 'Not now' );
  expect( focused() ).toBe( find( 'vote-yes' ) );
} );
