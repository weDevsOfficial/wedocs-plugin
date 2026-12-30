---
id: wedocs-adr-0039
title: "A search of the docs shows only what the reader may read with a short piece around the words"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [search]
related: [wedocs-adr-0022, wedocs-adr-0023, wedocs-adr-0024, wedocs-adr-0041, wedocs-adr-0050, wedocs-adr-0058]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/Search.php
  - wedocs/includes/Services/SearchExcerpt.php
  - wedocs/includes/Stores/SearchStore.php
  - wedocs/includes/REST/SearchController.php
  - wedocs/src/frontend/search.ts
  - wedocs/src/frontend/dialogs/Search.tsx
  - wedocs/src/frontend/mark.ts
  - wedocs/src/blocks/QuickSearch
  - wedocs/templates/modals/search-modal.php
  - wedocs/templates/doc-search-form.php
  - wedocs/includes/Widget.php
  - wedocs/tests/test-search-excerpt.php
  - wedocs/tests/test-engagement-rest-routes.php
trade_off: "Readers find a doc while they type and see why it was found, at the cost of a request for nearly every word."
risk: "A search that skips the reading rule prints titles and sentences out of closed docs."
last_verified: 2026-12-30
---

# A search of the docs shows only what the reader may read with a short piece around the words

Status: Accepted

## Summary

Readers search from the docs home and from the list beside an article. A window opens and answers while they type. A result shows a piece of the text with the words marked. Docs that the reader may not open are not found.

## Context

The search is the first thing most readers use. Up to 2.6.6 the window loaded all titles and filtered them in the browser. In 3.0.0 the server also looks into the texts.

## Rule

- **[Free]** On the docs home the field opens the window `free:src/frontend/dialogs/Search.tsx`. It asks `GET /wedocs/v1/search/quick` 250 milliseconds after the last key and shows up to 20 results: `free:src/frontend/search.ts::LIMIT`. A result opens in the same tab, or in a new one when the list of docs opens its links in a new one.
- **[Free]** On the page of a doc the window opens from the field beside the article, or with the keys Command or Control and K: `free:assets/js/frontend.js::loadSingleDocSearchModal()`. It filters the titles of all docs that the reader may read in the browser, and asks the same route for words in the texts. A result opens in a new tab.
- **[Free]** The titles for that window come from `free:includes/Services/Search.php::modal_docs()`. The window shows published docs only, also to people who write the docs.
- **[Free]** WordPress looks for the words in the title, the excerpt and the text. The quick search finds published docs only: `free:includes/Services/Search.php::quick()`.
- **[Free]** The words need 2 bytes or more, else the answer is `wedocs_query_too_short` with 400. One Chinese or Japanese letter is enough.
- **[Free]** `GET /wedocs/v1/search` is the search with pages. It can be kept to one doc with `in`. It also finds private docs that the user may read: `::find()`.
- **[Free]** All searches of one address share a limit of 300 in a minute. After that the answer has the status 429: `::SEARCHES_PER_MINUTE`.
- **[Free]** On the docs home a result names its path, on the page of a doc its doc and its section. The path names only docs above it that the reader may read.
- **[Free]** The piece of text is 160 letters long, about 50 of them before the first word: `free:includes/Services/SearchExcerpt.php::around()`. Shortcodes and blocks that are not text are left out. The words stand in `<mark>`.
- **[Free]** A doc with a password, or below one, has no piece of text. The filter `wedocs_search_excerpt` can take it away for other docs, too.
- **[Free]** Without JavaScript the field of the docs home sends the reader to the search page of the theme, limited to docs. The search widget of WordPress does the same and can keep the search to one doc: `free:includes/Widget.php::widget()`.
- **[Free]** FAQ are not part of the search.
- **[Free]** Before the first word the search windows of the doc page, of the block "weDocs Quick Search" and of the Elementor widget invite the reader to type. When nothing was found they say so and what to try next. The words of the Elementor widget can be changed: `free:includes/functions.php::wedocs_get_search_note()`.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.enable_search` | Settings, General | `on` | The search field on the docs home. The one beside an article is always there |

## Worked example

A reader types "refund" on the docs home. 250 milliseconds later the window shows "Partial refunds", with the path "Shop / Payments" and the text "… you can refund a part of the amount from the page of the order…", the word marked. A draft with the title "Refund policy" is not in the list. An editor does not find it either, here or in the window on the page of a doc, because both look at published docs only. The docs screen in the admin finds it.

## Edge cases

- A search for "a" gives the note that two letters are needed.
- An article whose words are only in its title shows the start of its text.
- Docs for vendors are found only by people who work on the docs.
- Behind a proxy many readers can have one address. A site names the real one with the filter `wedocs_client_ip`.
- A plugin that replaces the search of WordPress also serves this search, since it goes through a normal query.

## Why

Asking the server means that the texts can be searched without sending them to the browser. The limit is high, because an office can share one address, and still low enough to protect the site.

## Consequences and risks

- Results come in the order that WordPress gives them. A title counts more than the text, but there is no fine ranking.
- Words with typing errors find nothing. The dashboard lists searches without a result, see ADR 0041.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do pass the arguments of a search through `restrict_query_args()`.
- Do take a text for a result only from `SearchExcerpt`.
- Do escape the text before you mark the words in it.
- Do not load the list of all titles in a new part: ask the route.

## Related

ADR 0022, ADR 0023, ADR 0024, ADR 0041, ADR 0050, ADR 0058; [engagement](reference/engagement.md), [REST routes](reference/rest-routes.md), [settings](reference/settings.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
