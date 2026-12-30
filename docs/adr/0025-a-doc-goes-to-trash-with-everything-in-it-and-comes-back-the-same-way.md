---
id: wedocs-adr-0025
title: "A doc goes to Trash with everything in it and comes back the same way"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [docs]
related: [wedocs-adr-0021, wedocs-adr-0022, wedocs-adr-0026, wedocs-adr-0048]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/DocTrash.php
  - wedocs/includes/Stores/DocStore.php
  - wedocs/includes/REST/DocTrashController.php
  - wedocs/includes/REST/DocsController.php
  - wedocs/src/admin/features/trash/TrashScreen.tsx
  - wedocs/tests/test-service-doc-trash.php
  - wedocs/tests/test-docs-rest-trash.php
trade_off: "One click removes or restores a whole tree with its old states, at the cost of a mark on each post that went along."
risk: "Without the mark a restored doc would come back empty, or with articles that the owner had deleted earlier on purpose."
last_verified: 2026-12-30
---

# A doc goes to Trash with everything in it and comes back the same way

Status: Accepted (retroactive: documents existing code)

## Summary

Moving a doc to Trash moves its sections and articles, too. Restoring the doc restores exactly those, each with the status it had. What was in Trash before stays there. The Trash screen in the weDocs admin lists what was deleted and can restore it or delete it for good.

## Context

WordPress moves one post at a time. A doc in Trash would leave its articles behind, without a doc above them. weDocs has tied them together since 2.6.2. The Trash screen of its own is new in 3.0.0.

## Rule

- **[Free]** The rule hangs on the hooks of WordPress, so it holds for every way a doc is moved to Trash and back, also outside the weDocs admin: `free:includes/Services/DocTrash.php::register_hooks()`.
- **[Free]** `::trash_descendants()` moves everything below a doc and writes the ID of the doc into the post meta `_wedocs_trashed_with`: `free:includes/Stores/DocStore.php::TRASHED_WITH_META`.
- **[Free]** Content that was in Trash already keeps its own mark. It does not come back with the doc.
- **[Free]** `free:includes/Services/DocTrash.php::untrash_descendants()` restores what carries the mark. `::keep_previous_status()` gives each its old status back, in place of the draft that WordPress would give.
- **[Free]** Deleting a doc in Trash for good deletes what went there with it: `::delete_descendants()`.
- **[Free]** An article cannot be restored while a doc above it is in Trash: `wedocs_parent_in_trash`, status 409. The text names the doc that has to come first, when the user may edit that doc.
- **[Free]** The list holds what was deleted by itself, the latest first, with the number of entries that went along: `::listing()`. An entry is shown only to a user who may edit it and everything that went along. The screen has a search. Entries can be ticked to restore them or to delete them for good together, those on the open page only: `free:src/admin/features/trash/TrashScreen.tsx`.
- **[Free]** Every entry has a date on which WordPress deletes it for good: the day of the deletion plus `EMPTY_TRASH_DAYS`.
- **[Free]** "Empty Trash" deletes 50 entries in a request (`free:includes/Services/DocTrash.php::EMPTY_BATCH`) and goes on until nothing is left.
- **[Free]** On a site that has switched Trash off, the request is refused with `wedocs_trash_disabled` and the status 501.
- **[Free]** Who may move a doc to Trash: whoever may edit it and everything below it. Else the answer is "This documentation contains articles you cannot delete.": `free:includes/REST/DocsController.php::delete_item_permissions_check()`.

## Settings that change it

None. The rule holds on every site.

## Worked example

"Guide" has the sections A (published) and B (draft). The owner deletes B, and later "Guide". Trash shows two rows: "Guide and 1 entry" and "B". The owner restores "Guide". It comes back with A, both published. B stays in Trash, and can be restored after that. It then comes back as a draft.

## Edge cases

- An article that went to Trash with its doc and is restored through WordPress itself, while the doc is still in Trash, becomes a draft.
- When another plugin deletes a doc for good and not through Trash, WordPress moves what is right below it one level up. Nothing of the content is lost.
- A doc in Trash cannot be edited: the route answers `wedocs_doc_in_trash` with 409.
- Two windows: a doc that somebody else restored meanwhile is not deleted for good. The answer is `wedocs_doc_not_in_trash` with 409.
- WordPress can leave `__trashed` at the end of an address. weDocs takes it off when the doc comes back: `free:includes/Services/DocTrash.php::restore_slug()`.
- The administrator and the editor see the whole Trash. An author has no right to edit docs and does not see it.

## Why

The doc is what people delete, not forty posts. The mark is the only way to know later what belonged together. The old status matters, because a draft that comes back published would show unfinished text.

## Consequences and risks

- Deleting a doc with hundreds of articles writes each of them. The first request can take some seconds.
- "Empty Trash" is made of several requests. A user who closes the window in between has emptied a part.
- The Trash of a site with many thousands of entries is read as a whole for each page of the list. The code marks this limit in a comment.

## Recommendations

None for 3.0.0.

## Known gaps

The time a very large Trash takes was not measured.

## Rules for agents

- Do call `trash()`, `restore()` or `delete_trashed()` of `DocTrash`, not the functions of WordPress, when you need an error a user can read.
- Do keep the mark when you copy or move a doc in Trash.
- Do not delete a parent before its children: WordPress would move them up to the next parent.

## Related

ADR 0021, ADR 0022, ADR 0026, ADR 0048; [docs and sections](reference/docs-and-sections.md), [REST routes](reference/rest-routes.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
