---
id: wedocs-adr-0029
title: "A doc or a section can have an icon that is stored as a name from a fixed list"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [docs, templates]
related: [wedocs-adr-0021, wedocs-adr-0028, wedocs-adr-0031, wedocs-adr-0032]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Frontend/Icons.php
  - wedocs/includes/Frontend/icon-list.php
  - wedocs/includes/Frontend/icon-list-hugeicons.php
  - wedocs/includes/REST/IconsController.php
  - wedocs/includes/REST/DocsController.php
  - wedocs/includes/Stores/DocStore.php
  - wedocs/src/admin/features/docs/IconDialog.tsx
  - wedocs/tests/test-docs-rest-icons.php
trade_off: "Icons look the same everywhere and load no file, at the cost that an owner cannot upload an image."
risk: "Storing the drawing itself in place of the name would put markup from a request into every page."
last_verified: 2026-12-30
---

# A doc or a section can have an icon that is stored as a name from a fixed list

Status: Accepted

## Summary

The menu of a doc and of a section has "Add icon". The owner picks one from two sets. The docs home, the block "weDocs Sidebar" and the rows on a page show it. A doc without an icon gets a neutral one where a template needs it.

## Context

The templates of the docs home need something that tells the docs apart at a glance. A featured image is too large for a line in a list, and most docs have none. Icons are new in 3.0.0.

## Rule

- **[Free]** There are two sets with the same names: Lucide and Hugeicons. `rocket` is the one of Lucide, `hugeicons:rocket` the one of Hugeicons: `free:includes/Frontend/Icons.php::HUGEICONS`.
- **[Free]** The shapes are part of the plugin, in `free:includes/Frontend/icon-list.php` and `free:includes/Frontend/icon-list-hugeicons.php`. Nothing is loaded from another site.
- **[Free]** The post meta `_wedocs_icon` holds the name only: `free:includes/Stores/DocStore.php::ICON_META`.
- **[Free]** The route takes a name from the list, or an empty text for no icon. Everything else is refused with 400: `free:includes/REST/DocsController.php::validate_icon()`.
- **[Free]** A stored name that is not in the list draws nothing: `free:includes/Frontend/Icons.php::shapes()`.
- **[Free]** `GET /wedocs/v1/icons` gives the list with the words that find an icon. Whoever may open the list of docs may read it: `free:includes/REST/IconsController.php::get_items_permissions_check()`.
- **[Free]** The admin offers the icon for docs and sections, not for articles.
- **[Free]** Who may edit the doc may change its icon.
- **[Free]** Without an icon: Cards shows its own small page, Help desk and Directory show a sheet of paper (`file-text`). In Tiles a doc has none and a section has a folder: `free:includes/Frontend/Templates/HomeTemplate.php::fallback_icon()` and `free:includes/Frontend/Templates/Tiles.php::fallback_icon()`.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `templates.icons` | Settings, Templates | `on` | Off, the docs home draws no icons in Help desk, Tiles and Directory, and Cards shows its own page |

## Worked example

An editor opens the menu of the doc "API", chooses "Add icon", types "code" and picks one. The browser sends `icon` with the name. The docs home shows it at once in the templates that use icons, and the block "weDocs Sidebar" shows it beside an article.

## Edge cases

- An article can get an icon over the route. The rows on a page and the cards of Help desk show it.
- The icon stays with the entry when it moves or changes its level.
- Text in a language that reads from right to left does not mirror the icons.
- A request with a name of an icon that a later version removes leaves the old name stored and draws nothing.

## Why

A name from a list cannot carry code, takes a few bytes and can be drawn by PHP and by React in the same way. Two sets give a site a choice of style without an upload.

## Consequences and risks

- A new version of a set can change a drawing. The docs change with it.
- Removing a name from a list makes the icon disappear on sites that use it.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do pass every name through `has()` before you store it and through `shapes()` before you draw it.
- Do keep a name that sites may have stored.
- Do not accept SVG, a class name or an address as an icon.

## Related

ADR 0021, ADR 0028, ADR 0031, ADR 0032; [docs and sections](reference/docs-and-sections.md), [docs home and templates](reference/docs-home-and-templates.md), [REST routes](reference/rest-routes.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
