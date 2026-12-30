---
id: wedocs-adr-0028
title: "The list of docs can rename move and publish an entry without opening the editor"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [docs]
related: [wedocs-adr-0021, wedocs-adr-0026, wedocs-adr-0027, wedocs-adr-0029, wedocs-adr-0053]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/src/admin/features/docs/EntryDialog.tsx
  - wedocs/src/admin/features/docs/EntryMenu.tsx
  - wedocs/src/admin/stores/docs/index.ts
  - wedocs/includes/REST/DocsController.php
  - wedocs/includes/Services/DocTree.php
trade_off: "Small changes take seconds and touch nothing else, at the cost that only a few values can be changed there."
risk: "A form that sends all its values would overwrite what somebody else changed in the editor meanwhile."
last_verified: 2026-12-30
---

# The list of docs can rename move and publish an entry without opening the editor

Status: Accepted

## Summary

Every doc, section and article has a menu in the docs screen. "Quick edit" changes the title, the address and the place. Others switch between draft and published, set the icon of a doc or a section, open the page or move the entry to Trash. The text is written in the block editor.

## Context

Most changes to a tree of docs are small. Up to 2.6.6 the screen had a quick edit window, too, and saved more with it than was changed. The new one sends only what was changed.

## Rule

- **[Free]** Quick edit has the fields Title and Address, and for an article right below a section also Section, to move it to another one. An article inside another article keeps its place there; moving it needs the Pro add-on. The dialog is `free:src/admin/features/docs/EntryDialog.tsx`.
- **[Free]** Only values that differ from the stored ones are sent. Saving without a change alters only the date of the last change.
- **[Free]** The title may not be empty (`wedocs_title_required`) and may have up to 65535 bytes (`wedocs_text_too_long`). Both answer with 400: `free:includes/REST/DocsController.php::title_error()`.
- **[Free]** The address may have up to 200 characters. WordPress makes it unique among its neighbours, for example with "-2" at the end.
- **[Free]** The status can be `publish`, `draft`, `pending` or `private`. A new entry is a draft unless the request says otherwise: `::field_args()`.
- **[Free]** The menu offers "Publish" for an entry that is not published and "Switch to draft" for one that is.
- **[Free]** "Make private" and "Make public" for a whole doc are offered only while the Pro add-on runs, to people with the right to publish. The route behind it, `docs/status`, is part of the free plugin. It changes only posts that are published or private. Drafts in the doc stay drafts: `free:includes/Services/DocTree.php::set_status()`.
- **[Free]** "Move to Trash" asks first and says how many entries go along.
- **[Free]** A new entry is made with a title and one of two buttons: "Publish" or "Save as draft". Without the right to publish there is only the second. After it the message has a button "Write it" that opens the editor.
- **[Free]** The free plugin has no copy of a doc. Only a group of FAQ can be duplicated, see ADR 0043.
- **[Free]** Every answer is a doc without its text. No route under `wedocs/v1/docs` returns the content.

## Settings that change it

None. The rule holds on every site.

## Worked example

A user opens quick edit on "Refunds", changes the title to "Refunds and returns" and saves. The request holds the title only. The address stays `refunds`, so old links work. To change the address as well, the user edits the second field, and the dialog warns that links to the old address may stop working.

## Edge cases

- Changing the address of a section changes the addresses of all articles in it, since they start with it.
- An entry in Trash cannot be changed: status 409, "This doc is in Trash. Restore it first.".
- A scheduled doc shows in the list with its status. WordPress publishes it on its date. To have it published earlier, change the date in the editor.
- A user who may not edit an entry can open its page from the menu. "Edit", "Quick edit" and "Move to Trash" are grey there, and the other changes are missing.

## Why

The editor of WordPress is the right place for the text and a slow place for a typing error in a title. Sending only the change keeps two people from undoing each other's work.

## Consequences and risks

- The title and the text can be changed at the same time by two people without a conflict, since they are different fields.
- An old address is not kept by weDocs. WordPress keeps none either, because docs have parents. At most it guesses a doc whose last part begins like the old one, see ADR 0053.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do send only changed values to `docs/{id}`.
- Do check the right to publish in the screen and on the server.
- Do not add the text of a doc to these routes: lists would load it for every row.

## Related

ADR 0021, ADR 0026, ADR 0027, ADR 0029, ADR 0053; [docs and sections](reference/docs-and-sections.md), [REST routes](reference/rest-routes.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
