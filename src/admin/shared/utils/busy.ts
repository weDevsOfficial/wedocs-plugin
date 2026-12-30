/** Whether the app waits for something: a screen that is on its way, or an answer of the server. */

let waiting = 0;
const listeners = new Set< () => void >();

const tell = () => listeners.forEach( ( listener ) => listener() );

/** Call it when a wait starts, and what it returns when it is over. */
export function startWaiting(): () => void {
  let isOver = false;
  waiting++;
  tell();

  return () => {
    if ( ! isOver ) {
      isOver = true;
      waiting--;
      tell();
    }
  };
}

export const isWaiting = (): boolean => waiting > 0;

export function onWaiting( listener: () => void ): () => void {
  listeners.add( listener );

  return () => listeners.delete( listener );
}
