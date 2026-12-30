---
id: wedocs-adr-0052
title: "Without the Pro add-on its features are named in the admin and never shown to readers"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [add-on, admin]
related: [wedocs-adr-0005, wedocs-adr-0008, wedocs-adr-0009, wedocs-adr-0019, wedocs-adr-0026, wedocs-adr-0031, wedocs-adr-0033, wedocs-adr-0050, wedocs-adr-0055]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/src/admin/features/pro-preview
  - wedocs/src/admin/features/premium
  - wedocs/src/admin/features/settings/panels.ts
  - wedocs/src/admin/shared/nav/index.ts
  - wedocs/includes/Core/Blocks.php
  - wedocs/includes/Settings/TemplateFields.php
  - wedocs/includes/functions.php
  - wedocs/includes/Services/Promotion.php
  - wedocs/includes/Admin/Promotion.php
  - wedocs/includes/Admin/Menu.php
  - wedocs/src/editor/ProPreviews.js
  - wedocs/src/blocks/AISummary
  - wedocs/src/blocks/ReadingProgress
  - wedocs/src/blocks/DocActions
  - wedocs/src/blocks/FontSizeSwitcher
  - wedocs/src/blocks/TableOfContents
  - wedocs/src/blocks/Contributors
  - wedocs/src/blocks/SocialShare
  - wedocs/src/blocks/Changelog
trade_off: "Owners see what the add-on would bring at the place where they would use it, at the cost of entries that open an offer."
risk: "A locked feature that reaches the site would show readers something that does not work."
last_verified: 2026-12-30
---

# Without the Pro add-on its features are named in the admin and never shown to readers

Status: Accepted

## Summary

The free plugin is complete for writing, showing and searching docs. Features of the Pro add-on appear in the admin with a badge and a picture. A click opens a window that says what it is. On the site there is no trace of them.

## Context

People ask where a feature is that they have read about. Naming it at its place answers that. The rule for the site is strict, because a reader is no customer.

## Rule

- **[Free]** The menu of WordPress has the entries Glossaries, Changelogs and Premium: `free:includes/Admin/Menu.php::add_admin_submenu()`. The first two open a page with an example. Permissions has such a page, too: `free:src/admin/shared/nav/index.ts::PRO_PREVIEWS`.
- **[Free] new look** The menu of the app names all four. Permissions is there for people who may change the settings.
- **[Free]** In the list of plugins weDocs has the links "Docs", "Upgrade to Pro", "Check Discount" and "Get Support". The two in the middle are gone while the add-on is active: `free:includes/Admin.php::plugin_instalation_page_link()`.
- **[Free]** The settings list panels with a badge and show a picture of them: `free:src/admin/features/settings/panels.ts::SETTINGS_PANELS`. A locked option cannot be changed and is never stored.
- **[Free]** Five looks of the docs home (Blueprint, Panel, Library, Tabs, Gallery) and three of the doc page (Blueprint, Panel, Banner) are shown with a badge: `free:includes/Settings/TemplateFields.php::template()`.
- **[Free]** In the docs screen a fourth level of articles and a second doc for vendors carry the badge.
- **[Free]** The blocks Reading Progress, AI Summary, Doc Actions and Font Size Switcher draw nothing on the site: `free:includes/Core/Blocks.php::gate_pro_blocks()`. Table of Contents, Contributors and Social Share draw nothing, too. In the editor they say that they need the add-on. The block Changelog is not there at all.
- **[Free]** An offer can show in the admin. It is read once a day from a file of weDevs, is shown to administrators only, and never again after it was closed: `free:includes/Services/Promotion.php::current()`. The filter `wedocs_show_promotional_notice` switches it off.
- **[Free]** The texts of the window come from the filter `wedocs_upgrade_popup_content`.
- **[Free]** When the add-on is on the site but keeps its features back, `free:includes/functions.php::wedocs_pro_lock()` says why. The filter `wedocs_pro_lock` fills it. Then weDocs behaves as without the add-on, and only administrators are told.
- **[Free]** With the add-on active none of these entries and pictures is there.

## Settings that change it

None. The rule holds on every site.

## Worked example

An administrator opens Settings, Templates and clicks the template "Gallery". A window opens with "Gallery is part of weDocs Pro". The stored template stays "Cards". A page that held the block Reading Progress from the time with the add-on shows nothing at its place, and no error.

## Edge cases

- A setting that only the add-on knows stays in the database when the add-on is switched off, and works again when it is back.
- A site with an add-on that is too old is a case of its own, see ADR 0005.
- An offer without a start date, or one that is over, does not show.

## Why

An owner should find out about a feature before looking for it in vain. Readers must never meet an offer, a badge or an empty frame. Keeping the stored values means that switching the add-on off for a day costs nothing.

## Consequences and risks

- The free plugin knows names and pictures of features that are not in it. They have to be changed when the add-on changes.
- The entries take room in the menu. An owner cannot hide them with a setting.

## Recommendations

None for 3.0.0.

## Known gaps

There is no setting to hide the locked entries.

## Rules for agents

- Do name only the public place where an add-on hooks in.
- Do make a block of the add-on draw nothing without it.
- Do refuse a locked value on the server, too.
- Do not show an offer to anybody but administrators.

## Related

ADR 0005, ADR 0008, ADR 0009, ADR 0019, ADR 0026, ADR 0031, ADR 0033, ADR 0050, ADR 0055; [docs home and templates](reference/docs-home-and-templates.md), [single doc page](reference/single-doc-page.md), [blocks, shortcodes and Elementor](reference/blocks-shortcodes-and-elementor.md), [hooks](reference/hooks.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
