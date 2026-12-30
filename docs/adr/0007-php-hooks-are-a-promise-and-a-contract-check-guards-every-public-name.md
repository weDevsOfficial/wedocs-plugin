---
id: wedocs-adr-0007
title: "PHP hooks are a promise and a contract check guards every public name"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: architecture
areas: [architecture, compatibility]
related: [wedocs-adr-0003, wedocs-adr-0006, wedocs-adr-0010, wedocs-adr-0018, wedocs-adr-0019]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/tests/contracts/contracts.php
  - wedocs/tests/contracts/runtime.php
  - wedocs/tests/contracts/allowed-removals.txt
  - wedocs/tests/contracts/baseline
  - wedocs/FILTERS.md
trade_off: "Old names stay even where a new one would be nicer, and code written for 2.6.6 goes on working."
risk: "A hook that is renamed or loses an argument switches off code on other sites without an error message."
last_verified: 2026-12-30
---

# PHP hooks are a promise and a contract check guards every public name

Status: Accepted

## Summary

Other code depends on the names weDocs uses: hooks, options, routes, blocks, shortcodes, functions. Two scripts compare these names with a list made from 2.6.6. A name may only go when the reason is written down.

## Context

The inside of weDocs was rewritten for 3.0.0. Themes, snippets and add-ons must not notice. The admin app is the exception: its old JavaScript is gone, so its JavaScript hooks went with it.

## Rule

- **[Free]** Every PHP action and filter of 2.6.6 still exists with its name and its number of arguments.
- **[Free]** The names of 2.6.6 are text files in `tests/contracts/baseline`: PHP hooks with their number of arguments, JavaScript hooks, admin-ajax actions, script and style handles, options, meta keys, blocks and global functions.
- **[Free]** `free:tests/contracts/contracts.php` reads the source and fails with `REMOVED` for each name that is gone. New names never fail.
- **[Free]** `free:tests/contracts/runtime.php` does the same in a running WordPress for REST routes, shortcodes, post types and taxonomies.
- **[Free]** A name may go only with a line in `free:tests/contracts/allowed-removals.txt` that gives the reason.
- **[Free]** The JavaScript hooks of the old admin app are gone, for example those with which code added a route or an entry to the settings menu. The new app has filters of its own, see ADR 0010.
- **[Free]** The JavaScript hooks of the block editor stay: `wedocs_ai_doc_writer_modal_fields`, `wedocs_ai_service_providers` and `wedocs_pro_loaded`.
- **[Free]** The names an add-on uses from the running app are pinned by `free:tests/js/runtime.test.ts`, the filter names by `free:tests/js/source-rules.test.ts`.

## Settings that change it

None. The rule holds on every site.

## Worked example

A snippet from 2024 adds a menu entry with the filter `wedocs_submenu`. In 3.0.0 the menu is built by another class, and the entry is still there: the filter gets the same list, `free:includes/Admin/Menu.php::add_admin_submenu()`. A snippet that added a screen to the old admin app with a JavaScript filter does nothing any more, and gives no error. It has to move to `wedocs.routes`.

## Edge cases

- `wedocs_load_faq_page` fired when the old FAQ page opened. The FAQ is a screen of the one page now, so the action fires when that page opens: `free:includes/Admin/App.php::open()`.
- `wedocs_settings_data`, `wedocs_settings_data_rest_response` and `wedocs_settings_data_updated` fire on a save as before: `free:includes/Services/Settings.php::save()`.
- Some options and meta keys left the text of the source and are now read through a class constant. The list of allowed removals names the constant.
- The check compares the number of arguments too. A new argument at the end is harmless for old code, but the check fails until the list is changed on purpose.

## Why

Nobody can search the code of all sites. A list of names that is checked by a script is the only way to know that nothing public was lost in a rewrite. The reason beside each removed name answers the support question later.

## Consequences and risks

- A method can move to another class, but `remove_action()` with the old object finds nothing. The hook itself is the promise, not the class behind it.
- `FILTERS.md` in the plugin folder lists what changed in 3.0.0 and what is new.

## Recommendations

Take a new snapshot after 3.0.0 is released, so that the new names are guarded too.

## Known gaps

The baseline is that of 2.6.6. A hook that is new in 3.0.0 can still be renamed without a failing check. The check sees names and numbers of arguments, not the meaning of an argument.

## Rules for agents

- Do run `php tests/contracts/contracts.php check` after a change in PHP or in the block editor code.
- Do give a new hook a comment block that says what it is for and which release has it first.
- Do not rename or remove a PHP hook, a global function, an option or a block.
- Do not write a snapshot to make a failing check pass.

## Related

ADR 0003, ADR 0006, ADR 0010, ADR 0018, ADR 0019. Reference pages: [every hook](reference/hooks.md), [build, release and tests](reference/build-release-and-tests.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
