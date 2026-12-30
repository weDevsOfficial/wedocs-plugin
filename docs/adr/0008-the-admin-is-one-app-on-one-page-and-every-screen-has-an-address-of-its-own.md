---
id: wedocs-adr-0008
title: "The admin is one app on one page and every screen has an address of its own"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: architecture
areas: [architecture, admin]
related: [wedocs-adr-0003, wedocs-adr-0007, wedocs-adr-0009, wedocs-adr-0010, wedocs-adr-0011, wedocs-adr-0026, wedocs-adr-0052]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/src/admin
  - wedocs/includes/Admin/App.php
  - wedocs/includes/Admin/Menu.php
  - wedocs/includes/Admin/Admin.php
  - wedocs/src/admin/app/router.tsx
trade_off: "Moving between screens is fast and keeps unsaved text safe, at the cost of one page that needs JavaScript."
risk: "A screen without a route shows Page not found, and a check that is only in the app leaves the data open."
last_verified: 2026-12-30
---

# The admin is one app on one page and every screen has an address of its own

Status: Accepted

## Summary

All screens of weDocs in wp-admin are one React app on one page. The part of the address after `#` says which screen is open, so a screen can be linked, reloaded and reached with the Back button.

## Context

2.6.6 had one app for the docs, a second one for the FAQ on its own page, and pages in PHP. Menus and styles differed between them. 3.0.0 has one app for everything.

## Rule

- **[Free]** The page is `admin.php?page=wedocs`. PHP prints an empty element and the start data: `free:includes/Admin/App.php::render()` and `::boot_data()`. The app loads only on this page.
- **[Free]** `free:src/admin/app/router.tsx::baseRoutes()` holds the screens. After the `#` stands `/docs`, `/docs/:id`, `/trash`, `/dashboard`, `/settings` with one address for each panel, `/faq`, `/faq/question/:id` or `/migrate`.
- **[Free]** `#/` opens the docs, or the first screen of the menu for somebody who may not list docs: `::HomePage()`.
- **[Free]** Each route has a list of capabilities. Without them the user reads "You do not have access to this page": `free:src/admin/shared/components/CapabilityGate.tsx::CapabilityGate()`.
- **[Free]** The gate only decides what is shown. The REST route checks again.
- **[Free]** Every screen is a file of its own that loads when it is opened, inside an error boundary. A screen that fails shows a message with a Reload button, and the menu stays.
- **[Free]** The menu of WordPress has its entries in the order of the app: Dashboard, Docs, Tags, FAQ, Migration, Settings. Tags is a screen of WordPress and stands only there. The filter `wedocs_submenu` can change the list: `free:includes/Admin/Menu.php::add_admin_submenu()`.
- **[Free] new look** The name of the site at the top of the menu opens two links: "View docs", in a new tab, and "Back to WordPress": `free:src/admin/app/SiteSwitcher.tsx::SiteSwitcher()`.
- **[Free]** The page itself needs the capability of `free:includes/functions.php::wedocs_get_publish_cap()`, which is `manage_categories` unless a site changes it.
- **[Free]** Addresses of docs from before 3.0.0, `#/section/<id>` and `#/manager/<id>`, lead to `#/docs/<id>`. The old FAQ page leads to `#/faq`: `free:includes/Admin/App.php::redirect_old_page()`.
- **[Free]** While the add-on is absent, its screens are there as previews. See ADR 0052.

## Settings that change it

None in weDocs. Which entries a user sees follows from the capabilities, see ADR 0026.

## Worked example

An editor gets a link that ends with `admin.php?page=wedocs#/docs/42`. The page opens the docs screen with doc 42. The menu has no entry for the settings, because an editor may not manage them. The editor types their address by hand and reads that there is no access. The Back button leads to doc 42 again.

## Edge cases

- On the screen for tags the menu of weDocs stays marked: `free:includes/Admin/Admin.php::fix_tag_menu()`.
- The list of docs of WordPress still exists. After trashing a doc in it the user is sent to the app: `free:includes/Admin.php::trashed_docs_redirect()`.
- After activation the first visit to wp-admin leads to the app once, but not a request to admin-ajax.
- An address of a settings panel that no longer exists shows "Page not found". Old names of panels have no redirect.
- When the built files are missing, the page says so and asks to install weDocs again.

## Why

One app means one way to load, to save and to show an error. An address for each screen makes it possible to send somebody to the right place. The hash needs no rule on the server, so it works on every host.

## Consequences and risks

- The page removes the notices of WordPress and of other plugins, because they would lie behind the app. What the owner has to know must be shown by the app itself.
- Unsaved settings stay while other screens are open. Leaving the page asks first.

## Recommendations

None for 3.0.0.

## Known gaps

Without JavaScript the page is empty.

## Rules for agents

- Do add a screen as a folder in `src/admin/features` with a default export and one entry in the route table.
- Do give every route its capabilities, and check them again in the REST controller.
- Do keep old addresses of docs working.
- Do not add an admin page in PHP, and do not print a notice for the page of weDocs with `admin_notices`.

## Related

ADR 0003, ADR 0007, ADR 0009, ADR 0010, ADR 0011, ADR 0026, ADR 0052. Reference pages: [the admin app](reference/admin-app.md), [every REST route](reference/rest-routes.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
