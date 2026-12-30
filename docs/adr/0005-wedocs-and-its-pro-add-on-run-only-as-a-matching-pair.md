---
id: wedocs-adr-0005
title: "weDocs and its Pro add-on run only as a matching pair"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: architecture
areas: [architecture, guards, add-on]
related: [wedocs-adr-0001, wedocs-adr-0004, wedocs-adr-0006, wedocs-adr-0019, wedocs-adr-0052, wedocs-adr-0055]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Core/ProGuard.php
  - wedocs/includes/Core/Plugin.php
  - wedocs/includes/functions.php
  - wedocs/wedocs.php
  - wedocs/tests/test-pro-guard.php
trade_off: "A site with one new and one old plugin loses the extra features for a while, but never runs half of them against code that is gone."
risk: "An old add-on that starts on a new weDocs calls code that no longer exists, and the site stops with an error."
last_verified: 2026-12-30
---

# weDocs and its Pro add-on run only as a matching pair

Status: Accepted

## Summary

A site updates weDocs and the Pro add-on at different times. When the add-on is too old for this weDocs, it is not started. weDocs then runs as the free plugin, and one notice offers the update. No docs or settings are lost.

## Context

3.0.0 changed the inside of weDocs that the add-on is built on. Releases of the add-on up to 1.4.4 were written for the old inside. Version numbers of two plugins are hard to compare, so both sides compare one number that is made for this.

## Rule

- **[Free]** `free:wedocs.php` defines `WEDOCS_PLATFORM_VERSION` as `1.0`. This is what an add-on is built against. It changes only when an add-on has to change.
- **[Free]** `free:includes/Core/ProGuard.php::MIN_PRO_PLATFORM` is the lowest platform an add-on must be written for, now `1.0`. `::MIN_PRO_VERSION` is the release that brings it, now `2.0.0`. It is only shown in the notice.
- **[Free]** `::is_outdated()` is true when the add-on is loaded and names no platform, or a lower one. A newer platform is accepted here.
- **[Free]** `::stop_outdated_pro()` runs on `plugins_loaded` at priority 1, before any release of the add-on starts. It takes back the start of the add-on. The licence check and the updater of the add-on stay, because the site needs them to get the new release.
- **[Free]** A stopped add-on counts as absent: `free:includes/functions.php::wedocs_is_pro_active()` and `::wedocs_pro_exists()` answer false, and the filter `wedocs_is_pro_exists` stays false because only a running add-on answers it.
- **[Free]** The other direction is the job of the add-on: it makes the same check against weDocs and does not start on one that is too old. The comment of `free:includes/Core/ProGuard.php::ProGuard` names this.
- **[Free]** `::update_offer()` holds what to say: "weDocs Pro needs an update", both version numbers and the address of the update. Only a user with `update_plugins` gets it.
- **[Free]** `::pro_update_notice()` prints it as a notice on the pages of WordPress. The page of weDocs prints no notices (`free:includes/Admin/App.php::open()`), so the app gets the same offer with its start data and shows it as a bar above every screen (`free:src/admin/features/notices/Notices.tsx::ProUpdateNotice`).
- **[Free]** The button calls `free:includes/Core/ProGuard.php::update_pro_now()`: it checks the nonce and `update_plugins`, asks for a fresh update offer and hands over to the plugin update of WordPress. Without an offer the user goes back to the plugins screen and reads that the license has to be active.
- **[Free]** Nothing is updated without that click.

## Settings that change it

None. The rule holds on every site.

## Worked example

A site runs weDocs 2.6.6 with the add-on 1.4.4. WordPress updates weDocs to 3.0.0 in the night. On the next request the add-on names no platform, so it is stopped. Readers see the docs with the look and the features of the free plugin. The administrator opens the plugins screen, reads the notice, clicks "Update now" and gets the add-on 2.0.0. Now both start, and what was stored before is used again.

## Edge cases

- What weDocs itself keeps closed stays closed while the add-on is stopped, for example private docs: `free:tests/test-pro-guard.php::test_private_docs_stay_hidden_from_visitors_while_pro_is_stopped()`.
- When the add-on is gone and left its addresses in the rewrite rules, `free:includes/Core/ProGuard.php::drop_pro_rewrite_rules()` rebuilds the rules once.
- An add-on that is present and up to date but has no active license is another case. It answers the filter `wedocs_pro_lock` with `missing` or `inactive`. See ADR 0052.

## Why

A plugin that half works is worse than one that is off, because its parts count on each other. One number for the platform lets both plugins have their own release numbers. Leaving the updater alive is what makes the way out one click long.

## Consequences and risks

- Raise `MIN_PRO_PLATFORM`, `MIN_PRO_VERSION` and `WEDOCS_PLATFORM_VERSION` only for a change that breaks an add-on, and then together.
- An owner who updates only weDocs sees fewer features until the second update. The notice says that docs and settings are safe.

## Recommendations

Do not offer an upgrade inside the app while an add-on is paused. See the known gap.

## Known gaps

Below the bar, the screens of the add-on and the button "Upgrade to Pro" look as on a site that never had it.

## Rules for agents

- Do ask `wedocs_is_pro_active()` or the method `is_pro_exists()` of the plugin class whether the add-on runs.
- Do not test for a class or a constant of the add-on. Both exist while it is stopped.
- Do not stop the licence check or the updater of an outdated add-on.
- Do not translate a text in the code that runs on `plugins_loaded`.

## Related

ADR 0001, ADR 0004, ADR 0006, ADR 0019, ADR 0052, ADR 0055. Reference pages: [upgrades and guards](reference/upgrades-and-guards.md), [bootstrap and container](reference/bootstrap-and-container.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
