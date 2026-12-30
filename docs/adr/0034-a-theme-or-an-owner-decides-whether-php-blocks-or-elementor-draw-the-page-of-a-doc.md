---
id: wedocs-adr-0034
title: "A theme or an owner decides whether PHP blocks or Elementor draw the page of a doc"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: business-rule
areas: [single-doc, templates]
related: [wedocs-adr-0013, wedocs-adr-0016, wedocs-adr-0033, wedocs-adr-0036, wedocs-adr-0049, wedocs-adr-0053]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/functions.php
  - wedocs/includes/Frontend.php
  - wedocs/includes/Templates/SiteTemplates.php
  - wedocs/includes/Templates/TemplateManager.php
  - wedocs/includes/Templates/AbstractTemplate.php
  - wedocs/includes/Templates/SingleDocTemplate.php
  - wedocs/includes/Frontend/DocPageBlock.php
  - wedocs/includes/Settings/SettingsFields.php
  - wedocs/templates/block-templates/single-docs.html
  - wedocs/tests/test-block-template.php
  - wedocs/tests/test-doc-page-block.php
trade_off: "Every kind of theme gets a page that fits it, at the cost of three ways to one page."
risk: "A change made in one way only leaves the sites that use another way without it."
last_verified: 2026-12-30
---

# A theme or an owner decides whether PHP blocks or Elementor draw the page of a doc

Status: Accepted (retroactive: documents existing code)

## Summary

The page of a doc can come from the PHP template of weDocs, from a block template that the owner edits in the Site Editor, or from Elementor. "Automatic" picks by the theme. An owner can force one of the three, and on a block theme a single doc can have a template of its own.

## Context

A classic theme has PHP files, a block theme has templates in the Site Editor, and some sites build every page with Elementor. 2.6.6 had the same choice of three. New in 3.0.0 are the finished templates in the Site Editor.

## Rule

- **[Free]** `free:includes/functions.php::wedocs_get_single_doc_renderer()` answers `legacy` (PHP), `block` or `elementor`. The filter `wedocs_single_doc_renderer` has the last word.
- **[Free]** First the setting `general.single_doc_template` counts, when it is one of the three. `elementor` counts only while Elementor can draw the page: `::wedocs_elementor_can_render_single_doc()`.
- **[Free]** Then an old switch, `use_legacy_template`, that sites may have stored: `on` is PHP, `off` is the block template.
- **[Free]** Else weDocs looks for itself: Elementor with a template of weDocs in the library, then `block` on a block theme, then `legacy`.
- **[Free]** The block template needs WordPress 6.7 and a theme that uses block templates. Otherwise the page is drawn in PHP: `::wedocs_usable_single_doc_renderer()`. The settings say so beside the choice.
- **[Free]** With PHP, a file of the theme wins over the one of weDocs: `docs.php` or `single-docs.php` in the theme, or `single-docs.php` in its folder `wedocs`. See `free:includes/Frontend.php::template_loader()`.
- **[Free]** On a block theme the Site Editor has the template "Single Documentation" for all docs, one entry for each look of a doc page and of the docs home, and one for a FAQ page: `free:includes/Templates/SiteTemplates.php::register()`.
- **[Free]** A template "Doc page: ..." that is chosen for one doc in the editor wins over the setting: `::use_chosen()`.
- **[Free]** The block "weDocs Doc Page" draws the whole page inside a template. It draws only on the page of a doc, once, and never inside a text: `free:includes/Frontend/DocPageBlock.php::render()`.
- **[Free]** A stored "Single Documentation" template that holds no block of weDocs goes to Trash, once for each version of weDocs, so that the one of the plugin shows. A template with at least one block of weDocs stays: `free:includes/Templates/TemplateManager.php::maybe_reset_db_template()`.
- **[Free]** The block template prints data for search engines, unless Yoast SEO, Rank Math, All in One SEO or SEOPress does it: `free:includes/Templates/SingleDocTemplate.php::output_article_schema()`.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.single_doc_template` | Settings, General | empty | Empty is "Automatic"; `legacy` is Classic, `block` and `elementor` force one |

## Worked example

| Site | Setting | The page is drawn by |
|---|---|---|
| Classic theme | Automatic | PHP, look from `templates.article` |
| Block theme, WordPress 6.9 | Automatic | The block template |
| Block theme, WordPress 6.6 | Block | PHP |
| Elementor without its Pro version | Elementor | What the old switch or "Automatic" says |
| Block theme, one doc with "Doc page: Reader" | Classic | Block template with Reader for this doc, PHP for the others |

## Edge cases

- A site that switches from a block theme to a classic one goes over to PHP without a change in the settings.
- An owner who edited "Single Documentation" keeps the edit. "Reset" in the Site Editor brings the one of weDocs back.
- With the block template the comments show only when `general.comments` is on.
- On WordPress 6.6 there are no templates of weDocs in the Site Editor.

## Why

A block theme has no header or footer in PHP that weDocs could call safely, and its owner expects to edit the page in the Site Editor. A classic theme has no Site Editor. "Automatic" gives each what it can use, and an owner who switches the theme does not lose the docs.

## Consequences and risks

- A new part of the page has to be added to `doc-page.php`, as a block, and as a widget for Elementor when it should be everywhere.
- The settings under Templates have no effect on a page made of single blocks.

## Recommendations

None for 3.0.0.

## Known gaps

In `wedocs_get_single_doc_renderer()` the last branch compares the version of weDocs and gives `legacy` in both cases. It has no effect.

## Rules for agents

- Do ask `wedocs_get_single_doc_renderer()` before you change what a page shows.
- Do test a change of the page with a classic theme, a block theme and, where it concerns widgets, Elementor.
- Do not write into a template that an owner has edited.

## Related

ADR 0013, ADR 0016, ADR 0033, ADR 0036, ADR 0049, ADR 0053; [single doc page](reference/single-doc-page.md), [blocks, shortcodes and Elementor](reference/blocks-shortcodes-and-elementor.md), [settings](reference/settings.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
