---
id: wedocs-adr-0010
title: "The admin is built from one shared kit and an add-on uses that kit from the running app"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: architecture
areas: [architecture, admin, add-on]
related: [wedocs-adr-0007, wedocs-adr-0008, wedocs-adr-0009, wedocs-adr-0011, wedocs-adr-0019]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/src/admin/shared
  - wedocs/src/admin/shared/runtime
  - wedocs/src/admin/shared/filters/index.ts
  - wedocs/src/admin/index.tsx
  - wedocs/src/admin/stores
  - wedocs/tests/js/runtime.test.ts
  - wedocs/tests/js/source-rules.test.ts
trade_off: "An add-on gets screens that look and behave like those of weDocs without shipping a copy, at the cost of a list of names that may never shrink."
risk: "A second copy of the router, the stores or the toaster in an add-on fails without an error, and a renamed key breaks installed add-ons."
last_verified: 2026-12-30
---

# The admin is built from one shared kit and an add-on uses that kit from the running app

Status: Accepted

## Summary

Every screen of the admin is made of the same buttons, dialogs, lists and messages. weDocs puts this kit and its helpers on the page as `window.wedocs`. An add-on builds its screens with them, and they run inside the app of weDocs.

## Context

In 2.6.6 each screen had its own parts, and an add-on brought its own copy of the libraries. Two copies of a router or of a store do not know each other.

## Rule

- **[Free]** Buttons, fields, dialogs and tables come from the design system package of weDevs. What weDocs adds to it is in `src/admin/shared`.
- **[Free]** `free:src/admin/shared/runtime/expose.ts::exposeRuntime()` puts seven groups on `window.wedocs`: `ui`, `components`, `filters`, `hooks`, `icons`, `router` and `utils`.
- **[Free]** These names are a promise. A name can be added, never renamed or removed. `free:tests/js/runtime.test.ts` pins the list.
- **[Free]** The runtime is there as soon as the script of the app has run. The app itself starts when the page is loaded: `free:src/admin/index.tsx::mount()`. So a script that depends on the handle `wedocs-app` can register its filters in between.
- **[Free]** The app asks its filters when it builds its routes, menus and panels. Their names stand in `free:src/admin/shared/filters/index.ts::FILTERS` and nowhere else.
- **[Free]** The filters are: `wedocs.routes`, `wedocs.nav.groups`, `wedocs.settings.panels`, `wedocs.settings.panel_after`, `wedocs.settings.panel_preview`, `wedocs.settings.shortcodes`, `wedocs.docs.row_actions`, `wedocs.docs.tree_badges` and `wedocs.dashboard.sections`.
- **[Free]** A route of an add-on gets the same capability gate, error boundary and loading state as a route of weDocs: `free:src/admin/app/router.tsx::wrap()`.
- **[Free]** Data is kept in stores, one for each area, in `src/admin/stores`. Only `free:src/admin/shared/utils/request.ts::request()` talks to the server. A screen never does.
- **[Free]** A request ends after 30 seconds. A read is tried again up to two times when the server answers with a 5xx status. A write is never sent twice.
- **[Free]** The shared parts and the stores know no screen, and a screen knows no other screen. `free:tests/js/source-rules.test.ts` checks this, with three exceptions around the previews of the add-on.

## Settings that change it

None. The rule holds on every site.

## Worked example

An add-on wants a screen "Reports". Its script depends on `wedocs-app`. It adds an entry to `wedocs.nav.groups` with a path and a capability, and a route with the same path to `wedocs.routes`. The screen uses `window.wedocs.components.PageHeader` and `window.wedocs.utils.request`. On the page it stands in the menu, loads when it is opened and shows errors like every other screen.

## Edge cases

- A menu entry without `id`, `label` or `path` is dropped: `free:src/admin/shared/nav/index.ts::visibleGroups()`.
- A filter that is added after the page has loaded comes too late for the routes, because the router is built once.
- weDocs leaves its previews out while the Pro add-on runs, so the add-on can use the same paths.
- The two looks of the admin publish slightly different names, see ADR 0009.

## Why

React, the router and the stores work only when all parts of a page share one instance. Publishing one instance is the simplest way to share it, and it keeps the files of an add-on small.

## Consequences and risks

- A new version of the design system can change how an add-on looks. Both plugins have to be looked at after such an update.
- A capability in a route or menu entry only hides. The REST route of the add-on must check it again.

## Recommendations

None for 3.0.0.

## Known gaps

The list of design system parts in `window.wedocs.ui` is only tested with five samples. No test of weDocs fails when another part is removed.

## Rules for agents

- Do look in `src/admin/shared` before you build a new part.
- Do add a filter name to `FILTERS` first and then use it.
- Do put a request into a store.
- Do not call `fetch` or `apiFetch` in a component.
- Do not rename or remove a key of `window.wedocs`.

## Related

ADR 0007, ADR 0008, ADR 0009, ADR 0011, ADR 0019. Reference pages: [the admin app](reference/admin-app.md), [every hook](reference/hooks.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
