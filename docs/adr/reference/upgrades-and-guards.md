---
id: wedocs-ref-upgrades-and-guards
title: "Upgrades and guards"
status: Accepted
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
areas: [upgrades, guards]
last_verified: 2026-12-30
---

# Upgrades and guards

What happens on a site when a version changes, and what keeps a site running that cannot run weDocs. The rules are ADR 0004, ADR 0005 and ADR 0006.

## The versions weDocs knows

| Name | Value now | Meaning |
|---|---|---|
| `WEDOCS_VERSION` | `3.0.0` | The release |
| `WEDOCS_DB_VERSION` | `3.0.0` | The last release that changed a table |
| `WEDOCS_PLATFORM_VERSION` | `1.0` | What an add-on is built against |
| `WEDOCS_MIN_PHP` | `8.0` | The lowest PHP |
| `WEDOCS_MIN_WP` | `6.6` | The lowest WordPress |
| Option `wedocs_version` | of the site | The last step of the data that ran, or the version at activation |
| Option `wedocs_db_version` | of the site | The release the tables are from |
| Option `wedocs_template_version_` with a slug | of the site | Which release looked at a saved doc template last |

## The guards

| Guard | When it acts | What the site does | Who is told |
|---|---|---|---|
| PHP or WordPress too old | At file load | weDocs does not load and switches itself off | Users with `activate_plugins` |
| Files missing | At file load | weDocs does not load and stays on | Users with `activate_plugins` |
| Pro add-on too old | `plugins_loaded`, 1 | weDocs runs, the add-on does not | Users with `update_plugins` |
| Built files of the app missing | On the page of weDocs | The rest works | Who opens the page |
| Built files of the site missing | When a part is drawn | The old template file is used | Nobody |

## What an owner sees after an update from 2.6.6

1. The docs, their addresses, votes and settings are as before.
2. The admin has a new app. Bookmarks of docs lead to the right place.
3. On the first visit to wp-admin two tables are made. The dashboard counts by day from then on. The totals are the old ones.
4. With a Pro add-on older than 2.0.0: a notice, and the features of the add-on pause until its update.
5. On a block theme: a saved doc template without any block of weDocs goes to Trash.
6. A theme with its own files for the docs looks as before.

## Steps of the data

```mermaid
flowchart TD
    A[App opens] --> B{wedocs_version older than the last step?}
    B -- no --> C[Nothing to do]
    B -- yes --> D[Bar for administrators: Update now]
    D --> E[Question: make a backup first]
    E --> F[Action Scheduler runs the steps, the oldest first]
    F --> G[Each step stores its version]
    G --> H[The app asks every 5 seconds until it is done]
```

| Step | What it did |
|---|---|
| `free:includes/Upgrader/Upgrades/V_2_0_2.php::handle_upgrade()` | Moved old settings into the group `general`, gave administrators and editors the capabilities |
| `free:includes/Upgrader/Upgrades/V_2_1_17.php::handle_upgrade()` | Set the capabilities again, for administrators and editors only |

`free:includes/Services/Upgrader.php::state()` compares with the last step in the list, not with the version of the plugin. So 3.0.0 asks for nothing on a site that has done both.

## Going back

An older release finds its data where it was. It does not know the tables, the group `templates` or the icons, and it does not show what they hold. This follows from the code. It was not tried for this page.

## How to add a step

1. Write a class for the release in `includes/Upgrader/Upgrades` that extends `free:includes/Upgrader/Abstracts/UpgradeHandler.php::UpgradeHandler`, with its version and `handle_upgrade()`.
2. Add it at the end of `free:includes/Upgrader/Upgrades/Upgrades.php::$class_list`.
3. Make it safe to run twice.
4. Test it with data of the old release.

## How to change a table

1. Change the statement in `free:includes/Stores/StatsStore.php::create_tables()`.
2. Raise `WEDOCS_DB_VERSION`.
3. Extend `free:tests/test-db-version.php`.

## Known gaps

- The notice about an outdated Pro add-on is not shown on the page of weDocs itself, see ADR 0005.
- Nothing is removed when weDocs is deleted.

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
