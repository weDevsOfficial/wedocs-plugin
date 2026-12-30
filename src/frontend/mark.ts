/**
 * Finds the words of a search in a text. One rule for every search of the
 * site, the same as `Services\SearchExcerpt` has on the server.
 */

/** A piece of a text, and whether it is one of the words. */
export interface Part {
  readonly text: string;
  readonly isHit: boolean;
}

// Bytes, as the server counts: one Chinese letter can be a word.
const isWord = ( term: string ) => new TextEncoder().encode( term ).length > 1;

const escaped = ( term: string ) =>
  term.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );

export function parts( text: string, query: string ): Part[] {
  const terms = query
    .split( /[\s"]+/ )
    .filter( isWord )
    .sort( ( one, other ) => other.length - one.length );

  if ( ! terms.length ) {
    return [ { text, isHit: false } ];
  }

  return (
    text
      .split( new RegExp( `(${ terms.map( escaped ).join( '|' ) })`, 'giu' ) )
      // Every second piece is one of the words.
      .map( ( piece, index ) => ( { text: piece, isHit: index % 2 === 1 } ) )
      .filter( ( piece ) => piece.text )
  );
}

/**
 * Marks the words in what is on the page already. It only touches text, so a
 * title cannot become markup.
 * @param root
 * @param query
 */
export function markIn( root: Element, query: string ): void {
  const walker = document.createTreeWalker( root, NodeFilter.SHOW_TEXT );
  const texts: Text[] = [];

  while ( walker.nextNode() ) {
    const node = walker.currentNode as Text;

    if ( ! node.parentElement?.closest( 'mark, script, style' ) ) {
      texts.push( node );
    }
  }

  for ( const node of texts ) {
    const found = parts( node.data, query );

    if ( found.some( ( { isHit } ) => isHit ) ) {
      node.replaceWith(
        ...found.map( ( { text, isHit } ) => {
          if ( ! isHit ) {
            return document.createTextNode( text );
          }

          const mark = document.createElement( 'mark' );
          mark.className = 'wedocs-mark';
          mark.textContent = text;

          return mark;
        } )
      );
    }
  }
}
