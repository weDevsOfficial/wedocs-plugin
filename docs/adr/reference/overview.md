---
id: wedocs-ref-overview
title: "The whole system in pictures and tables"
status: Accepted
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
areas: [overview, architecture]
last_verified: 2026-12-30
---

# The whole system in pictures and tables

This page shows how the parts of weDocs 3.0.0 fit together, and which record covers which folder. Start here when you do not know where something lives.

## What weDocs is made of

| Part | What it does | Where | Read |
|---|---|---|---|
| Bootstrap | Checks the site, builds the container, starts the services | `wedocs.php`, `includes/Core`, `includes/DependencyManagement` | [bootstrap and container](bootstrap-and-container.md) |
| Data | Models, stores and the rules on top of them | `includes/Models`, `includes/Stores`, `includes/Services` | [data and stores](data-and-stores.md) |
| REST | The routes of `wedocs/v1` | `includes/REST` | [REST and permissions](rest-and-permissions.md) |
| Admin app | All screens in wp-admin | `src/admin`, `includes/Admin` | [the admin app](admin-app.md) |
| Site | Docs home, FAQ, feedback, doc page | `includes/Frontend`, `src/frontend`, `templates` | [the site frontend](site-frontend.md) |
| Blocks, shortcodes, Elementor | Ways to put docs into a page | `src/blocks`, `includes/Shortcode.php`, `includes/Elementor` | ADR 0030, ADR 0049 |
| Build and tests | From source to a checked zip | `bin`, `tests`, `.github/workflows` | [build, release and tests](build-release-and-tests.md) |

## How a request starts

```mermaid
flowchart TD
    A[WordPress loads wedocs.php] --> B{PHP 8.0 and WordPress 6.6?}
    B -- no --> C[Notice for administrators, weDocs switches itself off]
    B -- yes --> D{vendor and lib/packages there?}
    D -- no --> E[Notice, nothing else loads]
    D -- yes --> F[Constants, global functions, Action Scheduler]
    F --> G[plugins_loaded 1: stop a Pro add-on that is too old]
    G --> H[plugins_loaded 10: every tagged service adds its hooks]
    H --> I[wedocs_loaded]
    I --> J[after_setup_theme: services that wait for the theme]
    J --> K{Which request?}
    K -- wp-admin --> L[Menu, list of docs, notices]
    K -- site --> M[Shortcodes, templates, support for themes]
    K -- admin-ajax --> N[Actions of the old scripts]
    K -- REST --> O[rest_api_init: routes of wedocs/v1]
```

## The layers

```mermaid
flowchart LR
    subgraph Outside
        R[REST controllers]
        X[admin-ajax]
        P[Classes that draw]
    end
    subgraph Rules
        S[Services]
    end
    subgraph Data
        T[Stores]
        DB[(WordPress database)]
    end
    R --> S
    X --> S
    P --> S
    S --> T
    T --> DB
    T -. returns .-> MO[Models]
```

An arrow never goes the other way and never past the layer in between. ADR 0002 has the rule and its exceptions.

## The admin

```mermaid
flowchart TD
    A[admin.php?page=wedocs] --> B[PHP prints an empty element and the start data]
    B --> C[app.js publishes window.wedocs]
    C --> D[Scripts of an add-on register filters]
    D --> E[Page is loaded: the router is built]
    E --> F{Address after the hash}
    F --> G[Screen in a file of its own]
    G --> H[Store of the screen]
    H --> I[request]
    I --> J[wedocs/v1]
```

## The site

```mermaid
flowchart TD
    A[Shortcode or block] --> B{File of the theme for this part?}
    B -- yes --> C[Old template file, old styles and scripts]
    B -- no --> D[Service gets the docs the reader may read]
    D --> E[PHP class draws the part and adds its data as JSON]
    E --> F[Reader sees the page]
    F --> G[Script arrives, React takes the part over]
    H[Page of one doc] --> I{Who draws it?}
    I -- PHP --> J[Template files, look of the chosen template]
    I -- block --> K[Block template of the theme]
    I -- Elementor --> L[Elementor template]
```

## The data

```mermaid
flowchart LR
    D[docs] --> D1[sections and articles are docs with a parent]
    D --> M[post meta: icon, votes, views, summary, vendor flag]
    F[wedocs_faq] --> G[wedocs_faq_group]
    O[option wedocs_settings]
    S[(wedocs_stats)] --- N[(wedocs_search_terms)]
```

Every key is in [blocks and data](blocks-and-data.md).

## Coverage: which record covers which folder

"No record" means that the folder holds only helpers or files without a rule of their own. The note says what is in it.

### Bootstrap, data and rules

