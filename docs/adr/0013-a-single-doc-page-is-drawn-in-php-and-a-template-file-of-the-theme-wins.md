---
id: wedocs-adr-0013
title: "A single doc page is drawn in PHP and a template file of the theme wins"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: architecture
areas: [architecture, site, templates]
related: [wedocs-adr-0012, wedocs-adr-0014, wedocs-adr-0016, wedocs-adr-0033, wedocs-adr-0034, wedocs-adr-0035, wedocs-adr-0044]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/templates/single-docs.php
  - wedocs/templates/doc-page.php
  - wedocs/templates/docs-sidebar.php
  - wedocs/includes/Frontend.php
  - wedocs/includes/Frontend/DocPageBlock.php
  - wedocs/includes/Frontend/Renderer.php
  - wedocs/src/frontend/single-doc.ts
  - wedocs/assets/js/frontend.js
trade_off: "Old theme overrides, hooks and page builders keep working, at the cost that this page does not use the parts of the new site frontend."
risk: "A renamed file, class or hook of the doc page breaks themes that copied or styled it."
last_verified: 2026-12-30
---

# A single doc page is drawn in PHP and a template file of the theme wins

Status: Accepted

## Summary

The page of one doc is made by PHP templates, as before. A theme can bring its own copy of any of them. A small script adds the drawer on a phone and the help form, but the text of the doc never waits for a script.

## Context

The doc page is the page that themes and snippets change most. In 2.6.6 it was one large template with a few parts. Moving it into React would have broken every copy in a theme and gained little: a doc is text.

## Rule

- **[Free]** Who draws the page is decided by `free:includes/functions.php::wedocs_get_single_doc_renderer()`: PHP, a block template or Elementor. This record is about PHP. See ADR 0034 for the choice.
- **[Free]** With PHP, `free:includes/Frontend.php::template_loader()` takes the first file that exists: `docs.php` in the theme, `single-docs.php` in the theme, the same name in the folder `wedocs/` of the theme, and then the one of weDocs.
- **[Free]** `free:templates/single-docs.php` prints the header of the theme, the doc and the footer of the theme. The doc itself is in `free:templates/doc-page.php`.
- **[Free]** The page is made of small files: the list of docs, the line above the doc, the label, what is below the doc, the vote and the help form. Each is found with `free:includes/functions.php::wedocs_get_template_part()`, so a theme can replace one alone.
- **[Free]** The actions `wedocs_before_main_content` and `wedocs_after_main_content` stand around the doc. weDocs prints its wrapper there at priority 10.
- **[Free]** The look comes from `free:includes/Frontend/Renderer.php::enqueue_single_doc()`, which `single-docs.php` of weDocs calls. A theme with its own `single-docs.php` does not get the new look unless it calls this too.
- **[Free]** A page has one main element. When the header of the theme has opened one, weDocs prints a `div`: `::main_tag()`.
- **[Free]** The block "weDocs Doc Page" draws the same files inside a block template: `free:includes/Frontend/DocPageBlock.php::render()`. The filter `wedocs_doc_page` lets an add-on bring a page of its own there.
- **[Free]** Three themes have support of their own, because their wrapper or their sidebar needs it: `free:includes/Theme_Support.php::theme_support()`.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| Single Doc Template | `general.single_doc_template` | empty, which is automatic | `legacy` draws the page as described here, `block` and `elementor` hand it over |
| Template of the single doc page | `templates.article` | `classic` | The look on top of the same markup |

## Worked example

A theme has the file `content-feedback.php` in its folder `wedocs/`, with other words for the vote. After the update to 3.0.0 the doc page has the new look, and the vote still comes from the file of the theme, because only this one file is replaced.

## Edge cases

- A block theme has no header file. weDocs prints the header and footer parts of the block theme around the doc.
- The post meta `skip_sidebar` with the value `yes` leaves out the list of docs on one doc.
- A block theme without a file for comments gets the comments block of WordPress: `free:includes/functions.php::wedocs_comments_template()`.
- The script `assets/js/frontend.js` for the vote, the print button and the search is still the one with jQuery.

## Why

A doc is read, printed and copied. The server can do all of this. Keeping the files and hooks means that the work people have put into their theme is not lost.

## Consequences and risks

- Classes of the old markup stay in the templates, even where the new look does not use them.
- A theme that copied the whole page keeps the old page until its owner updates the copy.

## Recommendations

None for 3.0.0.

## Known gaps

The admin does not tell an owner that a theme overrides a template of weDocs.

## Rules for agents

- Do keep names, classes and test IDs of the templates, and the two actions around the doc.
- Do put new parts of the page into a file of their own, loaded with `wedocs_get_template_part()`.
- Do look at the page with a classic theme and with a block theme.
- Do not make the text of a doc or the list of docs depend on a script.

## Related

ADR 0012, ADR 0014, ADR 0016, ADR 0033, ADR 0034, ADR 0035, ADR 0044. Reference pages: [the site frontend](reference/site-frontend.md), [every hook](reference/hooks.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
