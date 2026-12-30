---
id: wedocs-adr-0004
title: "weDocs does not load below its lowest PHP and WordPress versions and switches itself off"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: architecture
areas: [architecture, guards]
related: [wedocs-adr-0001, wedocs-adr-0005, wedocs-adr-0006, wedocs-adr-0017]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/wedocs.php
  - wedocs/tests/test-boot-guards.php
  - wedocs/tests/support/guard-runner.php
trade_off: "A site that is too old keeps working without weDocs, at the cost that its docs are not reachable until it is updated."
risk: "Newer PHP syntax in the main file, or a check after the first require, turns an old site into a white page."
last_verified: 2026-12-30
---

# weDocs does not load below its lowest PHP and WordPress versions and switches itself off

Status: Accepted

## Summary

weDocs 3.0.0 needs PHP 8.0 and WordPress 6.6. On an older site it loads nothing, tells an administrator why and switches itself off. The rest of the site keeps working.

## Context

2.6.6 needed PHP 7.4. WordPress does not offer an update a site cannot run, but a plugin can still land on an older server: a folder copied by hand, or a host that moves the site.

## Rule

- **[Free]** The limits are two constants in the main file: `free:wedocs.php::wedocs_check_environment()` compares with `WEDOCS_MIN_PHP` (`8.0`) and `WEDOCS_MIN_WP` (`6.6`).
- **[Free]** The check runs before anything else is loaded. When it fails, the file returns: no post type, no routes, no menu, no class with the name `WeDocs`.
- **[Free]** A notice in wp-admin says which version is missing. PHP is named first when both are too old. Only a user with `activate_plugins` sees it.
- **[Free]** On `admin_init` weDocs is switched off, but only when a user with `activate_plugins` is there and the request is not admin-ajax. So the notice is seen before the plugin is off.
- **[Free]** A second check looks for `vendor/autoload.php` and the container in `lib/packages`. When one is missing, weDocs does not load and a notice says that files are missing. Here weDocs stays switched on.
- **[Free]** The main file must be readable for older PHP. Newer syntax belongs to every other file.
- **[Free]** The class `WeDocs` and the function `wedocs()` are declared inside a condition, so that they do not exist after a stopped load.

## Settings that change it

None. The rule holds on every site.

## Worked example

A host moves a site back to PHP 7.4. A visitor opens the site: weDocs returns early and the page appears without docs. The administrator opens wp-admin and reads: "weDocs needs PHP 8.0 or newer, and this site runs PHP 7.4". On the same request weDocs is switched off. After the update of PHP the administrator activates weDocs again, and all docs are there.

## Edge cases

- While weDocs is off, addresses of docs answer 404, because the post type does not exist. The docs are still in the database.
- WordPress 6.6 has no function to register a block template of a plugin. weDocs runs there and draws the doc page in PHP. See ADR 0034.
- A visitor or an editor never triggers the switch-off.

## Why

A plugin that fails with a fatal error takes the whole site with it. PHP declares the classes of a file while it reads it, so other code would take weDocs for running if the class existed after a stopped load. The conditions around the class prevent this.

## Consequences and risks

- The limits are written in the header of the plugin, in the constants and in `readme.txt`. `free:tests/test-boot-guards.php::test_the_floor_is_the_same_everywhere_it_is_written()` fails when they differ.
- The code checker and the build use PHP 8.0 too.

## Recommendations

None for 3.0.0.

## Known gaps

The case of an old PHP needs an old PHP to be tested. It is a separate call of `free:tests/support/guard-runner.php` and not part of the normal test run.

## Rules for agents

- Do keep `wedocs.php` free of typed properties, union types, `match` and enums.
- Do change the lowest versions in all three places at once.
- Do not load or call anything of weDocs above the check.
- Do not translate a text while the file loads. Build it inside the callback of the notice.

## Related

ADR 0001, ADR 0005, ADR 0006, ADR 0017. Reference pages: [upgrades and guards](reference/upgrades-and-guards.md), [bootstrap and container](reference/bootstrap-and-container.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
