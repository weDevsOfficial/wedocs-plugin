---
id: wedocs-adr-0019
title: "An add-on extends weDocs only through hooks and published names"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: architecture
areas: [architecture, add-on, hooks]
related: [wedocs-adr-0001, wedocs-adr-0003, wedocs-adr-0005, wedocs-adr-0007, wedocs-adr-0010, wedocs-adr-0011, wedocs-adr-0012, wedocs-adr-0014, wedocs-adr-0026]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Core/Plugin.php
  - wedocs/includes/REST/Manager.php
  - wedocs/includes/Settings/SettingsFields.php
  - wedocs/includes/Services/DocTemplates.php
  - wedocs/includes/Services/DocAccess.php
  - wedocs/src/admin/shared/filters/index.ts
  - wedocs/src/frontend/index.ts
  - wedocs/FILTERS.md
trade_off: "weDocs has to offer a place for each wish, and in return it never has to know what an add-on does inside."
risk: "An add-on that reaches into a class or a table breaks with the next release and nobody sees why."
last_verified: 2026-12-30
---

# An add-on extends weDocs only through hooks and published names

Status: Accepted

## Summary

Everything an add-on does goes through a place that weDocs offers: a PHP filter or action, a filter of the admin app, or a function that is published for the site. weDocs works fully without any add-on.

## Context

The Pro add-on and snippets of site owners add to weDocs. In 2.6.6 some of this went through JavaScript hooks inside single screens. The rewrite was the moment to write down which doors exist.

## Rule

- **[Free]** A feature of weDocs does not call an add-on. It asks a filter, and without an answer it uses its own value.
- **[Free]** `wedocs_loaded` fires when weDocs has added its hooks. A running Pro add-on answers `wedocs_is_pro_exists`: `free:includes/Core/Plugin.php::is_pro_exists()`.
- **[Free]** The seams in PHP, each with its job:

| Seam | What it is for |
|---|---|
| `wedocs_rest_controllers` | Add a REST controller |
| `wedocs_settings_groups` | Add panels, fields and choices to the settings |
| `wedocs_docs_home_templates`, `wedocs_single_doc_templates` | Add a template |
| `wedocs_doc_page` | Draw the doc page of the block in another way |
| `wedocs_submenu`, `wedocs_replaced_admin_pages` | Change the menu, lead an old page to a screen |
| `wedocs_publish_cap`, `wedocs_doc_delete_roles` | Change who works on docs and who deletes |
| `wedocs_user_can_list_docs`, `wedocs_user_can_create_docs`, `wedocs_unlisted_doc_ids` | Change who sees the list, who starts a doc and what is left out |
| `wedocs_current_user_can_manage_settings` | Let more users into the settings |
| `wedocs_single_doc_renderer` | Decide who draws a doc page |
| `wedocs_search_excerpt`, `wedocs_search_modal_active_colors`, `wedocs_theme_color` | Change what a search shows, and the colours |
| `wedocs_ai_provider_configs` | Change the names, addresses and models of the AI providers |
| `wedocs_dashboard_stats` | Add numbers to the dashboard |
| `wedocs_doc_created`, `wedocs_helpful_feedback_voted`, `wedocs_settings_data_updated` | Hear that something happened |

- **[Free]** The seams of the admin app are the names in `free:src/admin/shared/filters/index.ts::FILTERS` and the runtime `window.wedocs`. See ADR 0010.
- **[Free]** The seams of the site are `free:includes/Frontend/Renderer.php::part()` in PHP and `window.wedocs.frontend` in the browser: the kit, `mount`, `register`, `request`, the search and the dialogs, all in `free:src/frontend/index.ts::frontend`.
- **[Free]** A filter that says what is offered does not say what is allowed. Who may open or change one doc is still decided by the capabilities of WordPress: `free:includes/Services/DocAccess.php::can_place()` and `::can_read()`.
- **[Free]** What a filter returns is checked where a wrong value would break the page. Objects of another class are passed over, as in `free:includes/REST/Manager.php::register_routes()`.

## Settings that change it

None. The rule holds on every site.

## Worked example

An agency wants writers to work only on docs that exist. One line in a snippet lets `wedocs_user_can_create_docs` answer false for everybody but administrators. The button "New doc" disappears, the entry in the toolbar goes, the editor for a new doc does not open and the REST routes refuse one. All five places ask the same method, `free:includes/Services/DocAccess.php::can_create()`.

## Edge cases

- Blocks of the add-on are registered in weDocs, so that they can be seen in the editor. Without the add-on some print nothing on the site: `free:includes/Core/Blocks.php::gate_pro_blocks()`.
- A few places know the Pro add-on by name: the guard for matching releases, the question whether it runs, and the previews of its screens.
- A filter is asked on every request. A slow callback slows the site.
- An add-on that must know whether it is running with the right weDocs compares the platform version. See ADR 0005.

## Why

A list of doors can be tested and kept. A class can then be rewritten without asking every add-on. That weDocs never depends on an add-on keeps the free plugin whole.

## Consequences and risks

- A new wish of an add-on is a new filter in weDocs, and with it a promise for years.
- Base classes for controllers and templates are public too. A new method in them can clash with one in an add-on.

## Recommendations

None for 3.0.0.

## Known gaps

`FILTERS.md` describes the filters that are new in 3.0.0 and one older one. The older ones are only in the generated list of hooks, some without a text.

## Rules for agents

- Do look into the list of hooks before you add a new one.
- Do give a new filter a sensible value for a site without an add-on.
- Do check the return value when a wrong one would stop the page.
- Do not write new code in weDocs that knows a class, a path or an option of an add-on.
- Do not change the arguments of a hook that exists.

## Related

ADR 0001, ADR 0003, ADR 0005, ADR 0007, ADR 0010, ADR 0011, ADR 0012, ADR 0014, ADR 0026. Reference pages: [every hook](reference/hooks.md), [the admin app](reference/admin-app.md), [the site frontend](reference/site-frontend.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
