---
id: wedocs-ref-data-and-stores
title: "Data and stores"
status: Accepted
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
areas: [storage, architecture]
last_verified: 2026-12-30
---

# Data and stores

Where weDocs keeps its data and which class may touch it. The rules are in ADR 0002 and ADR 0006. All keys are in [blocks and data](blocks-and-data.md).

## 1 Purpose and ownership

Stores are the only classes that read and write the database. Services hold the rules and call stores. Models carry values between them.

## 2 Entry points

A service gets its stores in the constructor. The provider `StoreServiceProvider` says which. Nothing else calls a store, apart from the global functions for themes, the installer and the update steps.

## 3 The stores

| Store | What it reads and writes |
|---|---|
| `free:includes/Stores/DocStore.php::DocStore` | Docs, sections, articles: one, many, order, levels, Trash |
| `free:includes/Stores/DocListStore.php::DocListStore` | Lists for the site: docs, sections, most read, last changed |
| `free:includes/Stores/FaqStore.php::FaqStore` | Questions and their groups |
| `free:includes/Stores/FeedbackStore.php::FeedbackStore` | Votes, comments with a vote, the address for mails |
| `free:includes/Stores/AnalyticsStore.php::AnalyticsStore` | Views of each doc and totals |
| `free:includes/Stores/StatsStore.php::StatsStore` | Numbers per day and search words, in two tables |
| `free:includes/Stores/SearchStore.php::SearchStore` | Matches of a search |
| `free:includes/Stores/SettingsStore.php::SettingsStore` | The option `wedocs_settings` |
| `free:includes/Stores/HousekeepingStore.php::HousekeepingStore` | Version, update, offer, limits for calls |
| `free:includes/Stores/AiSummaryStore.php::AiSummaryStore` | Summary of a doc |
| `free:includes/Stores/AiModelStore.php::AiModelStore` | List of models of a provider, for an hour |
| `free:includes/Stores/MigrationStore.php::MigrationStore` | Moving from BetterDocs |
| `free:includes/Stores/PageStore.php::PageStore` | Pages that show a shortcode |
| `free:includes/Stores/TemplateStore.php::TemplateStore` | A doc template saved in the Site Editor |
| `free:includes/Stores/WidgetStore.php::WidgetStore` | Settings of an Elementor widget |

### The models

| Model | Holds |
|---|---|
| `free:includes/Models/Doc.php::Doc` | Title, status, slug, parent, order, icon, who changed it. Not the text, on purpose |
| `free:includes/Models/Faq.php::Faq` | Question, answer, status, order, open or not, groups |
| `free:includes/Models/FaqGroup.php::FaqGroup` | Name, order, active or not, picture |

## 4 Flow

1. A service builds a query from what was asked and from what this user may not see.
2. The store runs it and gives models or posts back.
3. The service leaves out what is closed and returns the rest.

Examples: `free:includes/Services/DocTree.php::board()` for the admin, `free:includes/Services/DocsHome.php::page()` for the site.

## 5 Hooks

`wedocs_doc_created`, `wedocs_helpful_feedback_voted` and `wedocs_settings_data_updated` tell that something was stored. `wedocs_unlisted_doc_ids` leaves docs out of the list in the admin.

## 6 Data

### Where things stand

| What | Where |
|---|---|
| Docs, sections, articles | Posts of the type `docs`, the parent says the level, `menu_order` the order |
| Icon of a doc | Meta `_wedocs_icon` |
| Docs for vendors | Meta `_is_vendor_doc` on the doc and on everything below it |
| What went to Trash together | Meta `_wedocs_trashed_with` |
| Votes | Meta `positive` and `negative` |
| Views | Meta `wedocs_views` |
| Comments with a vote | Meta `_wedocs_helpful_feedback`, the last 100 of a doc, with date and IP address |
| Summary | Meta `_wedocs_ai_summary` |
| Questions | Posts of the type `wedocs_faq`, groups in `wedocs_faq_group` |
| Settings | Option `wedocs_settings` |
| Numbers per day | Table `wedocs_stats` |
| Words readers searched for | Table `wedocs_search_terms`, at most 1000 |

### The two tables

`free:includes/Stores/StatsStore.php::create_tables()` makes them. `wedocs_stats` has one row for each day, kind and doc with a sum. `wedocs_search_terms` has one row for each search word with how often, how many results and when last. Nothing in them says who the reader was. Numbers older than 400 days are deleted once a day: `free:includes/Services/Analytics.php::KEPT_DAYS`.

### Short-lived data

Limits for calls, the visit of a doc in the last 6 hours, the vote of a visitor, the list of AI models and the offer are transients. A site can lose them at any time without losing docs, settings or numbers.

## 7 REST

No store is reachable from outside. Controllers ask services.

## 8 Permissions

A store asks none. `free:includes/Services/DocAccess.php::DocAccess` and `free:includes/Services/DocVisibility.php::DocVisibility` hold the rules for docs. See ADR 0022, ADR 0023 and ADR 0026.

## 9 Differences between the two admin looks

None.

## 10 Dependencies

The database of WordPress and its cache for objects. Two saves of settings and two steps of a migration are kept apart with a lock of MySQL.

## 11 Extension points

There is no filter to replace a store. An add-on asks the service, or uses the filters of the queries on the site, see [the site frontend](site-frontend.md).

## Rules for queries

- A list must not run a query for each row. Load many posts at once first, as in `free:includes/Stores/DocStore.php::find_many()`.
- A query that has to find every doc sets `wedocs_include_vendor_docs`, because the frontend leaves out docs for vendors otherwise: `free:includes/Frontend.php::exclude_vendor_docs()`.
- A count is added up by the database in one statement, so that two readers at once are both counted: `free:includes/Stores/AnalyticsStore.php::add_view()`.

## Known gaps

- The tables, options and meta keys stay when weDocs is deleted.
- Some template files and Elementor widgets still read meta without a store.

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
