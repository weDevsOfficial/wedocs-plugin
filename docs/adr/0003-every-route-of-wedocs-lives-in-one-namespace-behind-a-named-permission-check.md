---
id: wedocs-adr-0003
title: "Every route of weDocs lives in one namespace behind a named permission check"
status: "Accepted"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: architecture
areas: [architecture, rest]
related: [wedocs-adr-0002, wedocs-adr-0007, wedocs-adr-0018, wedocs-adr-0019, wedocs-adr-0020, wedocs-adr-0022, wedocs-adr-0026]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/REST
  - wedocs/includes/API
  - wedocs/includes/API.php
  - wedocs/includes/Ajax.php
  - wedocs/tests/test-security-route-registry.php
trade_off: "Clients get one clean address space with the same errors everywhere, at the cost that the old addresses are gone."
risk: "A route without a real check opens data to visitors, and a client that still calls an old address gets a 404."
last_verified: 2026-12-30
---

# Every route of weDocs lives in one namespace behind a named permission check

Status: Accepted

## Summary

All REST routes of weDocs start with `wedocs/v1`. Each has a method of its own that says who may call it. The scripts of the doc page, the blocks and the Elementor widgets still use admin-ajax, with the same rules behind it.

## Context

Until 2.6.6 weDocs put its routes under `wp/v2/docs/`, between the routes WordPress has for docs, and some data went through admin-ajax. The rewrite of the admin was the moment to give them one place.

## Rule

- **[Free]** The namespace is fixed in `free:includes/REST/RestController.php::$namespace`. Every controller extends this class.
- **[Free]** `free:includes/REST/Manager.php::register_routes()` registers all controllers on `rest_api_init`. The filter `wedocs_rest_controllers` can add one. Anything that is not a `RestRoute` is passed over.
- **[Free]** Every route has a `permission_callback` that is a method with a name. `free:tests/test-security-route-registry.php::OPEN_WRITES` and `::OPEN_READS` list the routes that people without the right to edit docs may use. A route that is not listed and lets them in fails the test.
- **[Free]** `free:includes/REST/RestController.php::permission_cap()` answers a refusal: status 401 for a visitor and 403 for a user, code `wedocs_permission_failure`.
- **[Free]** An argument is described by a JSON schema, and WordPress answers 400 when a value does not fit. IDs must be whole numbers from 1: `::id_arg()` and `::ids_arg()`.
- **[Free]** A list takes `page` and `per_page` (default 20, at most 100) and answers with `X-WP-Total` and `X-WP-TotalPages`: `::get_collection_params()` and `::paginated()`. The search has a default of 10: `free:includes/REST/SearchController.php::get_collection_params()`.
- **[Free]** Other states have fixed numbers: 404 for an ID that is no doc, 409 when the state on the server is another one, 429 when a limit is reached, 503 when somebody else is saving, 500 when something could not be stored, 501 when the site lacks what the request needs, for example Trash.
- **[Free]** One route stays under `wp/v2/docs`: DELETE of a doc, in `free:includes/API/API.php::delete_item()`. The block editor calls it for "Move to trash".
- **[Free]** The routes WordPress itself has for docs did not move.
- **[Free]** admin-ajax is kept for scripts that call it: the doc page, blocks, Elementor widgets and the notice of an offer. Each action checks a nonce and then asks the service that a route uses: `free:includes/Ajax.php::register_hooks()`.

## Settings that change it

None. The rule holds on every site.

## Worked example

An author without `edit_docs` calls `GET /wedocs/v1/settings`. The check is `free:includes/REST/SettingsController.php::get_item_permissions_check()`. The author may not manage settings, so the answer has the status 403 and no value. A visitor gets 401 for the same call.

## Edge cases

- WordPress also asks a permission check after a read, to fill the `Allow` header. Then no values were sent, so a check must work with an empty request.
- A negative ID reaches the route on purpose, so that the answer is a 400 that names the argument.
- `POST` for a doc is limited to its fields. Unknown keys in `meta` are refused.
- What a visitor may send: a vote, a mail about a doc, the count of a search or of a view, and the wish for a summary. Each has a limit per address, and all but the count of a search check the doc.

## Why

One namespace makes it possible to ask WordPress for all routes of weDocs and test each of them. A named method can be read, reused and tested. Keeping admin-ajax for the old scripts means that saved blocks and widgets go on working.

## Consequences and risks

- Code outside of weDocs that called a route under `wp/v2/docs/` has to move. The table of old and new addresses is in `REST-API.md` in the plugin folder.
- Two ways lead to one action. They stay equal only as long as both ask the same service.

## Recommendations

None for 3.0.0.

## Known gaps

The answer to a reached limit holds the seconds to wait as `retry_after` in its data. There is no `Retry-After` header.

## Rules for agents

- Do extend `RestController`, write a permission method and add the controller to the REST provider.
- Do leave out `sanitize_callback` for a typed argument: it switches off the check against the schema.
- Do add a new open route to the list in the route test, with a limit and a check of the doc.
- Do not use `__return_true`, and do not add a new admin-ajax action.

## Related

ADR 0002, ADR 0007, ADR 0018, ADR 0019, ADR 0020, ADR 0022, ADR 0026. Reference pages: [REST and permissions](reference/rest-and-permissions.md), [every REST route](reference/rest-routes.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
