---
id: wedocs-adr-0065
title: "The docs screen loads every doc once and lets a user look at it in three ways"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [admin, docs]
related: [wedocs-adr-0008, wedocs-adr-0009, wedocs-adr-0021, wedocs-adr-0026, wedocs-adr-0027, wedocs-adr-0028]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/src/admin/features/docs/DocsScreen.tsx
  - wedocs/src/admin/features/docs/model.ts
  - wedocs/src/admin/features/docs/useDocAddress.ts
  - wedocs/src/admin/shared/components/ViewSwitch.tsx
  - wedocs/src/admin/shared/components/Pager.tsx
  - wedocs/src/admin/stores/docs/index.ts
  - wedocs/includes/REST/DocsController.php
  - wedocs/tests/test-docs-rest-board.php
trade_off: "Searching and changing the view are instant, at the cost of loading all titles when the screen opens."
risk: "Loading the texts along with the titles would make the screen slow on a site with many docs."
last_verified: 2026-12-30
---

# The docs screen loads every doc once and lets a user look at it in three ways

Status: Accepted

## Summary

The docs screen shows the docs with their sections as a board, as a list or as cards. A search looks through titles, a filter keeps one status, and the order can follow the site, the title or the last change. The browser remembers the view.

## Context

A site can have five docs or five hundred. The same screen has to serve both. Up to 2.6.6 it had cards only and loaded the content of a doc when it was opened.

## Rule

- **[Free]** The screen asks `docs/board` for all docs with the titles, states and places of everything in them, 50 docs in a request: `free:src/admin/stores/docs/index.ts::PER_PAGE`. No text is loaded.
- **[Free]** A doc that the user may not edit shows with its title only: `free:includes/Services/DocTree.php::board()`.
- **[Free]** The search looks at titles. When the title of a doc fits, the doc stays whole. Else only its sections stay in which the section or an article fits: `free:src/admin/features/docs/model.ts::visibleDocs()`.
- **[Free]** The filter is about the status of the doc, not of its articles, and names the number for each status.
- **[Free]** The order is that of the site, by title, or by the last change with the latest first.
- **[Free]** 20 docs stand on a page: `free:src/admin/shared/components/Pager.tsx::PER_PAGE`.
- **[Free]** The browser keeps the chosen view for each screen: `free:src/admin/shared/components/ViewSwitch.tsx::useView()`.
- **[Free] new look** The board is the first view. A section opens in a panel at the side, with its articles as a tree. The address `#/docs/` with the ID of a doc shows this doc alone, and with the ID of a section it opens the panel.
- **[Free] classic look** The cards are the first view. A doc opens on a page of its own with a row for each section.
- **[Free]** The number of comments and the last change stand beside an entry.

## Settings that change it

None. The rule holds on every site.

## Worked example

A site has 60 docs. An editor opens the screen: two requests load them, and three pages show 20 each. The editor types "refund". The board shows the doc "Shop" with the section "Payments", since an article in it is called "Refunds". The filter "Draft" shows "0", because "Shop" itself is published.

## Edge cases

- A search and a filter work together. A search is in all docs again when one doc was alone on the screen.
- While a search is on, sections cannot be dragged, since hidden ones have a place, too.
- A user who may see the list but edit nothing reads "Nothing for you to edit here" in each doc.
- When the docs cannot be loaded, the screen says why and offers to try again. Docs that were loaded before stay on it.

## Why

All titles together are small: a few hundred bytes for each entry. Having them in the browser makes the search and the change of the view instant and saves the server from a request for each letter.

## Consequences and risks

- On a site with many thousands of articles the first load takes some seconds.
- What a colleague changes shows after the next load of the screen, or when a move is refused, see ADR 0027.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do add a value to the rows of the board only when the screen shows it.
- Do keep the text of a doc out of the answer.
- Do give a new view the same filter, search and order.

## Related

ADR 0008, ADR 0009, ADR 0021, ADR 0026, ADR 0027, ADR 0028; [docs and sections](reference/docs-and-sections.md), [REST routes](reference/rest-routes.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
