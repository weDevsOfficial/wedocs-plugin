---
id: wedocs-adr-0027
title: "The order of the docs is stored on each doc and a window that is out of date moves nothing"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [docs]
related: [wedocs-adr-0021, wedocs-adr-0026, wedocs-adr-0028, wedocs-adr-0044]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/DocTree.php
  - wedocs/includes/Stores/DocStore.php
  - wedocs/includes/REST/DocsController.php
  - wedocs/src/admin/stores/docs/index.ts
  - wedocs/src/admin/features/docs/ArticleTree.tsx
  - wedocs/tests/test-doc-tree-service.php
  - wedocs/tests/test-docs-rest-routes.php
trade_off: "The order people see in the admin is the order readers get, at the cost of a refused move when two people sort at the same time."
risk: "Saving an order from an old window would undo the work of a colleague without a word."
last_verified: 2026-12-30
---

# The order of the docs is stored on each doc and a window that is out of date moves nothing

Status: Accepted

## Summary

The place of a doc among its neighbours is the number `menu_order`. Dragging writes new numbers. For a section the browser sends along what it shows, and when somebody else has moved a section of these docs meanwhile the server refuses the move and the screen loads the new state.

## Context

The order decides the list beside an article, "next" and "previous", and the docs home. Up to 2.6.6 the screen sent the new order and the last window won. In 3.0.0 the server compares first when a section moves.

## Rule

- **[Free]** The order is `menu_order` of the post. On the site, two docs with the same number stand in the order of their titles: `free:includes/Stores/DocStore.php::published_rows()`. In the admin the older one, with the lower ID, comes first: `::query()` and `::child_parents()`.
- **[Free]** A new doc, section or article goes to the end of its place: `::next_position()` gives the highest number plus 1, or 0 for the first.
- **[Free]** `free:includes/Services/DocTree.php::reorder()` counts from `offset` and writes only docs whose number changes. The date of the last change of the others stays.
- **[Free]** A doc the user may not edit is not written, but keeps its place in the count.
- **[Free]** When the user may edit none of the docs in the request, the answer is `wedocs_permission_failure`.
- **[Free]** A move to another doc or section is a change of the parent: `::update()`. The new parent must be a doc that is not in Trash, and must not be the doc itself or something below it. Else the answer is `wedocs_invalid_parent` with 400.
- **[Free]** A request can hold `seen`: up to two parents with the IDs it shows below them. `::changed_since()` compares. When the order or the place of one of these differs, the answer is `wedocs_docs_changed` with 409, and nothing is written.
- **[Free]** The admin sends `seen` when a section is dragged, and the old place of an article when quick edit moves it: `free:src/admin/stores/docs/index.ts::moveSection()` and `::saveEntry()`. A new order of the articles inside their parent, or of the docs in the classic look, goes without it. There the last window wins.
- **[Free]** A doc that was added meanwhile is no conflict. It stays where it is.
- **[Free]** A section moved to another doc takes its articles along, and takes over whether the doc is for vendors.
- **[Free] new look** Sections are dragged on the board, between docs, too. Articles are dragged inside their parent in the panel of the section. A search switches dragging off, since hidden places cannot be shown.
- **[Free] classic look** The docs can be dragged on the cards as well, and sections and articles on the page of a doc.

## Settings that change it

None. The rule holds on every site.

## Worked example

The doc "Shop" shows the sections A, B, C with the numbers 0, 1, 2. Anna drags C to the front. The request holds the IDs C, A, B, the offset 0 and what Anna saw. All three numbers change. Ben still sees A, B, C and drags B to the end. His request says that he saw A, B, C, but the server has C, A, B. He gets "Nothing was moved: the docs were changed in another window or by another user. This is how they are now.", and his screen shows C, A, B.

## Edge cases

- A request without `seen` is not compared. Scripts can sort without it.
- An article moved in the quick edit window goes to the end of its new place.
- Moving a branch checks the number of levels, see ADR 0021.
- The keyboard works, too: Space picks up a section or an article, the arrow keys move it, Space drops it, Escape puts it back.
- A move to the top turns a section into a doc and needs the right to start a doc.

## Why

Readers get the order that the owner sees, so the number belongs to the post and not to a setting. Refusing a move is better than guessing: the user sees the new state at once and can repeat the move with one more drag.

## Consequences and risks

- Moving one doc can write many posts, since all numbers behind it change.
- Other plugins that sort pages use the same field and can change the order of docs.

## Recommendations

None for 3.0.0.

## Known gaps

The new look has no way to drag the docs themselves. Their order can be changed in the classic look, with the field "Order" of the WordPress editor, or over the route.

## Rules for agents

- Do send `seen` from a screen that shows an order.
- Do use `reorder()` and `update()` of `DocTree` for every change of a place.
- Do not write `menu_order` for docs that stay where they are.

## Related

ADR 0021, ADR 0026, ADR 0028, ADR 0044; [docs and sections](reference/docs-and-sections.md), [REST routes](reference/rest-routes.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
