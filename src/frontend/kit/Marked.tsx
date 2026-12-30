import { parts } from '../mark';

/** A text with the words of a search marked in it. */
export function Marked( { text, words }: { text: string; words: string } ) {
  return (
    <>
      { parts( text, words ).map( ( { text: piece, isHit }, index ) =>
        isHit ? (
          <mark key={ index } className="wedocs-mark">
            { piece }
          </mark>
        ) : (
          piece
        )
      ) }
    </>
  );
}
