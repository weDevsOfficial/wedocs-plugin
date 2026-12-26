/** What an AI wrote, before it is shown and goes into the editor. */

import { cleanAiText, elementsOf } from '../../src/editor/aiText';

test( 'the text comes out as it is, without the fence and the page around it', () => {
  expect(
    cleanAiText(
      '```html\n<h2>Install</h2>\n<p>Open <a href="/x">it</a>.</p>\n```'
    )
  ).toBe( '<h2>Install</h2>\n<p>Open <a href="/x">it</a>.</p>' );
  expect(
    cleanAiText(
      '<!DOCTYPE html><html><head><title>T</title><style>p{}</style></head><body><style>p{}</style><p>Text</p></body></html>'
    )
  ).toBe( '<p>Text</p>' );
} );

test.each( [
  [ 'a script', '<p>Text</p><script>run()</script>' ],
  [ 'a script before everything', '<script>run()</script><p>Text</p>' ],
  [
    'a frame that is never closed',
    '<p>Text</p><iframe src="https://a.test">',
  ],
  [ 'an object', '<object data="a.swf"></object>' ],
  [ 'an embed', '<embed src="a.swf">' ],
  [ 'a handler', '<p onclick="run()">Text</p>' ],
  [ 'a handler after a slash', '<img/onerror=run()/src=x>' ],
  [ 'a handler in capitals', '<IMG SRC=x\nONERROR=run()>' ],
  [ 'a script as an address', '<a href="javascript:run()">Text</a>' ],
  [ 'the same with a line break', '<a href=" java\nscript:run()">Text</a>' ],
  [ 'the same in entities', '<a href="&#106;avascript:run()">Text</a>' ],
  [ 'a drawing', '<svg><a href="#">Text</a></svg>' ],
  [ 'a template', '<template><script>run()</script></template>' ],
  [
    'a form that hides its attributes',
    '<form onclick="run()"><input name="attributes"></form>',
  ],
] )( '%s is refused', ( _, html ) => {
  expect( cleanAiText( html ) ).toBeNull();
} );

test( 'an article about scripts is no script', () => {
  const html =
    '<p>Put <code>&lt;script&gt;</code> or onclick = "x" there, or javascript: links.</p>';

  expect( cleanAiText( html ) ).toBe( html );
} );

test( 'the elements at the top, in their order', () => {
  expect(
    elementsOf( '<h2>A</h2><p>B <b>C</b></p>' ).map(
      ( { tagName } ) => tagName
    )
  ).toEqual( [ 'H2', 'P' ] );
} );
