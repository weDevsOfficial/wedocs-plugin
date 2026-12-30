---
id: wedocs-ref-admin-app
title: "The admin app"
status: Accepted
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
areas: [admin, architecture]
last_verified: 2026-12-30
---

# The admin app

How the screens in wp-admin are built. The rules are in ADR 0008, ADR 0009, ADR 0010 and ADR 0011.

## 1 Purpose and ownership

One React app holds every screen of weDocs in wp-admin. Its source is `src/admin`. PHP only prints the page and the start data. The app owns drawing and moving between screens. The server owns every rule.

## 2 Entry points

| What | Where |
|---|---|
| Page and start data | `free:includes/Admin/App.php::render()`, `::enqueue()`, `::boot_data()` |
| Menu of WordPress | `free:includes/Admin/Menu.php::add_admin_menu()`, `::add_admin_submenu()` |
| Start of the script | `free:src/admin/index.tsx::mount()` |
| Route table | `free:src/admin/app/router.tsx::baseRoutes()` |

### The routes

What stands after `admin.php?page=wedocs#`:

| Address | Screen | Capability in the app |
|---|---|---|
| `/` | The docs, or the first entry of the menu | none |
| `/docs`, `/docs/:id` | Docs, sections and articles | `wedocs_manage_docs` |
| `/trash` | Trash | `wedocs_edit_docs` |
| `/dashboard` | Numbers | `wedocs_view_dashboard` |
| `/settings` and one address for each panel | Settings | `wedocs_manage_settings` |
| `/faq`, `/faq/question/:id` | Questions | `wedocs_edit_docs` |
| `/migrate` | Moving from another plugin | `wedocs_manage_migration` |
| `/changelogs`, `/glossaries`, `/premium` | Previews and offer, only while the Pro add-on is absent | `wedocs_manage_docs` |
| `/permissions` | Preview, only while the Pro add-on is absent | `wedocs_manage_settings` |

These capabilities exist only in the app. PHP works them out from the real ones: `free:includes/Admin/App.php::app_capabilities()`.

| In the app | True for |
|---|---|
| `wedocs_manage_docs` | Who may open the list of docs |
| `wedocs_create_docs` | Who may start a new doc |
| `wedocs_edit_docs` | `edit_docs` |
| `wedocs_publish_docs` | The capability to publish docs |
| `wedocs_view_dashboard` | `edit_docs` or `manage_categories` |
| `wedocs_manage_settings` | Who may manage the settings |
| `wedocs_administer` | `manage_options` |
| `wedocs_manage_migration` | `manage_options`, unless a filter says otherwise |

## 3 Key files

| Folder | What it holds |
|---|---|
| `src/admin/app` | Frame, providers, routes, error boundary, loading line |
| `src/admin/features` | One folder for each screen. It exports the screen |
| `src/admin/stores` | One store for each area: `wedocs/docs`, `wedocs/faq`, `wedocs/settings`, `wedocs/trash`, `wedocs/analytics`, `wedocs/migration`, `wedocs/notices` and `wedocs/me` |
| `src/admin/shared/components` | Parts every screen uses |
| `src/admin/shared/board` | Columns, cards and dragging |
| `src/admin/shared/utils` | Requests, the queue of changes, dates, numbers |
| `src/admin/shared/runtime` | What is published as `window.wedocs` |

## 4 Flow

1. WordPress prints the vendor file, the start data and `app.js`.
2. The app sets up its requests and publishes `window.wedocs`.
3. Scripts of an add-on run and register filters.
4. The page is loaded. The app builds its routes with these filters and draws the frame.
5. The open address loads the file of its screen. A grey outline shows meanwhile.
6. The screen asks its store, and the store asks the server.

### Changes that show at once

A moved doc or question shows in its new place before the server has answered. `free:src/admin/shared/utils/writes.ts::createWrites()` sends such changes one after the other. When one is refused, the store loads the state of the server again.

### Lists

A store loads a whole list in steps of 50, and the screen shows 20 on a page: `free:src/admin/shared/components/Pager.tsx::usePages()`. So a search looks through all of it.

## 5 Hooks

The filters of the app are in `free:src/admin/shared/filters/index.ts::FILTERS`. In PHP there are `wedocs_submenu`, `wedocs_replaced_admin_pages`, `wedocs_menu_position`, `wedocs_settings_management_capabilities`, `wedocs_migration_management_capabilities` and the action `wedocs_load_faq_page`. All are in [every hook](hooks.md).

## 6 Data

The browser remembers a few choices of the user, and nothing breaks without them: the view of a screen, the days of the dashboard, the size of a panel, the set of icons used last, the menu beside the app and whether the news were seen. Everything else is on the server.

## 7 REST

The app calls only `wedocs/v1`, and `wp/v2` for pages, docs and terms to choose from: `free:src/admin/stores/settings/index.ts::requestPosts`. See [every REST route](rest-routes.md).

## 8 Permissions

A route without its capability shows a sentence and no data. This is for the eye. The route on the server checks again, see [REST and permissions](rest-and-permissions.md).

## 9 Differences between the two admin looks

| Topic | New look | Classic look |
|---|---|---|
| Menu | Own menu in a dark frame, with a switch to the menu of WordPress | Only the menu of WordPress |
| Docs open as | Board | Cards |
| FAQ opens as | Board | List |
| `/docs/:id` for a doc | The same screen with this doc alone | A page for this doc with a row for each section |
| `/docs/:id` for a section | Opens the panel of the section | The page of its doc with this section open, or its panel when it came from the list |
| Settings menu | Layout and styles after the general group | Layout and styles last, and the first group has a heading |
| Entry Migration | Only while there is something to bring over | Always |
| Messages | Top, in the middle | Bottom right |
| Names for add-ons | One more component | One more style, three more icons, one more part of the router |

Stores, filters, requests and routes are the same files or the same tables on both branches.

## 10 Dependencies

- React, the data package, the request package and the texts package come from WordPress and are not bundled.
- The design system of weDevs, the router, the icons, dragging and the text editor for answers are bundled.
- The text editor loads only with the FAQ screen, the charts only with the dashboard.

## 11 Extension points

ADR 0010 lists them. A screen of an add-on is a route like any other.

### How to add a screen

1. Make a folder in `src/admin/features` with a default export.
2. Load it in `src/admin/app/router.tsx` and add one entry with path, element and capabilities.
3. Add an entry to the menu in `src/admin/shared/nav/index.ts`, and one in `includes/Admin/Menu.php`.
4. Put its data into a store.
5. Add its route in PHP with a permission check.

## Known gaps

- The page is empty without JavaScript.
- Notices of WordPress and of other plugins do not show on this page.
- A panel of the settings needs an entry in the list of the app as well as its description in PHP, see ADR 0011.

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
