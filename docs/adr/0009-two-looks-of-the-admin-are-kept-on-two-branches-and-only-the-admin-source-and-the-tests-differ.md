---
id: wedocs-adr-0009
title: "Two looks of the admin are kept on two branches and only the admin source and the tests differ"
status: "Accepted (open: one look is dropped before the release)"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: architecture
areas: [architecture, admin, look]
related: [wedocs-adr-0008, wedocs-adr-0010, wedocs-adr-0018]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/src/admin
  - wedocs/src/admin/app/AppShell.tsx
  - wedocs/src/admin/shared
  - wedocs/tests/js
  - wedocs/tests/e2e-playwright
trade_off: "The choice between two looks can be made with both in the hand, at the cost of bringing every change to both branches until then."
risk: "A change that reaches only one branch, or a difference outside of the admin source, turns the choice of a look into a choice of features."
last_verified: 2026-12-30
---

# Two looks of the admin are kept on two branches and only the admin source and the tests differ

Status: Accepted (open: one look is dropped before the release)

## Summary

The new admin exists in two looks. Both do the same with the same data. One has a menu of its own in a dark frame, the other one stands in the grey page of wp-admin beside the WordPress menu. One of them will be dropped before the release.

## Context

The admin of 2.6.6 stood beside the menu of WordPress. The rewrite brought a new frame. Whether owners prefer this or the look they know is a question of taste, so both were built to be compared.

## Rule

- **[Free]** Each look has a branch of its own. A branch is complete: it can be built and tested alone. There is no setting that switches between them.
- **[Free]** Only `src/admin` and `tests` differ. PHP, blocks, templates, the site and the build are the same files on both branches.
- **[Free]** Inside `src/admin` the stores, the filters, the hooks and the request layer are the same files. What differs is how screens are drawn.
- **[Free]** Both looks have the same routes, the same capabilities and the same REST calls.
- **[Free] new look** The app fills the window under the admin bar. It has its own menu in a dark frame, and `free:src/admin/app/useMenuMode.ts::useMenuMode()` hides the menu of WordPress. A switch brings that menu back, and the browser remembers the choice. On a phone the menu of the app is a sheet that a button opens.
- **[Free] new look** The docs and the FAQ open as a board: `free:src/admin/shared/components/ViewSwitch.tsx::useView()`. `#/docs/<id>` shows this doc alone on the screen, and the ID of a section opens the panel of the section.
- **[Free] new look** The entry Migration is in the menu only while there is something to bring over: `free:src/admin/shared/nav/index.ts::useNav()`. Otherwise Settings has a link to it.
- **[Free] new look** Messages appear at the top in the middle.
- **[Free] classic look** The app stands beside the menu of WordPress, which is the only menu. The entry of the open screen is marked there.
- **[Free] classic look** The docs open as cards and the FAQ as a list. `#/docs/<id>` is a page for this doc with a row for each section.
- **[Free] classic look** The entry Migration is always in the menu for who may migrate. Messages appear at the bottom right.

## Settings that change it

None. The look is a choice of the release, not of the site.

## Worked example

A bug lets a moved section jump back. The cause is in the docs store. The fix is made on the branch of the new look and is taken over to the classic branch without a change, because the store is the same file. A wrong gap between two cards is fixed on one branch only.

## Edge cases

- The two looks publish a slightly different set of names for add-ons. The new look has `HeaderMore`. The classic look has a style for header buttons, three more icons and one more part of the router. So an add-on is built for one look.
- Colours, corners and fonts come from one list of tokens in `free:src/admin/app/Providers.tsx::tokens`. The values differ, the names do not.
- Tests that press a button of one look differ too. Tests of PHP are the same.

## Why

A switch inside the plugin would mean two sets of screens in every release, for ever. Two branches keep the cost visible and let the loser disappear without a trace. The line at `src/admin` makes sure that readers of a site never notice which look was chosen.

## Consequences and risks

- Every change outside of the look has to be brought to both branches.
- After the choice, one branch is merged and the other one is closed. Records that say "new look" or "classic look" then need an update.

## Recommendations

Choose before the last test round, so that only one look has to be tested to the end.

## Known gaps

The decision is open. This record describes both looks as they are now.

## Rules for agents

- Do check on which branch you are before you change `src/admin`.
- Do bring a change in PHP, in the stores or in the site to both branches.
- Do compare the two branches after such a change: nothing outside of `src/admin` and `tests` may differ.
- Do not add a setting or a filter that switches the look.

## Related

ADR 0008, ADR 0010, ADR 0018. Reference pages: [the admin app](reference/admin-app.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
