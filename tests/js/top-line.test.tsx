/** The line along the top of the app: when it runs, and when it is gone. */

import { act } from 'react';
import { Link, MemoryRouter } from 'react-router-dom';

import { TopLine } from '@/app/TopLine';
import { startWaiting } from '@/shared/utils/busy';

import { render } from './render';

const pass = ( ms: number ) =>
  act( async () => {
    await jest.advanceTimersByTimeAsync( ms );
  } );

const state = () =>
  document.querySelector< HTMLElement >( '[data-testid="wedocs-admin-line"]' )!
    .dataset.state;

beforeEach( () => {
  jest.useFakeTimers();
} );

afterEach( () => {
  jest.useRealTimers();
} );

const changePage = () =>
  act( async () => document.querySelector( 'a' )!.click() );

async function open(): Promise< void > {
  await render(
    <MemoryRouter>
      <TopLine />
      <Link to="/faq">FAQ</Link>
    </MemoryRouter>
  );
  await pass( 200 );
  await pass( 400 );
  expect( state() ).toBe( 'idle' );
}

test( 'the line runs until the last of what loads is there', async () => {
  await open();

  let first = () => {};
  let second = () => {};
  await changePage();
  await act( async () => {
    first = startWaiting();
    second = startWaiting();
  } );
  await pass( 200 );
  expect( state() ).toBe( 'busy' );

  await act( async () => first() );
  // Over is over, however often it is said.
  await act( async () => first() );
  await pass( 200 );
  expect( state() ).toBe( 'busy' );

  await act( async () => second() );
  await pass( 200 );
  expect( state() ).toBe( 'done' );
  await pass( 400 );
  expect( state() ).toBe( 'idle' );
} );

test( 'what is there at once shows no line', async () => {
  await open();

  let stop = () => {};
  await changePage();
  await act( async () => {
    stop = startWaiting();
  } );
  await pass( 50 );
  await act( async () => stop() );
  await pass( 200 );
  expect( state() ).toBe( 'idle' );
} );

test( 'what is done on a page shows no line, for example a card that moves', async () => {
  await open();
  await changePage();
  await pass( 200 );

  let stop = () => {};
  await act( async () => {
    stop = startWaiting();
  } );
  await pass( 500 );
  expect( state() ).toBe( 'idle' );
  await act( async () => stop() );
} );
