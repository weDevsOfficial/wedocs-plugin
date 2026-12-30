---
id: wedocs-ref-readme
title: "Reference pages"
status: Accepted
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
areas: [reference]
last_verified: 2026-12-30
---

# Reference pages

These pages describe weDocs 3.0.0 by topic. The [records](../README.md) say which rule holds and why. A reference page says how the parts work together. Where both speak about a rule, the record counts.

## How to read a citation

`free:includes/Stores/DocStore.php::find()` means: in the free plugin, in this file, the method `find()`. Behind `::` can stand a method, a function, a constant, a property or a class. A `::name()` alone belongs to the file named just before it. There are no line numbers in the text, because they move. They are in [the claims list](verification-3.0.0.md), which is made for one commit.

## Labels

| Label | Meaning |
|---|---|
| **[Free]** | Behaviour of this plugin |
| **[Free] new look**, **[Free] classic look** | True for one of the two looks of the admin only, see ADR 0009 |
| **[Third-party: name]** | Behaviour of WordPress or of another plugin that weDocs depends on |

"The Pro add-on" is a separate plugin that builds on this one. These pages name only the places where an add-on can hook in.

## What it was checked against

| Code | Commit |
|---|---|
| Free plugin | `b012db53` |
| Version | 3.0.0, compared with 2.6.6 |

## Pages written by hand

| Page | Read it for |
|---|---|
| [The whole system](overview.md) | Pictures, and which record covers which folder |
| [Bootstrap and container](bootstrap-and-container.md) | How weDocs starts, how to add a service |
| [The admin app](admin-app.md) | Screens, stores, the two looks |
| [The site frontend](site-frontend.md) | Parts, templates, what loads when |
| [Data and stores](data-and-stores.md) | Where data is kept |
| [REST and permissions](rest-and-permissions.md) | Who may call what, limits, status codes |
| [The security model](security-model.md) | All rules on access in one place |
| [Build, release and tests](build-release-and-tests.md) | Commands and checks |
| [Upgrades and guards](upgrades-and-guards.md) | Versions, updates, sites that are too old |
| [Docs and sections](docs-and-sections.md) | The tree of docs |
| [Docs home and templates](docs-home-and-templates.md) | Lists of docs and their looks |
| [The page of a doc](single-doc-page.md) | Everything on it |
| [Engagement](engagement.md) | Search, votes, views, feedback, FAQ |
| [AI](ai.md) | Providers, writer, summary |
| [Blocks, shortcodes and Elementor](blocks-shortcodes-and-elementor.md) | Ways to put docs into a page |

## Generated pages

A script makes these from the running plugin. Do not edit them.

| Page | Holds |
|---|---|
| [Every setting](settings.md) | Key, default, condition |
| [Every REST route](rest-routes.md) | Methods, checks, arguments |
| [Every hook](hooks.md) | PHP and JavaScript |
| [Blocks and data](blocks-and-data.md) | Blocks, shortcodes, post types, options, meta keys |
| [The claims list](verification-3.0.0.md) | Every citation with its line |

## Shape of a page

A page about one part of the plugin has numbered sections: 1 purpose, 2 entry points, 3 key classes, 4 flow, 5 hooks, 6 data, 7 REST, 8 permissions, 9 differences between the two looks, 10 dependencies, 11 extension points. Known gaps stand at the end.

## Known gaps

The pages about the whole system, security, build and updates have a shape of their own, because the numbered sections do not fit them.

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
