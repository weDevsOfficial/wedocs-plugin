---
id: wedocs-adr-0016
title: "A template file in the theme turns React off for that part"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: architecture
areas: [architecture, site, templates]
related: [wedocs-adr-0007, wedocs-adr-0012, wedocs-adr-0013, wedocs-adr-0014, wedocs-adr-0043, wedocs-adr-0050]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Frontend/Renderer.php
  - wedocs/includes/Shortcode.php
  - wedocs/includes/functions.php
  - wedocs/templates/shortcode.php
  - wedocs/templates/shortcode-faq.php
  - wedocs/templates/doc-search-form.php
trade_off: "A theme that made its own list of docs keeps it unchanged, at the cost that this site gets no new templates for that list."
risk: "Drawing a part over the file of a theme throws away work that the owner paid for."
last_verified: 2026-12-30
---

# A template file in the theme turns React off for that part

Status: Accepted

## Summary

A theme can bring its own file for the list of docs or for the FAQ. weDocs then uses this file as it always did and leaves its new drawing out. This is decided for each part alone.

## Context

Overriding a template by copying it into the theme is a feature weDocs has had for years. Since 3.0.0 the list of docs and the FAQ are parts that PHP and React draw together. A copied file knows nothing about that.

## Rule

- **[Free]** Before weDocs draws the list of docs it asks which file would be used: `free:includes/functions.php::wedocs_locate_template()` looks in the folder `wedocs/` of the theme, then in the theme itself, and last in weDocs. A child theme comes before its parent.
- **[Free]** `free:includes/Frontend/Renderer.php::replaces()` compares this path with the one of weDocs. Only when they are the same, the new drawing is used.
- **[Free]** For the docs home two files count: `shortcode.php` and, while the search field is on, `doc-search-form.php`. For the FAQ it is `shortcode-faq.php`.
- **[Free]** When a file of the theme is found, weDocs loads the old styles and scripts and includes that file: `free:includes/Shortcode.php::wedocs()` and `::wedocs_faq()`.
- **[Free]** An add-on or a snippet can name another file with the filters `wedocs_get_doc_listing_template_dir`, `wedocs_get_faq_listing_template_dir`, `wedocs_set_template_path` and `wedocs_get_template_part`. This counts like a file of the theme.
- **[Free]** The old file is also used in a feed, and when the built files of the site are missing.
- **[Free]** The list of docs in the vendor dashboard of Dokan always uses the old file, because it has addresses of its own.
- **[Free]** The page of one doc is made of files anyway. A file of the theme replaces only its own piece there. See ADR 0013.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| Enable searchbar on docs home | `general.enable_search` | `on` | While it is `off`, a copy of the search form in the theme does not count |

The folder in the theme is `wedocs/`. The filter `wedocs_theme_dir_path` can change it.

## Worked example

A theme has a copy of `shortcode.php` with a banner above the docs. After the update the docs home looks exactly as before, with the banner. The owner picks Help desk in the settings: the page does not change, because the file of the theme draws it. The FAQ below the docs has the new look, because the theme has no `shortcode-faq.php`. The owner renames the file, and the docs home appears in Help desk.

## Edge cases

- A copy that is equal to the file of weDocs, letter by letter, still counts as a file of the theme. The path decides, not the content.
- The block for the docs grid draws the shortcode once a template is chosen in it. Then the same rule applies.
- The old file asks the database once for each section. The new drawing needs one query for each level.

## Why

The owner of a file expects that an update does not change it. Comparing the path is simple and cannot be wrong. Deciding for each part alone lets a site keep one old piece and still get the rest.

## Consequences and risks

- Support has to look into the theme first when a template of the settings "does nothing".
- The old files must stay in weDocs and must keep working, with their variables.

## Recommendations

Say in the settings that a file of the theme draws the docs home.

## Known gaps

The settings do not say that a theme overrides the docs home, although the choice of a template has no effect then.

## Rules for agents

- Do ask `replaces()` before you draw a part in the place of a template file.
- Do keep the variables that `shortcode.php` and `shortcode-faq.php` get.
- Do test a change of the docs home once with a copy of the file in a theme.
- Do not delete a template file because React has a drawing for it.

## Related

ADR 0007, ADR 0012, ADR 0013, ADR 0014, ADR 0043, ADR 0050. Reference pages: [the site frontend](reference/site-frontend.md), [blocks and data](reference/blocks-and-data.md), [every hook](reference/hooks.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
