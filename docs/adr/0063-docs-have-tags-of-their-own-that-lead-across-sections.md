---
id: wedocs-adr-0063
title: "Docs have tags of their own that lead across sections"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: business-rule
areas: [docs]
related: [wedocs-adr-0021, wedocs-adr-0023, wedocs-adr-0044, wedocs-adr-0053, wedocs-adr-0061]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Post_Types.php
  - wedocs/includes/Admin/Menu.php
  - wedocs/includes/Admin/Admin.php
  - wedocs/includes/functions.php
  - wedocs/includes/Services/SingleDoc.php
  - wedocs/templates/doc-label.php
trade_off: "One article can belong to several topics without a second place in the tree, at the cost of another thing to keep in order."
risk: "Using the tags of the blog for docs would mix posts and docs on one page."
last_verified: 2026-12-30
---

# Docs have tags of their own that lead across sections

Status: Accepted (retroactive: documents existing code)

## Summary

A doc can carry tags. They stand below the text and lead to a page with all docs that have the tag. The first tag also stands as a small word above the title. The tags of docs and the tags of the blog are apart.

## Context

An article has one place in the tree. "Refunds" belongs to payments, and also to everything about customers. Tags are as old as weDocs. The word above the title is new in 3.0.0.

## Rule

- **[Free]** The taxonomy is `doc_tag`, flat, public and with pages under `doc-tag`: `free:includes/Post_Types.php::register_taxonomy()`.
- **[Free]** The entry "Tags" in the menu opens the screen of WordPress for tags. It needs `manage_categories`: `free:includes/Admin/Menu.php::add_admin_submenu()`.
- **[Free]** An author sets the tags in the block editor.
- **[Free]** Below the text stand links to all tags of the doc: `free:includes/functions.php::wedocs_get_the_doc_tags()`.
- **[Free]** Above the title stands the first tag as text, in the order of WordPress, which is by name: `free:includes/Services/SingleDoc.php::label()`. Without a tag there is no word.
- **[Free]** The page of a tag is drawn by the theme. Closed docs are left out of it, see ADR 0023.
- **[Free]** The tags can be read over `wp/v2/doc_tag`.

## Settings that change it

None. The rule holds on every site.

## Worked example

"Refunds" has the tags "customers" and "billing". Above its title stands "billing", because it comes first by name. Below the text stand both. A click on "customers" opens doc-tag/customers/ with every doc that has this tag, from all docs of the site.

## Edge cases

- A tag without a doc stays in the list until somebody deletes it.
- A theme without a file for such pages uses the one it has for archives.
- Moving a doc keeps its tags.
- A section can have tags, too.

## Why

A second tree would make two places for one article, and nobody would know which one counts. Tags are known from the blog and need no explanation.

## Consequences and risks

- An owner who wants another word above the title has to choose the names of the tags with that in mind.
- The search of the docs does not look into the names of tags.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do use `doc_tag` for topics that go across sections.
- Do keep the address `doc-tag`.
- Do not use tags to decide who may read a doc.

## Related

ADR 0021, ADR 0023, ADR 0044, ADR 0053, ADR 0061; [docs and sections](reference/docs-and-sections.md), [single doc page](reference/single-doc-page.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
