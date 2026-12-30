---
id: wedocs-adr-0011
title: "A setting is described once in PHP and the screen draws itself from that"
status: "Accepted"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: architecture
areas: [architecture, settings]
related: [wedocs-adr-0003, wedocs-adr-0006, wedocs-adr-0008, wedocs-adr-0019, wedocs-adr-0020, wedocs-adr-0026, wedocs-adr-0051]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Settings
  - wedocs/includes/Services/Settings.php
  - wedocs/includes/Stores/SettingsStore.php
  - wedocs/includes/REST/SettingsController.php
  - wedocs/src/admin/features/settings
  - wedocs/src/admin/stores/settings/index.ts
trade_off: "A new setting is a few lines in one place, at the cost that a field can only look like one of the kinds the app knows."
risk: "A field that is read in the code but not described cannot be saved, and one with a wrong default changes every site that never saved."
last_verified: 2026-12-30
---

# A setting is described once in PHP and the screen draws itself from that

Status: Accepted

## Summary

Each setting is written down once, in PHP: its name, its kind, its default and what it may hold. The server checks requests with this description, and the settings screen draws itself from it.

## Context

In 2.6.6 the screens held the fields and their defaults, and the server saved the groups it was sent. A field had to be known in several places.

## Rule

- **[Free]** `free:includes/Settings/SettingsFields.php::groups()` gives all groups: `general`, `templates` and `ai`. A group is one panel of the screen. The fields of the templates come from `free:includes/Settings/TemplateFields.php::all()`.
- **[Free]** The key of a field is its place in the option `wedocs_settings`, with dots, for example `general.print`.
- **[Free]** A field has a `type`, a `label`, a `schema` and a `default`. The default is what a site has that never saved this field.
- **[Free]** The filter `wedocs_settings_groups` lets an add-on add groups, fields and choices. Only a described field can be read or saved through the route.
- **[Free]** `free:includes/Services/Settings.php::get()` answers with the panels, the values and, for secrets, only whether one is set. A stored value that does not fit its schema counts as not saved: `::shown_value()`.
- **[Free]** A save names only what changed. `free:includes/Services/Settings.php::save()` leaves everything else in the option as it is.
- **[Free]** Every value is held against its schema and then cleaned by the `sanitize` callback of the field, or as plain text. A refused value answers 400 with the name of the field.
- **[Free]** The field "Search settings" beside the panels finds panels and settings by name, description and choice, 12 at most, and a click leads to the place: `free:src/admin/features/settings/SettingsSearch.tsx::findSettings()`.
- **[Free]** `show_if` says when a field is shown, `choices_if` when a choice is shown. Both only hide. The value stays stored.
- **[Free]** `needs` says what is missing before a switch can be on. Until then it shows its default, and `on` is refused.
- **[Free]** Two saves at once wait for each other with a lock of the database for up to 5 seconds: `free:includes/Stores/SettingsStore.php::one_at_a_time()`. A longer wait answers 503.
- **[Free]** Who may manage settings is decided by `free:includes/Services/Settings.php::current_user_can_manage()`: administrators, and whom the filter `wedocs_current_user_can_manage_settings` lets in. The groups in `::ADMIN_GROUPS` stay with administrators, even then. Others do not get their values either.

## Settings that change it

None. This record is about how settings work. All of them are in the list of every setting.

## Worked example

A new site opens Templates. The server says that `templates.home` has the type `template`, the default `cards` and four choices. The administrator picks Help desk. The field `templates.trending` appears, because its `show_if` names `help-desk`. The administrator turns it on and saves. The request holds two values. The option gets a group `templates` with two keys, and `general` is not touched.

## Edge cases

- Values changed on the screen stay while the user opens another panel, and a dot marks the panel. Each panel has its own Save.
- A choice made back to the stored value is no change.
- A secret that is sent empty stays as it is. Only an explicit null removes it.
- With the first key of an AI provider its shown model is stored too, because the AI does not work without one.
- A database without such locks: then the last save wins.
- Values that cost a query, such as the advice for a theme or the address of a preview, are callbacks. They run only when the screen asks.

## Why

One description cannot disagree with itself. It is at the same time the check of the request, the text of the screen and the list for this documentation. Saving only what changed keeps two people from undoing each other.

## Consequences and risks

- The fields are read on every REST request, because the route registers their schema. A description must be cheap.
- A field of a new kind needs a control in the app before it can be used.

## Recommendations

None for 3.0.0.

## Known gaps

The app has the names and the order of its panels in a list of its own, `free:src/admin/features/settings/panels.ts::SETTINGS_PANELS`. A group that is only added in PHP gets no entry in the menu of the settings until a script adds one with `wedocs.settings.panels`.

## Rules for agents

- Do add a setting to the description, with a default that keeps the behaviour of a site that never saved.
- Do read it with the same default where it is used.
- Do make a value that depends on the theme or the database a callback.
- Do not write to `wedocs_settings` with `update_option()` outside of the store.
- Do not put a rule only into `show_if`. The server must refuse what is not allowed.

## Related

ADR 0003, ADR 0006, ADR 0008, ADR 0019, ADR 0020, ADR 0026, ADR 0051. Reference pages: [every setting](reference/settings.md), [data and stores](reference/data-and-stores.md), [the admin app](reference/admin-app.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
