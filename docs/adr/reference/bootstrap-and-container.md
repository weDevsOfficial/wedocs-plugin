---
id: wedocs-ref-bootstrap-and-container
title: "Bootstrap and container"
status: Accepted
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
areas: [architecture, bootstrap]
last_verified: 2026-12-30
---

# Bootstrap and container

How weDocs starts, in which order, and where a class belongs. The rules are in ADR 0001, ADR 0004 and ADR 0005.

## 1 Purpose and ownership

The bootstrap decides whether weDocs may run on this site, builds the container and starts each service once. It holds no feature. It lives in `wedocs.php`, `includes/Core`, `includes/DependencyManagement` and `includes/Framework`.

## 2 Entry points

| Moment | What happens | Where |
|---|---|---|
| File load | Versions and files are checked | `free:wedocs.php::wedocs_check_environment()` |
| File load | Constants, the filter `wedocs_theme_dir_path`, the activation hook, Action Scheduler | `free:wedocs.php::define_constants()`, `::init_actions()`, `::init_action_scheduler()` |
| `plugins_loaded`, 1 | A Pro add-on that is too old is not started | `free:includes/Core/ProGuard.php::stop_outdated_pro()` |
| `plugins_loaded`, 10 | Every tagged service adds its hooks, then `wedocs_loaded` | `free:includes/Core/Plugin.php::boot()` |
| `after_setup_theme`, 10 | Services that wait for the theme | `free:includes/Core/LegacyServices.php::init_classes()` |
| Activation | Page for the docs, post types, tables, version, capabilities | `free:includes/Installer.php::run()` |

## 3 Key classes

| Class | Job |
|---|---|
| `free:wedocs.php::WeDocs` | The way in for old code: `wedocs()`, paths, version |
| `free:includes/Core/Plugin.php::Plugin` | Boot, version, whether the Pro add-on runs |
| `free:includes/Core/LegacyServices.php::LegacyServices` | Starts the later services and answers the old names |
| `free:includes/Core/ProGuard.php::ProGuard` | Matching releases |
| `free:includes/Core/Localization.php::Localization` | Translations, also of files a script loads later |
| `free:includes/Core/Blocks.php::Blocks` | Registers the blocks and their category |
| `free:includes/Core/Widgets.php::Widgets` | The search widget |
| `free:includes/DependencyManagement/BaseServiceProvider.php::BaseServiceProvider` | How a provider binds its classes |

### The five providers

| Provider | What it binds |
|---|---|
| `CoreServiceProvider` | Core classes, the page of the app, post types, assets, capabilities, Elementor, Dokan |
| `StoreServiceProvider` | All stores and the services on top of them, the AI classes, the description of the settings |
| `RestServiceProvider` | All REST controllers, their manager, the route under `wp/v2/docs`, admin-ajax |
| `FrontendServiceProvider` | Docs home, templates, renderer, blocks of whole pages, page frame, loading early, Markdown |
| `AdminServiceProvider` | Menu, list of docs of WordPress, notice of an offer, hooks of the migration |

## 4 Flow

1. `free:wedocs.php::wedocs_get_container()` builds the container and calls `register()` on each provider. Nothing else is created here.
2. A class is created when somebody asks for it the first time, with the services its provider names.
3. `boot()` asks for all services with the tag `Hookable`, in the order in which they were bound.
4. `init_classes()` asks for the others by name. The order is: post types, admin or frontend, admin-ajax, the route under `wp/v2/docs`, assets, migration, upgrader, capabilities, templates, Elementor, Dokan.
5. Two of them start others: the frontend starts the shortcodes and the support for themes, the admin starts the menu, the list of docs and the notice.

## 5 Hooks

| Hook | Kind | Use |
|---|---|---|
| `wedocs_loaded` | action | weDocs has added its hooks |
| `wedocs_is_pro_exists` | filter | A running Pro add-on answers true |
| `wedocs_pro_lock` | filter | A Pro add-on without an active license says why |
| `wedocs_theme_dir_path` | filter | Folder in the theme for templates, `wedocs/` |

## 6 Data

The bootstrap writes `wedocs_installed`, `wedocs_version` and `wedocs_activation_redirect` on activation. On the first activation it makes a page "Documentation" with the shortcode, unless a page with it exists: `free:includes/Installer.php::maybe_create_docs_page()`.

## 7 REST

None of its own. `free:includes/REST/Manager.php::register_routes()` registers the controllers.

## 8 Permissions

On activation the administrator and editor roles get the capabilities for docs, and any other role loses them: `free:includes/functions.php::wedocs_user_documentation_handling_capabilities()`. See ADR 0026.

## 9 Differences between the two admin looks

None. This code is the same on both branches.

## 10 Dependencies

- A copy of a container library in `lib/packages`, made with the Composer script `packages:prefix`.
- Action Scheduler from `vendor`, for the update of the data in the background.
- Composer loads the classes. The global functions are loaded by hand in `wedocs.php`.

## 11 Extension points

An add-on that needs a service of weDocs asks `wedocs_get_container()` for it after `wedocs_loaded`. For REST controllers, settings and templates there are filters, see ADR 0019.

## How to add a service

1. Write the class in the folder of its layer. Give it its services in the constructor.
2. When it needs hooks, implement `Hookable` and add them in `register_hooks()`.
3. Add it to the list and to `register()` of the provider of its area.
4. Run `php tests/contracts/architecture.php`.
5. When it is a service with hooks, add it to the expected order in `free:tests/test-core-boot.php::test_boot_added_the_hooks_of_each_service_in_the_old_order()`.

## Known gaps

`free:tests/support/boot-probe.php` prints every hook of a request, so that two versions can be compared. This is a tool to run by hand.

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
