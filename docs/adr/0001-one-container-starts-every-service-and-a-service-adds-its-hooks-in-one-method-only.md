---
id: wedocs-adr-0001
title: "One container starts every service and a service adds its hooks in one method only"
status: "Accepted"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: architecture
areas: [architecture, bootstrap]
related: [wedocs-adr-0002, wedocs-adr-0004, wedocs-adr-0005, wedocs-adr-0007, wedocs-adr-0019]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/wedocs.php
  - wedocs/includes/Core/Plugin.php
  - wedocs/includes/Core/LegacyServices.php
  - wedocs/includes/DependencyManagement
  - wedocs/includes/Framework/Contracts/Hookable.php
  - wedocs/lib/packages
trade_off: "Every object has one place where it is built and one moment when it starts, at the cost of a provider entry for each new class."
risk: "A class that adds hooks in its constructor or is built twice answers the same event twice, and a service outside a provider cannot be reached by others."
last_verified: 2026-12-30
---

# One container starts every service and a service adds its hooks in one method only

Status: Accepted

## Summary

weDocs is made of small services. A container builds each of them once, and one boot step lets each service attach itself to WordPress. Old names such as `wedocs()->api` still work.

## Context

In 2.6.6 the main class built every other class by hand, and each class added its hooks while it was built. So nothing could be built for a test, or built later, without starting it. 3.0.0 separates building from starting.

## Rule

- **[Free]** `free:wedocs.php::wedocs_get_container()` builds one container on the first call and returns the same one afterwards.
- **[Free]** It adds five service providers in this order: core, stores, REST, frontend, admin. Each one binds all its classes at once with `free:includes/DependencyManagement/BaseServiceProvider.php::register()`.
- **[Free]** Every class is shared: a second request for it gives the same object. `::share_with_implements_tags()` also tags it with each interface it implements, so all services of one kind can be fetched by the interface.
- **[Free]** A service adds its actions, filters and shortcodes in `register_hooks()` of `free:includes/Framework/Contracts/Hookable.php::Hookable`, never in its constructor. A hook that depends on the page is added later, inside a callback of such a hook, as in `free:includes/Frontend/PageFrame.php::start()`.
- **[Free]** `free:includes/Core/Plugin.php::boot()` runs on `plugins_loaded` at priority 10. It calls `register_hooks()` on every service with the tag `Hookable` and then fires `wedocs_loaded`. A second call returns at once.
- **[Free]** The services that have to wait for the theme are bound without the tag, with `free:includes/DependencyManagement/BaseServiceProvider.php::share_for_later()`. `free:includes/Core/LegacyServices.php::init_classes()` starts them on `after_setup_theme`, in a fixed order.
- **[Free]** Some of them start only where they are needed: the admin classes in wp-admin, the frontend classes everywhere else, the class for admin-ajax in such a request, Elementor after `elementor/loaded`, the vendor dashboard when Dokan runs.
- **[Free]** The old names stay: `free:wedocs.php::__get()` asks `free:includes/Core/LegacyServices.php::get()` first, so `wedocs()->api` is the same object the container holds.
- **[Free]** The container is a copy of a library under the namespace of weDocs, in `lib/packages`. Code of weDocs names only this copy. `free:tests/contracts/architecture.php` reports `UNPREFIXED` for any other name.

## Settings that change it

None. The rule holds on every site.

## Worked example

A new service sends a reminder once a day. It gets a class with `register_hooks()`, one entry in the list of a provider and one line in that provider's `register()` with the services it needs. On the next request `boot()` finds it by its tag and calls `register_hooks()` once. Nothing else has to know it.

## Edge cases

- Constants, the filter `wedocs_theme_dir_path`, the activation hook and Action Scheduler are set up while `wedocs.php` loads, because they cannot wait for `plugins_loaded`.
- `wedocs()->admin` exists only in wp-admin, `wedocs()->frontend` only outside of it and `wedocs()->ajax` only in an admin-ajax request. None of the old names exists before `after_setup_theme`.
- Calling `free:wedocs.php::init_classes()` a second time builds no new objects and adds no second hook.
- A few classes are not services and are built with `new`: templates of the docs, steps of an update, Elementor widgets, support for single themes and the installer.

## Why

One place that builds objects makes it visible what a class needs. One place that starts them makes the order of the hooks a decision and not an accident of loading. The copied library keeps weDocs safe from another plugin that ships a different version of the same library under its real name.

## Consequences and risks

- The order in the core provider is the order of the hooks. Sorting that list changes behaviour.
- `remove_action()` needs the object that added the hook. It comes from `wedocs_get_container()->get()`.
- All REST controllers of weDocs have to be in the REST provider: the manager asks the container for all of them at once.

## Recommendations

None for 3.0.0.

## Known gaps

The rule against hooks in a constructor is checked by a script only for the folders it judges. Elementor widgets, the classes in `includes/Core` and the global functions are not judged.

## Rules for agents

- Do bind a new class in the provider of its area and give it its services as constructor arguments.
- Do run `php tests/contracts/architecture.php` before you commit a change in `includes/`.
- Do not call `add_action()`, `add_filter()` or `add_shortcode()` in a constructor.
- Do not build a class of `Stores`, `Services` or `REST` with `new`.
- Do not sort the class list of the core provider, and do not edit files in `lib/packages` by hand.

## Related

ADR 0002, ADR 0004, ADR 0005, ADR 0007, ADR 0019. Reference pages: [bootstrap and container](reference/bootstrap-and-container.md), [the whole system](reference/overview.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
