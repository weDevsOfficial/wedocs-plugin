---
id: wedocs-ref-docs-and-sections
title: "Docs and sections"
status: Accepted
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
areas: [docs, visibility]
last_verified: 2026-12-30
---

# Docs and sections

The tree of docs: how it is stored, who may see and change it, and what happens to a branch as a whole. The rules are in ADR 0021 to ADR 0029, ADR 0048, ADR 0050, ADR 0053, ADR 0059, ADR 0061, ADR 0063 and ADR 0065.

## 1 Purpose and ownership

This part owns the post type `docs`, its places, its states, its Trash and the question who may read or edit a doc. The code is in `includes/Services`, `includes/Stores` and `includes/REST`, the screens in `src/admin/features/docs` and `src/admin/features/trash`.

## 2 Entry points

| Way in | Where it starts |
|---|---|
| Docs screen | `free:src/admin/features/docs/index.tsx` |
| Trash screen | `free:src/admin/features/trash/TrashScreen.tsx` |
| Migration screen | `free:src/admin/features/migration/MigrationSteps.tsx` |
| Routes for docs | `free:includes/REST/DocsController.php::register_routes()` |
| Routes for Trash | `free:includes/REST/DocTrashController.php::register_routes()` |
| Block editor, `wp/v2/docs` | `free:includes/Services/DocAccess.php::check_place()` |
| List of docs of WordPress | `free:includes/Admin/Docs_List_Table.php::register_hooks()` |
| Dashboard of a Dokan vendor | `free:includes/Dokan/VendorDashboard.php::load_vendor_docs_template()` |
| First activation | `free:includes/Installer.php::run()` |

## 3 Key classes

| Class | Job |
|---|---|
| `free:includes/Models/Doc.php::Doc` | The values of a doc, without its text |
| `free:includes/Stores/DocStore.php::DocStore` | Reads and writes docs, walks up and down the tree |
| `free:includes/Services/DocTree.php::DocTree` | Creates, changes, moves, sorts, publishes |
| `free:includes/Services/DocAccess.php::DocAccess` | May this user read, list, create or place a doc |
| `free:includes/Services/DocVisibility.php::DocVisibility` | Takes closed docs out of every query |
| `free:includes/Services/DocTrash.php::DocTrash` | Moves a branch to Trash and back |
| `free:includes/Services/Migration.php::Migration` | Takes the articles of BetterDocs over |
| `free:includes/Frontend/Icons.php::Icons` | The icons a doc can have |
| `free:includes/Post_Types.php::Post_Types` | Registers the types, spreads the mark for vendors |

### The levels

| Level | Name | Parent |
|---|---|---|
| 0 | Doc | none |
| 1 | Section | a doc |
| 2 to 7 | Article | a section or an article |

## 4 Flow

### Changing a doc

1. The controller checks the right for this doc, for the new place and for the new status.
2. `DocTree` checks that the doc is not in Trash and that the place exists and is not too deep. When the request says what the window of the user shows, it also checks that nobody moved these docs meanwhile.
3. The store saves through WordPress, so that revisions, caches and hooks of others work.
4. The mark for vendors goes along with a move.
5. The answer is the doc without its text.

### Reading a doc

1. WordPress finds the post.
2. `DocVisibility` answers 404 when the doc, or one above it, is closed to the reader.
3. Lists get the same rule as part of their query, before they are counted.

### A branch in Trash

1. WordPress says that a doc goes to Trash.
2. Each entry below it gets the mark `_wedocs_trashed_with` and goes, too.
3. Restoring or deleting the doc for good does the same with every entry that has its mark.

## 5 Hooks

| Hook | Use |
|---|---|
| `wedocs_post_type` | Change the post type, for example its address |
| `wedocs_publish_cap` | Who sees the menu |
| `wedocs_user_can_list_docs`, `wedocs_unlisted_doc_ids` | Who opens the list, and what is left out of it |
| `wedocs_user_can_create_docs` | Who starts a doc |
| `wedocs_doc_delete_roles` | Which roles may delete |
| `wedocs_can_read_vendor_docs` | Who reads docs for vendors |
| `wedocs_doc_created` | After a doc was made in the admin |

## 6 Data

| What | Where |
|---|---|
| A doc | A post of the type `docs` |
| Its place | `post_parent` and `menu_order` |
| Its icon | Post meta `_wedocs_icon` |
| Went to Trash with | Post meta `_wedocs_trashed_with` |
| For vendors only | Post meta `_is_vendor_doc` |
| No list beside the text | Post meta `skip_sidebar` |
| Tags | Taxonomy `doc_tag` |
| State of the migration | Options that start with `wedocs_migrat` |

## 7 REST

| Route | What it does | Answers besides 200 |
|---|---|---|
| `GET /docs`, `GET /docs/board` | Lists | 401, 403 |
| `POST /docs` | Create, as a draft unless it says otherwise | 201, 400, 401, 403 |
| `GET /docs/{id}`, `GET /docs/{id}/tree` | One doc, and what is below it | 401, 403, 404 |
| `POST /docs/{id}` | Change | 400, 401, 403, 404, 409 |
| `DELETE /docs/{id}` | To Trash, or for good with `force` | 403, 404, 409, 501 |
| `POST /docs/order`, `POST /docs/status` | Many at once | 401, 403, 409 |
| `GET` and `DELETE /docs/trash`, `POST /docs/{id}/restore` | Trash | 401, 403, 404, 409 |
| `GET /icons` | The icons | 401, 403 |
| `GET` and `POST /migration`, `POST /migration/step` | BetterDocs | 401, 403, 409, 503 |

All arguments are in [every REST route](rest-routes.md).

## 8 Permissions

| Action | Right |
|---|---|
| Read a published doc | none |
| Read a closed doc | `read_post` for it and for each doc above it |
| Open the list | `manage_categories` or `edit_docs` |
| Create a doc | `edit_docs` |
| Create or move below a doc | `edit_post` for that doc |
| Change, sort | `edit_post` for the doc |
| Publish, make private | `publish_docs` |
| To Trash, restore, delete | `edit_post` for the doc and all that goes along |
| Migrate | `manage_options` |

Administrators and editors have the rights for docs, see ADR 0026.

## 9 Differences between the two admin looks

| | New look | Classic look |
|---|---|---|
| First view | Board | Cards |
| A doc | Stays on the board; `#/docs/` with its ID shows it alone | Opens on a page of its own |
| A section | Opens in a panel at the side | A row on the page of the doc; the panel opens from board and list |
| Dragging | Sections on the board, articles in the panel | The same, and docs on the cards, sections and articles on the page of a doc |

Routes, rights and data are the same.

## 10 Dependencies

- WordPress for posts, revisions, Trash and addresses.
- Dokan for the dashboard of vendors, and BetterDocs for the migration. Both are optional.
- `@dnd-kit` for dragging in the admin.

## 11 Extension points

- An add-on answers `edit_post`, `read_post` and `edit_docs` for each doc through WordPress, and all of this follows.
- `free:includes/Services/DocTree.php::create()` and the other methods can be used by an add-on, see ADR 0019.
- The menu of an entry and its badges take more items in the admin: `free:src/admin/features/docs/extras.tsx`.

## Known gaps

- The new look has no way to sort the docs themselves, see ADR 0027.
- Setting a parent in the list of WordPress does not check the number of levels, see ADR 0061.
- weDocs makes no redirects when an address changes, see ADR 0053.

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
