---
id: wedocs-adr-0026
title: "Administrators and editors work on the docs and each doc is asked for its own rights"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [permissions]
related: [wedocs-adr-0003, wedocs-adr-0008, wedocs-adr-0022, wedocs-adr-0025, wedocs-adr-0043, wedocs-adr-0050, wedocs-adr-0052]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/functions.php
  - wedocs/includes/Capability.php
  - wedocs/includes/Services/DocAccess.php
  - wedocs/includes/REST/DocsController.php
  - wedocs/includes/Services/Settings.php
  - wedocs/includes/Admin/Menu.php
  - wedocs/includes/Admin/App.php
  - wedocs/includes/Installer.php
  - wedocs/tests/test-docs-rest-roles.php
  - wedocs/tests/test-settings-rest-roles.php
trade_off: "Two roles can run the docs without any setup, at the cost that authors need an add-on or a filter to take part."
risk: "A route that asks only for a login, or only for the general right, lets somebody change a doc that is not theirs."
last_verified: 2026-12-30
---

# Administrators and editors work on the docs and each doc is asked for its own rights

Status: Accepted

## Summary

Without the Pro add-on, administrators and editors can see, write, publish, order and delete docs. Authors, contributors and subscribers can only read. The settings, the migration and the update of the data are for administrators.

## Context

The post type has rights of its own, so that a site can say who writes docs without touching posts and pages. weDocs gives these rights to two roles. The server checks them for each doc, and the admin app uses the same rights only to hide what would be refused.

## Rule

- **[Free]** The rights are `edit_docs`, `publish_docs`, `edit_others_docs`, `read_private_docs`, `edit_private_docs` and `edit_published_docs`. `free:includes/functions.php::wedocs_user_documentation_handling_capabilities()` gives them to `administrator` and `editor` and takes them from every other role. It runs at activation.
- **[Free]** The rights to delete, such as `delete_docs` and `delete_others_docs`, go to the same two roles. The filter `wedocs_doc_delete_roles` can name others: `free:includes/Capability.php::grant_delete_capability_to_specific_roles()`.
- **[Free]** The menu of weDocs needs `wedocs_get_publish_cap()`, which is `manage_categories` and has the filter `wedocs_publish_cap`.
- **[Free]** The list of docs opens for that right or for `edit_docs`: `free:includes/Services/DocAccess.php::can_list()`, filter `wedocs_user_can_list_docs`.
- **[Free]** A new doc needs `edit_docs`: `::can_create()`, filter `wedocs_user_can_create_docs`. A section or an article needs the right to edit the doc it goes into: `::can_place()`.
- **[Free]** Reading, changing and deleting one doc over the routes needs `edit_post` for that doc: `free:includes/REST/DocsController.php::doc_permission()`.
- **[Free]** Publishing and making private needs `publish_docs`: `::publish_permission()`. Without it the admin app offers only "Save as draft".
- **[Free]** The order and a change of the status take a list of docs. Docs the user may not edit are left out: `free:includes/Services/DocTree.php::reorder()` and `::set_status()`.
- **[Free]** The settings need `manage_options`: `free:includes/Services/Settings.php::current_user_can_manage()`, filter `wedocs_current_user_can_manage_settings`. The groups `permission` and `mcp`, which only an add-on fills, always need an administrator: `::ADMIN_GROUPS`.
- **[Free]** The dashboard opens for `manage_categories` or `edit_docs`. FAQ need `edit_docs`. The tags of docs need `manage_categories`. The migration needs `manage_options`.
- **[Free]** An add-on that opens the list to more users names the docs they must not see with `wedocs_unlisted_doc_ids`.

## Settings that change it

None. The rule holds on every site.

## Worked example

| Action | Visitor | Subscriber, author | Editor | Administrator |
|---|---|---|---|---|
| Read a published doc | yes | yes | yes | yes |
| List or open a doc over `wedocs/v1/docs` | 401 | 403 | yes | yes |
| Create, move, delete a doc | 401 | 403 | yes | yes |
| Change the settings | 401 | 403 | 403 | yes |

An author who wrote a doc before losing the right cannot edit it: the answer is 403, too.

## Edge cases

- A user who may work on docs but not start one gets the text "You may work on the docs that are there, not start a new one.". The editor for a new doc does not open for them, and "Doc" is not in the "New" menu of the toolbar.
- On the board, a doc the user may not edit shows with its title and without its sections.
- A site that has changed the rights of its roles by hand gets the standard back when weDocs is activated again.
- Hiding a button is comfort. The server decides, also when a button was shown by mistake.

## Why

Editors already look after all content of a site, so they are the natural owners of the docs. Authors write their own posts; a tree that several people share needs a rule per doc, and that is what the Pro add-on brings. Asking per doc from the start means that the add-on needs no other routes.

## Consequences and risks

- A role from another plugin has no right to edit docs until somebody grants `edit_docs`.
- The two filters for listing and creating change what the routes accept, not only what the screens show.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do check `current_user_can( 'edit_post', $id )` for each doc, not only `edit_docs`.
- Do ask `DocAccess` whether somebody may start or place a doc.
- Do answer 401 to visitors and 403 to users, with `permission_cap()` of the REST base class.
- Do not rely on the admin app to hold somebody back.

## Related

ADR 0003, ADR 0008, ADR 0022, ADR 0025, ADR 0043, ADR 0050, ADR 0052; [docs and sections](reference/docs-and-sections.md), [REST routes](reference/rest-routes.md), [settings](reference/settings.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