| Folder | Records | Note |
|---|---|---|
| `wedocs.php` | ADR 0001, ADR 0004, ADR 0005 | The main file |
| `lib/packages` | ADR 0001, ADR 0017 | The copied container library: `lib/packages/league/container`, `lib/packages/psr/container`, `lib/packages/composer` |
| `includes` | ADR 0002, ADR 0007 | The files directly in it: post types and capabilities ADR 0021 and ADR 0026, admin-ajax ADR 0003, shortcodes ADR 0030, assets ADR 0015, installer ADR 0006, global functions ADR 0007, search widget ADR 0039, walker of the list of docs ADR 0013 |
| `includes/Abstracts` | ADR 0002 | Base of the models |
| `includes/API` | ADR 0003, ADR 0025 | The one route under `wp/v2/docs` |
| `includes/Appsero` | ADR 0055 | Third-party library |
| `includes/Contracts` | ADR 0002, ADR 0047 | Interfaces of stores and AI providers |
| `includes/Core` | ADR 0001, ADR 0005, ADR 0054 | Boot, guard, blocks, texts |
| `includes/DependencyManagement`, `includes/DependencyManagement/Providers` | ADR 0001 | Service providers |
| `includes/Framework`, `includes/Framework/Contracts` | ADR 0001 | `Hookable` |
| `includes/Models` | ADR 0002, ADR 0021, ADR 0043 | Doc, question, group |
| `includes/REST`, `includes/REST/Contracts` | ADR 0003 | Controllers |
| `includes/Services` | ADR 0002 | Rules by topic: ADR 0022 to ADR 0032, ADR 0039 to ADR 0043, ADR 0048 |
| `includes/Services/Ai` | ADR 0020, ADR 0047 | Client, providers, summary |
| `includes/Settings` | ADR 0011 | Description of the settings |
| `includes/Stores` | ADR 0002, ADR 0006 | All access to data |
| `includes/Upgrader`, `includes/Upgrader/Abstracts`, `includes/Upgrader/Upgrades` | ADR 0006 | Steps of older releases |

### Admin

| Folder | Records | Note |
|---|---|---|
| `includes/Admin` | ADR 0008, ADR 0052 | Page, menu, list of docs, notices |
| `src/admin`, `src/admin/app` | ADR 0008, ADR 0009 | Start, frame, routes |
| `src/admin/assets`, `src/admin/assets/premium` | ADR 0052 | Pictures of the page about the add-on |
| `src/admin/features`, `src/admin/features/dashboard` | ADR 0008, ADR 0041 | Numbers of the docs |
| `src/admin/features/docs` | ADR 0021, ADR 0027, ADR 0028, ADR 0029 | Docs, sections, articles |
| `src/admin/features/faq` | ADR 0043 | Questions |
| `src/admin/features/migration` | ADR 0048 | Moving from BetterDocs |
| `src/admin/features/notices` | ADR 0006, ADR 0052 | Update of the data, licence, offer |
| `src/admin/features/premium`, `src/admin/features/pro-preview` | ADR 0052 | What the add-on adds |
| `src/admin/features/settings` | ADR 0011, ADR 0014, ADR 0051 | Settings, templates, preview |
| `src/admin/features/trash` | ADR 0025 | Trash |
| `src/admin/shared`, `src/admin/shared/components`, `src/admin/shared/hooks`, `src/admin/shared/utils` | ADR 0010 | Shared parts |
| `src/admin/shared/board` | ADR 0010, ADR 0027 | Boards and dragging |
| `src/admin/shared/filters`, `src/admin/shared/runtime` | ADR 0010, ADR 0019 | What an add-on uses |
| `src/admin/shared/nav` | ADR 0008, ADR 0052 | Menu of the app |
| `src/admin/stores`, `src/admin/stores/analytics`, `src/admin/stores/docs`, `src/admin/stores/faq`, `src/admin/stores/me`, `src/admin/stores/migration`, `src/admin/stores/notices`, `src/admin/stores/settings`, `src/admin/stores/trash` | ADR 0010 | One store for each area |
| `src/admin/styles` | ADR 0015 | Styles of the app |

### Site

