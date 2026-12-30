---
id: wedocs-adr-0059
title: "The first activation makes a page for the docs gives the rights and opens weDocs once"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [setup]
related: [wedocs-adr-0006, wedocs-adr-0026, wedocs-adr-0030, wedocs-adr-0041, wedocs-adr-0053]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Installer.php
  - wedocs/includes/Admin.php
  - wedocs/includes/Services/Upgrader.php
  - wedocs/includes/Stores/HousekeepingStore.php
  - wedocs/includes/functions.php
  - wedocs/wedocs.php
  - wedocs/tests/test-db-version.php
trade_off: "A new site has a working docs home after one click, at the cost of a page that the owner did not make."
risk: "Running the first steps again on an old site would make a second docs page."
last_verified: 2026-12-30
---

# The first activation makes a page for the docs gives the rights and opens weDocs once

Status: Accepted (retroactive: documents existing code)

## Summary

When weDocs is activated for the first time, it makes a page "Documentation" with the shortcode, unless one exists. It creates its two tables and gives administrators and editors the rights for docs. The next page of the admin is the one of weDocs, once.

## Context

A plugin for docs is of no use before readers can find them. The page and the redirect are as old as weDocs. The tables came with 3.0.0.

## Rule

- **[Free]** `free:includes/Installer.php::run()` does the work at the activation.
- **[Free]** The page has the title "Documentation", the address `docs`, the shortcode `[wedocs]` and closed comments, and is published at once: `::maybe_create_docs_page()`. It becomes the docs home in the settings.
- **[Free]** No page is made when weDocs was on the site before, or when a page already holds the shortcode.
- **[Free]** The tables for numbers of the dashboard are made: `free:includes/Stores/StatsStore.php::create_tables()`. When the database refuses, weDocs works without them and tries again when somebody opens the admin area.
- **[Free]** The rights are given each time weDocs is activated, see ADR 0026.
- **[Free]** The addresses are built anew: `free:includes/Installer.php::timestamps()`. The time of the first installation and the version are kept in the options `wedocs_installed` and `wedocs_version`.
- **[Free]** After each activation the first page of the admin leads to weDocs, once, and never for a request in the background: `free:includes/Admin.php::handle_plugin_activate_redirection()`.
- **[Free]** An update of the plugin is no activation. It runs the steps of ADR 0006.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.docs_home` | Settings, General | `0`, the new page after a first activation | The docs home |

## Worked example

An owner installs weDocs on a new site. After "Activate" the screen of weDocs opens and says that there are no docs yet. The site has the page "Documentation", which readers can open at docs/. On an older site with a page "Help" that holds `[wedocs]` nothing is made, and the owner chooses "Help" in the settings.

## Edge cases

- An owner who deletes the page does not get it back by activating again. The settings offer to make one, see ADR 0056.
- Several plugins activated at once: the redirect still leads to weDocs.
- Removing the plugin leaves docs, settings and tables in the database.

## Why

The owner sees a result at once and can change the page like any other. Doing it once only keeps the site of the owner in the owner's hands.

## Consequences and risks

- A site with the page `docs` of its own gets "docs-2" for the new page.
- A role that got rights for docs by hand loses them when weDocs is activated again.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do put a new step for a first start into `Installer`, and a step for an update into the upgrade of ADR 0006.
- Do check the version before you make content.
- Do not redirect more than once.

## Related

ADR 0006, ADR 0026, ADR 0030, ADR 0041, ADR 0053; [docs and sections](reference/docs-and-sections.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
