---
id: wedocs-adr-0012
title: "PHP prints the whole first screen of the site and React takes it over"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: architecture
areas: [architecture, site]
related: [wedocs-adr-0002, wedocs-adr-0013, wedocs-adr-0014, wedocs-adr-0015, wedocs-adr-0016, wedocs-adr-0030, wedocs-adr-0039, wedocs-adr-0040, wedocs-adr-0043, wedocs-adr-0046]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Frontend/Renderer.php
  - wedocs/includes/Frontend/Html.php
  - wedocs/includes/Frontend/Kit.php
  - wedocs/src/frontend/index.ts
  - wedocs/src/frontend/mount.tsx
  - wedocs/src/frontend/request.ts
  - wedocs/src/frontend/pages.ts
trade_off: "Readers and search engines get a finished page at once, at the cost of drawing each part twice, in PHP and in React."
risk: "When the two drawings differ, React throws the first one away and the page jumps, or a click does nothing."
last_verified: 2026-12-30
---

# PHP prints the whole first screen of the site and React takes it over

Status: Accepted

## Summary

The list of docs and the FAQ are "parts" of a page. A third part, the feedback, is there for add-ons. The server prints each part complete, with working links. When the scripts arrive, React takes the same elements over and makes them quicker to use. Without scripts the page still works.

## Context

In 2.6.6 the site was PHP templates with jQuery. A site that is drawn only by a script would be empty for readers without it and slow for all others. So weDocs draws first on the server.

## Rule

- **[Free]** `free:includes/Frontend/Renderer.php::part()` prints an element with the first screen as HTML and, beside it, the data of that screen as JSON.
- **[Free]** weDocs has these parts: the docs home in four templates, the FAQ and the feedback. Their React side is listed in `free:src/frontend/mount.tsx::loaders`. weDocs itself prints the first two. The feedback is there for an add-on: the page of a doc draws its vote and its form with template files, see ADR 0013.
- **[Free]** `free:src/frontend/mount.tsx::mount()` looks for the parts on the page, loads the file of each and lets React take the elements over. Focus and what is open stay.
- **[Free]** The HTML is built with `free:includes/Frontend/Html.php::el()`. Every text and attribute is escaped there. Only `::raw()` takes markup as it is.
- **[Free]** The JSON holds only what the reader may see, because it stands in the source of the page.
- **[Free]** The script and the stylesheet are loaded only on a page with a part, and the script waits for the page: `free:includes/Frontend/Renderer.php::enqueue()`.
- **[Free]** The dialogs for the search and the help form load when they are opened first: `free:src/frontend/dialogs/open.tsx::openSearch()` and `::openHelp()`.
- **[Free]** When the file of a part does not load, the printed HTML stays. When a part fails while it runs, the printed HTML is put back: `free:src/frontend/mount.tsx::Fallback`.
- **[Free]** The next page of a list is loaded as a normal page of the site, and the part is read out of it: `free:src/frontend/pages.ts::usePartPages()`. When this fails, the browser follows the link.
- **[Free]** Data goes through `free:src/frontend/request.ts::request()` to `wedocs/v1`. Only a logged-in user sends a nonce. When it is too old, the request is sent again as a visitor.
- **[Free]** An add-on prints a part with `part()` and adds its React side with `window.wedocs.frontend.register()`.

## Settings that change it

None. The rule holds on every site.

## Worked example

A page has `[wedocs paginate="10"]`, and the site has twelve docs. The reader sees ten cards at once. The script loads, React takes the list over, and nothing moves. A click on page 2 loads the address `?wedocs_page=2`, takes the ten cards out for the two others and changes the address. A reader without scripts clicks the same link and gets the same page from the server.

## Edge cases

- A search without scripts sends a normal form to the search page of WordPress.
- A question of the FAQ opens and closes in the browser itself, without a script.
- Another plugin changes the HTML on its way out: React draws the part again. It looks the same.
- A classic theme prints its head before a shortcode runs. The stylesheet is then printed right before the part: `free:includes/Frontend/Renderer.php::late_style()`.
- In a feed and when the built files are missing, the old PHP template is used: `::replaces()`.
- The texts of the dialogs come from PHP with the start data, because WordPress translates only the file it prints itself.

## Why

The first screen is what a reader waits for, and what a search engine reads. React is worth its size only for what follows: typing, voting, turning pages. The page of a cache may be older than a nonce, so visitors get none.

## Consequences and risks

- A change of a part has to be made in the PHP class and in the React file together.
- White space between elements counts. That is why a part is not a template file.
- `window.wedocs.frontend` is a promise like the runtime of the admin: names are added, never removed.

## Recommendations

None for 3.0.0.

## Known gaps

Only the feedback part has a test that React finds the drawing of PHP unchanged, and that test holds a copy of the PHP output: `free:tests/js/feedback.test.tsx`. No test compares the two drawings of the docs home or the FAQ.

## Rules for agents

- Do change `includes/Frontend` and `src/frontend/parts` in the same commit, with the same elements, classes and texts.
- Do pass a title through `Html::plain()` in PHP, so that React gets the text that is on the page.
- Do keep every action possible without a script, as a link or a form.
- Do not put anything into the data of a part that the reader may not read.
- Do not add a library to the runtime of the site without a strong reason.

## Related

ADR 0002, ADR 0013, ADR 0014, ADR 0015, ADR 0016, ADR 0030, ADR 0039, ADR 0040, ADR 0043, ADR 0046. Reference pages: [the site frontend](reference/site-frontend.md), [every REST route](reference/rest-routes.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