| Folder | Records | Note |
|---|---|---|
| `includes/Frontend` | ADR 0012, ADR 0015, ADR 0035, ADR 0036, ADR 0037, ADR 0045, ADR 0046 | Parts, page around the docs, colours, Markdown, loading early |
| `includes/Frontend/Templates` | ADR 0014, ADR 0031, ADR 0032, ADR 0033 | One class for each template |
| `includes/Templates` | ADR 0034 | Site Editor |
| `includes/Theme` | ADR 0013 | Support for three themes |
| `templates` | ADR 0013, ADR 0016, ADR 0050 | Files of the doc page, of the old lists and of the vendor dashboard |
| `templates/block-templates` | ADR 0034 | Block template of the doc page |
| `templates/modals` | ADR 0039 | Search dialog of the doc page |
| `src/frontend` | ADR 0012, ADR 0038 | Runtime, handle of the list |
| `src/frontend/dialogs` | ADR 0039, ADR 0042 | Search and help form |
| `src/frontend/kit` | ADR 0012, ADR 0015 | Buttons, dialog, pages |
| `src/frontend/parts` | ADR 0012, ADR 0040, ADR 0043 | Cards, FAQ, feedback |
| `src/frontend/parts/home` | ADR 0014, ADR 0031, ADR 0032 | Templates of the docs home |
| `src/frontend/styles`, `src/frontend/styles/site`, `src/frontend/styles/single-doc` | ADR 0015, ADR 0033 | Styles |
| `src/assets`, `src/assets/less` | ADR 0013, ADR 0015 | Old styles of the doc page and the print view |
| `src/assets/img` | No record | Two sample pictures for the editor of the block for contributors |

### Blocks, editor and other plugins

| Folder | Records | Note |
|---|---|---|
| `src`, `src/blocks` | ADR 0007, ADR 0034 | Start files, such as `src/block.js`. Names and attributes: [blocks and data](blocks-and-data.md) |
| `src/blocks/DocsGrid` | ADR 0030, ADR 0032 | Docs home as a block |
| `src/blocks/DocPage` | ADR 0034 | Whole doc page as a block |
| `src/blocks/Faq` | ADR 0043 | FAQ |
| `src/blocks/Search`, `src/blocks/QuickSearch`, `src/blocks/QuickSearch/templates` | ADR 0039 | Search |
| `src/blocks/Sidebar`, `src/blocks/Sidebar/components` | ADR 0038 | List of docs |
| `src/blocks/Breadcrumb`, `src/blocks/DocNavigation`, `src/blocks/LastUpdated`, `src/blocks/PrintButton` | ADR 0044 | Pieces of a doc page |
| `src/blocks/TableOfContents`, `src/blocks/TableOfContents/controls`, `src/blocks/Contributors` | ADR 0044, ADR 0052 | Draw only with the add-on |
| `src/blocks/HelpfulFeedback` | ADR 0040 | Votes |
| `src/blocks/HelpfulModal` | ADR 0042 | Help form |
| `src/blocks/AISummary` | ADR 0047, ADR 0052 | Summary |
| `src/blocks/DocActions`, `src/blocks/ReadingProgress`, `src/blocks/FontSizeSwitcher`, `src/blocks/SocialShare`, `src/blocks/Changelog` | ADR 0052 | Draw only with the add-on. The changelog block is registered only when the add-on is there |
| `src/blocks/AdvanceContributors`, `src/blocks/AdvanceContributors/demo-avtar` | No record | A block that is not finished and not registered |
| `src/blocks/commonControls`, `src/blocks/components`, `src/blocks/CustomControls` | No record | Controls of the editor that blocks share |
| `src/blocks/helpers` | No record | PHP and JavaScript helpers that turn attributes into styles |
| `src/editor` | ADR 0047 | AI writer in the block editor |
| `src/icons` | No record | One drawing: the icon of the AI writer |
| `includes/Elementor`, `includes/Elementor/Widgets`, `includes/Elementor/Templates` | ADR 0049 | Elementor |
| `includes/Dokan` | ADR 0050 | Vendor dashboard |

### Build and tests

| Folder | Records | Note |
|---|---|---|
| `bin` | ADR 0017, ADR 0018, ADR 0029 | Build, checks, list of icons |
| `tests`, `tests/support` | ADR 0018 | PHP tests and their helpers |
| `tests/contracts`, `tests/contracts/baseline` | ADR 0002, ADR 0007 | Layers and public names |
| `tests/js`, `tests/js/fixtures`, `tests/js/preview` | ADR 0010, ADR 0018 | Tests of the scripts, and a page to look at the app without WordPress |
| `tests/e2e-playwright`, `tests/e2e-playwright/mu-plugins`, `tests/e2e-playwright/pages`, `tests/e2e-playwright/utils` | ADR 0018 | Browser tests and their helpers |
| `tests/e2e-playwright/tests`, `tests/e2e-playwright/tests/docs`, `tests/e2e-playwright/tests/faq`, `tests/e2e-playwright/tests/frontend`, `tests/e2e-playwright/tests/paging`, `tests/e2e-playwright/tests/settings`, `tests/e2e-playwright/tests/setup`, `tests/e2e-playwright/tests/shortcodes` | ADR 0018 | The specs by topic |

## Known gaps

The table is written by hand. A new folder has to be added here.

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
