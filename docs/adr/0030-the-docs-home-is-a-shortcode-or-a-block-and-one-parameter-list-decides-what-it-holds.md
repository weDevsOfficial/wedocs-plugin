---
id: wedocs-adr-0030
title: "The docs home is a shortcode or a block and one parameter list decides what it holds"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [docs-home, blocks]
related: [wedocs-adr-0022, wedocs-adr-0031, wedocs-adr-0032, wedocs-adr-0034, wedocs-adr-0039, wedocs-adr-0043, wedocs-adr-0056]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Shortcode.php
  - wedocs/includes/Services/DocsHome.php
  - wedocs/includes/Frontend/DocsHomePart.php
  - wedocs/includes/Frontend/DocsGridBlock.php
  - wedocs/src/blocks/DocsGrid
  - wedocs/templates/shortcode.php
  - wedocs/src/admin/features/settings/shortcodes.ts
  - wedocs/tests/test-docs-grid-block.php
trade_off: "Any page can show the docs, and several pages can show different ones, at the cost that the site has to be told which page is the docs home."
risk: "A default that changes here changes every page on which the shortcode stands without parameters."
last_verified: 2026-12-30
---

# The docs home is a shortcode or a block and one parameter list decides what it holds

Status: Accepted (retroactive: documents existing code)

## Summary

`[wedocs]` or the block "weDocs Docs Grid" draws the list of docs on any page. Without parameters it shows all docs that the reader may read, each with its sections. Parameters choose docs, their number, the look and the parts for this one page.

## Context

The shortcode is as old as weDocs, and thousands of pages hold it. All parameters of 2.6.6 still work. New in 3.0.0 are the templates and the parameters for them, and links that open in the same tab.

## Rule

- **[Free]** The shortcode is read in `free:includes/Shortcode.php::wedocs()`. The page is put together by `free:includes/Services/DocsHome.php::page()`.
- **[Free]** `include` (default `any`) names the IDs of docs to show, `exclude` the ones to leave out. When both are given, `include` counts and `exclude` does not.
- **[Free]** `col` (default 2) is the number of columns in the template Cards, from 1 to 4. A list with one doc has one column.
- **[Free]** `items` is the number of sections for each doc: 10 in Cards, all in the other templates.
- **[Free]** `paginate` is the number of docs on a page. Empty means all. The page number stands in the address as `wedocs_page`, and a number that is too high shows the last page.
- **[Free]** `more` is the text of the link to a doc, "View Details" by default. An empty one leaves the link out.
- **[Free]** `template` and `heading` choose the look for this page. `show_heading`, `trending`, `recent`, `products`, `dark_topics` and `categories` take `on` or `off`. Left out, the settings decide: `free:includes/Services/DocTemplates.php::OWN`.
- **[Free]** `new_tab` takes `yes` or `no`. Left out, `templates.new_tab` decides, which is off. The filter `wedocs_docs_home_open_in_new_tab` has the last word.
- **[Free]** The docs stand in the order of `menu_order`. Docs that the reader may not read are left out before the pages are counted.
- **[Free]** In Cards the title of a section or an article is cut after 60 characters when there is more than one column, else after 160: `free:includes/Frontend/DocsHomePart.php::entry()`. The title of a doc is never cut.
- **[Free]** The block without a template keeps the grid of its own, as it was before 3.0.0. With a template it draws what the shortcode draws: `free:includes/Frontend/DocsGridBlock.php::render()`. It can also sort by ID or name. It has no field for `include`, `col`, `more` and `new_tab`: for these take the shortcode.
- **[Free]** A block with a template and nothing to show tells people with `edit_docs` why. Readers see nothing.
- **[Free]** The FAQ stand below the docs when `general.show_faq` is on.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.docs_home` | Settings, General | `0` | Names the page. The breadcrumb links to it, and the width and frame rules apply to it |
| `general.enable_search` | Settings, General | `on` | The search field above the docs |
| `general.show_faq` | Settings, General | `off` | FAQ below the docs |
| `templates.home` | Settings, Templates | `cards` | The look where the page names none |
| `templates.new_tab` | Settings, Templates | `off` | Links open in a new tab |

## Worked example

`[wedocs include="12,34" template="help-desk" trending="on" new_tab="yes"]` shows the docs 12 and 34 in the look Help desk, with cards for the ten articles with the most views out of these two docs. The links open in a new tab. The other pages of the site stay as they are.

## Edge cases

- `include` can name a section. It then stands in the list like a doc.
- `items="0"` and numbers below -1 are read as WordPress reads them.
- Two shortcodes with `paginate` on one page share the number in the address.
- A file `shortcode.php` in the folder `wedocs` of the theme draws the list in place of weDocs, see ADR 0016.
- Docs for vendors are not in the list, whoever looks at it, see ADR 0050.

## Why

A page belongs to the site and not to weDocs, so the owner can put a text above the docs and give the page any address. One function draws the shortcode and the block with a template, so both look the same.

## Consequences and risks

- Sites that relied on the new tab have to switch it on after the update to 3.0.0.
- Each parameter works for one page. Somebody who changes a setting sees no change on a page that says something else.

## Recommendations

None for 3.0.0.

## Known gaps

A block without a template does not follow the settings for templates. This is on purpose, for pages that were made before.

## Rules for agents

- Do add a new parameter to `wedocs()` of `Shortcode`, to the block and to the list in `src/admin/features/settings/shortcodes.ts`.
- Do keep the default of every parameter that exists.
- Do not read the settings in the template: the page decides first.

## Related

ADR 0022, ADR 0031, ADR 0032, ADR 0034, ADR 0039, ADR 0043, ADR 0056; [docs home and templates](reference/docs-home-and-templates.md), [blocks, shortcodes and Elementor](reference/blocks-shortcodes-and-elementor.md), [settings](reference/settings.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
