---
id: wedocs-adr-0002
title: "A controller asks a service and a service asks a store and only a store touches the data"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: architecture
areas: [architecture, layers]
related: [wedocs-adr-0001, wedocs-adr-0003, wedocs-adr-0006, wedocs-adr-0018, wedocs-adr-0022, wedocs-adr-0026]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/REST
  - wedocs/includes/Services
  - wedocs/includes/Stores
  - wedocs/includes/Models
  - wedocs/includes/Contracts/DataStoreInterface.php
  - wedocs/tests/contracts/architecture.php
trade_off: "Each question has one answer in one place, at the cost of passing small requests through three classes."
risk: "A query outside of a store skips the rules on who may read a doc, or gives another number than the same question somewhere else."
last_verified: 2026-12-30
---

# A controller asks a service and a service asks a store and only a store touches the data

Status: Accepted

## Summary

The PHP code has layers. What talks to the browser asks a service, a service holds the rules, and a store reads and writes the database. A script checks this on every change.

## Context

In 2.6.6 routes, admin-ajax actions, widgets and templates each held their own queries and their own rules. The same question could get two answers. 3.0.0 gives every rule one home.

## Rule

- **[Free]** A controller holds the permission check, the validation and one call to a service. `free:includes/REST/RestController.php::RestController` is its base.
- **[Free]** A service holds the rules and the wording of errors. It works without a browser: it does not name a class of the REST, admin or frontend side.
- **[Free]** A store is the only code that uses `WP_Query`, terms, meta, options, transients or `$wpdb`.
- **[Free]** A store asks no permission. Its callers did. This is written down in `free:includes/Contracts/DataStoreInterface.php::DataStoreInterface`, and no store calls a capability function.
- **[Free]** A model holds an ID and named values and nothing else: `free:includes/Abstracts/BaseModel.php::get_prop()`. A model with only some values is a partial change, and the store writes only those.
- **[Free]** `free:tests/contracts/architecture.php` fails with a line per break. `DATA` is a data function outside of a store. `NEW` is a store, service or controller built with `new`. `LAYER` is a layer that names one it must not know. `HOOK` is a hook in a constructor. `UNPREFIXED` is a library name without the prefix of weDocs.
- **[Free]** What each layer may not name stands in the same file: models know neither stores nor services, stores know no services, services know nothing that talks to the browser, controllers know no stores.
- **[Free]** Classes that answer a request or draw something are held to the rules of a controller: the admin, admin-ajax, assets, frontend, shortcode, theme and Dokan classes. The template manager, the upgrader, the capabilities and the post types are held to the rules of a service. `::architecture_layer_of()` decides it.

## Settings that change it

None. The rule holds on every site.

## Worked example

One vote on a doc arrives through a REST route, another one from an Elementor widget through admin-ajax. A controller takes the first, `free:includes/Ajax.php::handle_helpful_vote()` the second. Both ask `free:includes/Services/Voting.php::allowed()` and then `::vote()`. The service checks the doc, the limit and the earlier vote, and the store adds one to the count. Both readers get the same rules.

## Edge cases

- Four exceptions are listed in the script, each with its reason: the list of templates names the classes that draw them, the docs home names the list of icons, the search draws the next cards of an Elementor grid, and the finished update steps read the options they were written for.
- Not judged at all: Elementor and its widgets, the classes in `includes/Core` and `includes/Settings`, the installer, the widget and the walker of WordPress, the global functions in `includes/functions.php`, files in `templates` and the `render.php` files of blocks.
- A setting may be read anywhere with `free:includes/functions.php::wedocs_get_general_settings()` or `::wedocs_get_option()`. The script does not count these as data access.
- Only two stores fill the whole interface for a model: `free:includes/Stores/DocStore.php::DocStore` and `free:includes/Stores/FaqStore.php::FaqStore`. The others have the few methods their service needs.

## Why

A rule about who may read a doc is worth nothing if one query forgets it. With one place for each rule a fix reaches every screen, block, widget and route. A script finds a break in a second, a reviewer may miss it.

## Consequences and risks

- A small feature can touch a controller, a service and a store. That is intended.
- A store method that is called without a check gives everything. The check belongs to the service or the controller that calls it.
- A list that has to be complete, for example everything below a doc, needs the query variable `wedocs_include_vendor_docs`. Without it the frontend leaves out docs for vendors.

## Recommendations

None for 3.0.0.

## Known gaps

Templates and block files are outside of the check, and some still read meta themselves, for example the vote counts in `free:templates/content-feedback.php`.

## Rules for agents

- Do put a new query into a store and the rule about it into a service.
- Do reuse the service that answers the question already, also from admin-ajax, a block or a widget.
- Do not call a store from a controller or from a class that draws.
- Do not add an exception to the script to get a change through. Move the code.

## Related

ADR 0001, ADR 0003, ADR 0006, ADR 0018, ADR 0022, ADR 0026. Reference pages: [data and stores](reference/data-and-stores.md), [REST and permissions](reference/rest-and-permissions.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
