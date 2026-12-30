---
id: wedocs-adr-0021
title: "A doc a section and an article are posts of one type told apart by their level"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [docs, storage]
related: [wedocs-adr-0022, wedocs-adr-0025, wedocs-adr-0027, wedocs-adr-0050, wedocs-adr-0053]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Models/Doc.php
  - wedocs/includes/Post_Types.php
  - wedocs/includes/Services/DocAccess.php
  - wedocs/includes/Services/SingleDoc.php
  - wedocs/templates/doc-children.php
  - wedocs/src/admin/features/docs/model.ts
trade_off: "One post type gives every level the same editor and the same rules, at the cost that the level is never stored and has to be counted."
risk: "Code that asks for a type of its own for sections or articles finds nothing, and a doc below the last level cannot be placed any more."
last_verified: 2026-12-30
---

# A doc a section and an article are posts of one type told apart by their level

Status: Accepted (retroactive: documents existing code)

## Summary

There is one post type, `docs`. A post without a parent is a doc, what is right below it is a section, and everything below a section is an article. A doc can have seven levels of sections and articles.

## Context

WordPress knows posts with a parent. weDocs has always used that for its tree, so a section is not another kind of post. Up to 2.6.6 only the admin screens held people back from going too deep. Since 3.0.0 the server checks the level, too.

## Rule

- **[Free]** The post type is `docs`: `free:includes/Models/Doc.php::POST_TYPE`. It is registered in `free:includes/Post_Types.php::register_post_type()` as public and hierarchical, with title, editor, featured image, revisions, page attributes, comments, custom fields and Elementor.
- **[Free]** Nothing stores what a post is. The place in the tree says it: no parent is a doc, a doc as parent makes a section, anything deeper is an article. `free:includes/Services/DocTrash.php::listing()` names the type of a row in this way.
- **[Free]** A doc has at most 7 levels inside it: `free:includes/Models/Doc.php::MAX_LEVELS`. Sections are the first level.
- **[Free]** `free:includes/Services/DocAccess.php::is_too_deep()` counts the new level and everything that comes along. A place that is too deep is refused with the code `wedocs_too_deep` and the status 400.
- **[Free]** The same limit holds for the routes of weDocs and for the block editor, which saves through `wp/v2/docs`: `::check_place()`.
- **[Free]** The admin screens offer a new article down to the third level: `free:src/admin/features/docs/model.ts::FREE_LEVELS`. Articles that are deeper stay visible, can be edited and can be put in another order. The Pro add-on offers new ones on all seven levels, and moves an article that is inside another one to a new place, see ADR 0028.
- **[Free]** The page of a doc or a section lists what is right below it under the heading "Articles". Each row has the title, a short text of up to 16 words, and the icon when the entry has one. What is further below is folded into the row, with its number: `free:includes/Services/SingleDoc.php::rows()` and `free:templates/doc-children.php`.
- **[Free]** That list holds published posts only, in the order of `menu_order` and then of the title: `free:includes/Stores/DocListStore.php::below()`.

## Settings that change it

None. The rule holds on every site.

## Worked example

A doc "Shop" holds the section "Payments", and that holds "Refunds". "Shop" has the level 0, "Payments" 1 and "Refunds" 2. An article "Partial refunds" inside "Refunds" is on level 3: the free admin offers it. An article inside "Partial refunds" would be on level 4: the menu shows the entry with a Pro badge.

A request that puts an article below one on level 7 gets the status 400: "A doc can have 7 levels of sections and articles. Choose a place higher up."

## Edge cases

- A branch that is too deep already, for example after an import, can move to a place that is not deeper than its own.
- A section with two levels of articles cannot go into an article on level 6, because the lowest article would land on level 9.
- A section without articles has no list on its page.
- A doc with a password shows in the list with its title, and its short text stays empty.
- A post without a title shows as "#12 (no title)", with its own ID.

## Why

One type means one editor, one set of rights, one address scheme and one search. A section with a text of its own works at once, because it is a post like the others. The limit of seven keeps the list beside an article readable and keeps the addresses short.

## Consequences and risks

- "How many sections has this doc" needs a query over the tree. `free:includes/Stores/DocStore.php::descendant_counts()` does it for many docs at once.
- Moving an article one level up can turn it into a section. Its icon and its text stay.
- Code that lists `docs` without looking at the parent gets docs, sections and articles mixed.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do count the level from the parents, with `ancestor_ids()` of the doc store.
- Do ask `is_too_deep()` of `DocAccess` before you place a doc in a new way.
- Do not register a post type for sections or articles, and do not store the level.

## Related

ADR 0022, ADR 0025, ADR 0027, ADR 0050, ADR 0053; [docs and sections](reference/docs-and-sections.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
