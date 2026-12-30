---
id: wedocs-adr-0061
title: "The list of docs that WordPress has stays open beside the screen of weDocs"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [admin, docs]
related: [wedocs-adr-0008, wedocs-adr-0025, wedocs-adr-0026, wedocs-adr-0040, wedocs-adr-0063]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Admin/Docs_List_Table.php
  - wedocs/includes/Admin.php
  - wedocs/includes/Admin/Admin.php
  - wedocs/includes/Post_Types.php
  - wedocs/src/admin/styles/fullscreen.css
trade_off: "Work on many docs at once is possible without a screen for it, at the cost of two places that show docs."
risk: "Blocking the list would take bulk editing and the columns of other plugins away."
last_verified: 2026-12-30
---

# The list of docs that WordPress has stays open beside the screen of weDocs

Status: Accepted (retroactive: documents existing code)

## Summary

weDocs has no entry for the list that WordPress makes for docs, but the list is there, at its usual address edit.php?post_type=docs. It shows a column with the votes, and other plugins add theirs.

## Context

WordPress makes a table for every type of post, with bulk editing, authors and filters. The screen of weDocs shows the tree and leaves such work to the table.

## Rule

- **[Free]** The post type has a screen in the admin and no entry in the menu: `free:includes/Post_Types.php::register_post_type()`. Who needs it opens its address.
- **[Free]** `free:includes/Admin/Admin.php::admin_footer_text()` writes a line into the footer, with a link "classic UI" to this list and a request for a rating. The app covers the footer on the screens of weDocs, so the line is seen on this list only: `free:src/admin/styles/fullscreen.css`.
- **[Free]** The column "Votes" shows yes and no: `free:includes/Admin/Docs_List_Table.php::docs_list_columns_row()`. Sorting by it uses the "yes" votes, and docs that never had one are then not in the list: `::sort_docs()`.
- **[Free]** The box "Helpfulness" beside a doc in the editor shows the two numbers: `::helpfulness_metabox()`.
- **[Free]** After docs were moved to Trash in this list, WordPress opens the screen of weDocs: `free:includes/Admin.php::trashed_docs_redirect()`.
- **[Free]** The rights are the same as everywhere: `edit_docs` for the list, and the right for each doc.
- **[Free]** What is done here follows the rules of weDocs, too: moving to Trash takes the content along (ADR 0025), and the place of a doc is checked in the block editor (ADR 0021).

## Settings that change it

None. The rule holds on every site.

## Worked example

An editor wants to give twenty articles another author. The screen of weDocs has no field for that. The editor opens edit.php?post_type=docs in the admin, searches or filters, selects the twenty articles, chooses "Edit" and sets the author.

## Edge cases

- A user without `edit_docs` cannot open the list, although the menu of weDocs may show.
- The Trash of this list and the one of weDocs show the same docs. The one of weDocs shows a doc with its content as one row.
- Sorting by votes hides docs that never had a "yes" vote, also when they have "no" votes.

## Why

The table costs nothing and does what a tree cannot do well.

## Consequences and risks

- Bulk editing can change the parent of a doc without the check for the number of levels.
- The jump to weDocs after moving to Trash surprises people who work in the list.
- Nothing in the screens of weDocs says that this list exists.

## Recommendations

None for 3.0.0.

## Known gaps

The screens of weDocs have no visible link to this list. The one in the footer is covered.

Setting the parent with the quick edit of this list does not pass the check for seven levels. A doc that is too deep stays readable and can be moved up.

## Rules for agents

- Do keep the columns working with `counts()` of `Voting`.
- Do keep the hooks on WordPress actions, so that work in this list follows the same rules.
- Do not add an entry for the list to the menu.

## Related

ADR 0008, ADR 0025, ADR 0026, ADR 0040, ADR 0063; [docs and sections](reference/docs-and-sections.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
