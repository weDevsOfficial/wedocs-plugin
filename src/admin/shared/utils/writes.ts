/**
 * Writes of a store whose changes show before they are saved.
 *
 * They are saved one after another: two at once could store the older one
 * last. A load never answers with what the server had before a write that was
 * made meanwhile, and a refused write is cleared up after the last one waiting.
 *
 * @param fetchAll Gets everything the store shows from the server.
 */
export function createWrites< Data >( fetchAll: () => Promise< Data > ) {
  let queue: Promise< unknown > = Promise.resolve();
  let waiting = 0;
  let writes = 0;
  // Whether one was refused since the data was last loaded.
  let refused = false;

  /** The data as the server has it after every write so far. */
  async function load(): Promise< Data > {
    for (;;) {
      await queue;
      const before = writes;
      const data = await fetchAll();

      if ( before === writes ) {
        return data;
      }
    }
  }

  /**
   * Saves a change that is on screen already. Rejects when it could not be
   * saved, after `show` got the data as the server has it.
   * @param write
   * @param show
   */
  async function save< Answer >(
    write: () => Promise< Answer >,
    show: ( data: Data ) => void
  ): Promise< Answer > {
    writes++;
    waiting++;

    const saved = queue.then( write );
    queue = saved.catch( () => {
      refused = true;
    } );

    try {
      return await saved;
    } finally {
      waiting--;

      // The last one waiting, refused or not, clears up after all of them.
      if ( refused && ! waiting ) {
        refused = false;
        await load().then( show, () => {
          refused = true;
        } );
      }
    }
  }

  return { load, save };
}
