---
id: wedocs-adr-0048
title: "BetterDocs articles move into one doc with a section for each category"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: business-rule
areas: [migration]
related: [wedocs-adr-0021, wedocs-adr-0025, wedocs-adr-0026, wedocs-adr-0053]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/Migration.php
  - wedocs/includes/Stores/MigrationStore.php
  - wedocs/includes/REST/MigrationController.php
  - wedocs/includes/Admin/Migrate.php
  - wedocs/src/admin/features/migration
  - wedocs/tests/test-migration-rest.php
trade_off: "A site changes its plugin without copying a text, at the cost that BetterDocs is switched off at the end."
risk: "A second run that does not know the first one would make every section twice."
last_verified: 2026-12-30
---

# BetterDocs articles move into one doc with a section for each category

Status: Accepted (retroactive: documents existing code)

## Summary

The screen "Migration" moves the articles of BetterDocs into weDocs. The owner names a new doc, each category becomes a section, and the articles move into it. They keep their text, their ID and the date on which they were published. A run that stops can go on.

## Context

BetterDocs stores its articles as posts of the same type, `docs`, and sorts them with categories. weDocs has no categories. The migration builds a tree out of them. 2.6.6 did the same; the steps, the lock and the screen are new.

## Rule

- **[Third-party: BetterDocs]** Its plugin has to be active. It can be the free one or the paid one: `free:includes/Services/Migration.php::is_source_active()`.
- **[Free]** The screen and its routes are for administrators: `free:includes/REST/MigrationController.php::admin_permissions_check()`.
- **[Free]** The state is `unavailable`, `empty`, `ready`, `running` or `done`: `free:includes/Services/Migration.php::state()`.
- **[Free]** One new doc takes everything. Its title is what the owner types, "Untitled Docs" by default.
- **[Free]** Each category becomes a published section, in the order of BetterDocs. A category without an order comes last: `free:includes/Stores/MigrationStore.php::categories()`.
- **[Free]** An article is moved, not copied: only its parent and its place change: `::move_article()`. The date of the last change becomes the day of the move. An article in several categories goes to the first of them. An article without a category stays where it is.
- **[Free]** Each request moves 20 sections and articles: `free:includes/Services/Migration.php::BATCH`. The browser goes on until all are over.
- **[Free]** Only one request moves at a time. Another one waits up to 10 seconds and then gets `wedocs_migration_busy` with 503: `free:includes/Stores/MigrationStore.php::one_at_a_time()`.
- **[Free]** At the end BetterDocs and its paid version are switched off, and the rights for docs are set as at the activation: `free:includes/Services/Migration.php::step()`. The next request builds the addresses anew: `free:includes/Admin/Migrate.php::reset_documentation_page()`.
- **[Free]** The categories and tags of BetterDocs stay in the database.
- **[Free]** Deleting the new doc for good forgets the migration, so that it can be started again: `::forget()`. A new category in BetterDocs opens it again, too.

## Settings that change it

None. The rule holds on every site.

## Worked example

BetterDocs has the categories "Start" (3 articles) and "Billing" (30 articles). The owner starts with the title "Help". The first request makes "Start", moves its 3 articles, makes "Billing" and moves 15 articles, together 20. The second one moves the other 15. "Help" then has two sections with 33 articles, and BetterDocs is off.

## Edge cases

- The browser is closed in the middle: the screen shows how far it is, and goes on.
- An article that could not be saved stops the run with its title. "Try again" goes on from there.
- Nested categories become sections beside each other.
- Articles in Trash move, too, and stay in Trash.
- A second start with nothing left answers `wedocs_migration_not_ready` with 409.

## Why

Moving keeps comments, revisions, the date of publishing and links from other plugins, because the ID stays. Both plugins use the same post type, so they cannot run side by side for long.

## Consequences and risks

- The addresses of the articles change, since they now start with the doc and the section. Links from outside need redirects from another plugin.
- There is no button to go back. A backup of the database before the start is the way back.

## Recommendations

Make a backup before the migration, and set up redirects for the addresses that matter.

## Known gaps

None found while verifying.

## Rules for agents

- Do read what is left from the database in each step.
- Do keep the lock around every change.
- Do not write into the data of BetterDocs.

## Related

ADR 0021, ADR 0025, ADR 0026, ADR 0053; [docs and sections](reference/docs-and-sections.md), [REST routes](reference/rest-routes.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
