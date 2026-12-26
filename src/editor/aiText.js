/**
 * What an AI wrote, before it is shown or goes into the editor. The browser's
 * own parser reads it, so a tag that is not closed or an odd way to write one
 * is seen as what it becomes.
 */

// What a whole page has around its text. It is left out.
const PAGE = 'style, title, meta, link, base';

// What runs, loads or sends something. The last ones can hide it from this
// check: they are read in another way once they are in a page.
const UNSAFE =
  'script, iframe, frame, object, embed, applet, form, svg, math, template, noscript';

const parse = ( html ) =>
  new window.DOMParser().parseFromString( html, 'text/html' );

const isScript = ( address ) => {
  try {
    // The address parser of the browser takes spaces and line breaks out, too.
    return /^(java|vb)script:$/.test(
      new URL( address, 'https://wedocs.invalid' ).protocol
    );
  } catch {
    return false;
  }
};

/**
 * The text without the code fence and the page an AI likes to put around it.
 * Null when there is something in it that could run.
 *
 * @param {string} answer
 * @return {string|null} HTML for inside a page.
 */
export function cleanAiText( answer ) {
  const page = parse( answer.replace( /```(html)?\s*/gi, '' ) );
  const isUnsafe =
    page.querySelector( UNSAFE ) ||
    [ ...page.querySelectorAll( '*' ) ].some( ( { attributes } ) =>
      [ ...attributes ].some(
        ( { name, value } ) => name.startsWith( 'on' ) || isScript( value )
      )
    );

  if ( isUnsafe ) {
    return null;
  }

  page.querySelectorAll( PAGE ).forEach( ( element ) => element.remove() );

  return page.body.innerHTML.trim();
}

/**
 * The elements at the top of a text. They belong to no page, so nothing in them
 * loads or runs.
 *
 * @param {string} html
 * @return {Element[]} In their order.
 */
export const elementsOf = ( html ) => [ ...parse( html ).body.children ];
