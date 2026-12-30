---
id: wedocs-adr-0006
title: "Data of an older weDocs keeps its shape and an update runs only the steps that are needed"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: architecture
areas: [architecture, storage, upgrades]
related: [wedocs-adr-0002, wedocs-adr-0005, wedocs-adr-0007, wedocs-adr-0011, wedocs-adr-0025, wedocs-adr-0048]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Stores/SettingsStore.php
  - wedocs/includes/Stores/StatsStore.php
  - wedocs/includes/Services/Upgrader.php
  - wedocs/includes/Upgrader
  - wedocs/includes/Installer.php
  - wedocs/wedocs.php
trade_off: "The new code has to read old shapes, and in return an update changes no docs and a site can go back."
risk: "A renamed option, meta key or post type makes the docs, votes or settings of a site disappear after the update."
last_verified: 2026-12-30
---

# Data of an older weDocs keeps its shape and an update runs only the steps that are needed

Status: Accepted

## Summary

Docs, sections, articles, FAQs, votes, views and settings are stored as in 2.6.6. The update to 3.0.0 rewrites none of them. It only adds two small tables for the numbers of the dashboard.

## Context

3.0.0 is new code on old sites. People must be able to update, and to go back when something is wrong. So the names in the database are part of what weDocs promises.

## Rule

- **[Free]** Docs stay the post type `docs`, questions `wedocs_faq`, tags `doc_tag` and groups of questions `wedocs_faq_group`. The full list of keys is in the generated page about blocks and data.
- **[Free]** All settings stay in one option, `wedocs_settings`, with one array for each group. 3.0.0 adds groups and keys and renames none.
- **[Free]** Older shapes are read, not converted. `free:includes/Stores/SettingsStore.php::effective()` moves the keys of `::FLAT_KEYS`, which stood beside the groups before 2.0, into the group `general`, and understands the old switch `use_legacy_template`.
- **[Free]** A save writes the group `general` in the new shape and keeps the old switch in step: `::changed_groups()`.
- **[Free]** `free:wedocs.php` defines `WEDOCS_DB_VERSION`, now `3.0.0`: the last release that changed a table. `free:includes/Stores/StatsStore.php::is_current()` compares it with the option `wedocs_db_version`.
- **[Free]** The tables are made on activation and, after a plain update, on the next visit to wp-admin: `free:includes/Services/Analytics.php::start_counting()`. Tables of a newer weDocs are left alone.
- **[Free]** Changes of the data of one release are steps in `free:includes/Upgrader/Upgrades/Upgrades.php::$class_list`. There are two, for `2.0.2` and `2.1.17`. 3.0.0 has none.
- **[Free]** An administrator starts these steps with a click in the app. They run in the background, the oldest first, and each stores its version in `wedocs_version`: `free:includes/Services/Upgrader.php::run()`.
- **[Free]** A finished step is never edited again.

## Settings that change it

None. The rule holds on every site.

## Worked example

A site was started with weDocs 1.6 and now updates to 3.0.0. Its option still has `print` beside the groups. The article page and the settings screen show the stored value, because every reader of the option knows the old place. The administrator changes the e-mail address and saves. Now `print` and the others stand in `general`. No doc was touched.

## Edge cases

- An activation stores the current version, so a new site needs no step.
- A site without a stored version counts as the oldest, and the app offers the steps.
- A database user without the right to create tables: nothing breaks, the dashboard has no daily numbers, and weDocs tries again on later visits.
- On a block theme each new version looks once at a doc template that was saved in the Site Editor. One without any block of weDocs goes to Trash, so that the template of weDocs is used: `free:includes/Templates/TemplateManager.php::maybe_reset_db_template()`. In 2.6.6 a template that lacked one of several blocks was deleted for good.
- An imported Elementor template is checked once for each version: `free:includes/Elementor.php::import_default_templates()`.

## Why

A conversion of a large site can stop halfway. Reading two shapes is a few lines of code and cannot lose anything. Two version numbers are needed because tables and stored values change at different times.

## Consequences and risks

- Going back to 2.6.6 keeps docs and settings: the old release does not know the new tables, the group `templates` or the icon of a doc, and leaves them where they are.
- What only 3.0.0 can show, for example a template of the docs home, is not visible after going back.
- A table that changes needs a higher `WEDOCS_DB_VERSION` in the same release.

## Recommendations

None for 3.0.0.

## Known gaps

There is no code that removes the tables or options when weDocs is deleted. That a site can go back to 2.6.6 follows from the code; it was not tried for this record.

## Rules for agents

- Do keep the name and the shape of every option, meta key, post type and taxonomy.
- Do raise `WEDOCS_DB_VERSION` when you change a table, and add a new step class when stored values must change.
- Do not edit a step of a release that is out.
- Do not run a change of data without the click of an administrator.

## Related

ADR 0002, ADR 0005, ADR 0007, ADR 0011, ADR 0025, ADR 0048. Reference pages: [upgrades and guards](reference/upgrades-and-guards.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
