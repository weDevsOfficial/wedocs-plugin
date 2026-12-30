---
id: wedocs-adr-0060
title: "Three themes get a wrapper of their own and every other theme gets the general one"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [theme]
related: [wedocs-adr-0013, wedocs-adr-0016, wedocs-adr-0034, wedocs-adr-0035]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Theme_Support.php
  - wedocs/includes/Theme/Twenty_Fifteen.php
  - wedocs/includes/Theme/Twenty_Seventeen.php
  - wedocs/includes/Theme/Astra.php
  - wedocs/includes/functions.php
  - wedocs/templates/single-docs.php
trade_off: "Known themes look right without a file from the owner, at the cost of code for single themes."
risk: "Taking a hook away breaks themes that put their own wrapper around the docs."
last_verified: 2026-12-30
---

# Three themes get a wrapper of their own and every other theme gets the general one

Status: Accepted (retroactive: documents existing code)

## Summary

The page of a doc stands inside elements that a theme expects. For Twenty Fifteen, Twenty Seventeen and Astra weDocs knows them. All others get a plain wrapper that a theme can replace with two hooks.

## Context

Classic themes style a page by the elements around it. weDocs draws its own page, so it has to print them. This is as old as the page itself.

## Rule

- **[Free]** `free:includes/Theme_Support.php::theme_support()` looks at the parent theme and starts the class for it.
- **[Free]** The actions `wedocs_before_main_content` and `wedocs_after_main_content` open and close the wrapper. By default `free:includes/functions.php::wedocs_template_wrapper_start()` and `::wedocs_template_wrapper_end()` run on them.
- **[Third-party: Twenty Fifteen]** It gets its own elements around the doc: `free:includes/Theme/Twenty_Fifteen.php::wrapper_start()`.
- **[Third-party: Twenty Seventeen]** The same, and the class for a sidebar is taken from the page: `free:includes/Theme/Twenty_Seventeen.php::body_classes()`.
- **[Third-party: Astra]** A doc is shown without the sidebar of the theme: `free:includes/Theme/Astra.php::page_layout()`.
- **[Free]** A theme with `docs.php` or `single-docs.php` draws the page by itself.
- **[Free]** The width, the header and the colours are settings, not code for a theme: ADR 0035, ADR 0036 and ADR 0037.

## Settings that change it

None. The rule holds on every site.

## Worked example

A site uses a child theme of Astra with a sidebar on all pages. On a doc weDocs asks for the layout `no-sidebar`, so the list of docs is the only column beside the text. On the blog the sidebar stays.

## Edge cases

- A child theme counts as its parent.
- The code runs only where the page is drawn in PHP. The block template takes the elements of the theme by itself.
- Another theme that prints its sidebar beside the docs keeps it. The docs then keep to the room that is left.

## Why

Three classes are little to keep up to date. For all other themes the hooks are enough, and a file in the theme is the last way.

## Consequences and risks

- A new version of one of the three themes can need a change here.
- A site that removes the two actions gets the page without a wrapper.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do keep both actions, with their names, around the page of a doc.
- Do solve a problem with one theme by a general rule first.
- Do not add a class for a theme without a site that needs it.

## Related

ADR 0013, ADR 0016, ADR 0034, ADR 0035; [single doc page](reference/single-doc-page.md), [hooks](reference/hooks.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
