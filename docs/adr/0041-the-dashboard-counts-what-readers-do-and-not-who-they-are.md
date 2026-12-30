---
id: wedocs-adr-0041
title: "The dashboard counts what readers do and not who they are"
status: "Accepted"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: business-rule
areas: [dashboard, privacy]
related: [wedocs-adr-0032, wedocs-adr-0039, wedocs-adr-0040, wedocs-adr-0042, wedocs-adr-0046, wedocs-adr-0055, wedocs-adr-0057, wedocs-adr-0058]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/Analytics.php
  - wedocs/includes/Stores/StatsStore.php
  - wedocs/includes/Stores/AnalyticsStore.php
  - wedocs/includes/REST/AnalyticsController.php
  - wedocs/src/admin/features/dashboard
  - wedocs/tests/test-engagement-dashboard.php
  - wedocs/tests/test-engagement-views.php
trade_off: "Owners see which docs work without a service from outside, at the cost of numbers that leave some views out on purpose."
risk: "Counting without the filters would show the work of the team and of crawlers as interest of readers."
last_verified: 2026-12-30
---

# The dashboard counts what readers do and not who they are

Status: Accepted

## Summary

weDocs counts views, votes and searches for each day and shows them for 7, 30 or 90 days. The dashboard names the docs that are read, liked or need work, and the words that found nothing. No line in the tables says who a reader was.

## Context

Up to 2.6.6 there were totals for each doc. The numbers for each day, the searches and the comparison with the days before are new in 3.0.0, so they start on the day of the update.

## Rule

- **[Free]** A view is a doc page shown to a reader. Left out are previews, feeds, crawlers that say so, and people who may edit the doc: `free:includes/Services/Analytics.php::count_view()`.
- **[Free]** One visitor counts once in six hours for a doc. The visitor is a hash of address and browser, kept for these six hours only: `free:includes/Stores/AnalyticsStore.php::has_viewed()`.
- **[Free]** One address can add 600 views and 120 searches in an hour. More are left out silently: `free:includes/Services/Analytics.php::VIEWS_PER_HOUR`, `::SEARCHES_PER_HOUR`.
- **[Free]** The total of a doc is the post meta `wedocs_views`. The numbers of a day are in the table `wedocs_stats`, the words of searches in `wedocs_search_terms`: `free:includes/Stores/StatsStore.php::create_tables()`.
- **[Free]** A search counts when the reader stops typing for 1500 milliseconds, or opens the search page for docs. Searches of crawlers and of people with `edit_docs` are not counted: `free:includes/Services/Analytics.php::count_search()`. The words are kept in small letters, up to 100 of them. At most 1000 terms are kept: `free:includes/Stores/StatsStore.php::MAX_TERMS`.
- **[Free]** Words with an email address, or with six digits or more in a row, also with spaces or signs between them, are not kept. The search still counts: `free:includes/Services/Analytics.php::PERSONAL`.
- **[Free]** Numbers older than 400 days are deleted once a day: `::KEPT_DAYS`.
- **[Free]** `GET /wedocs/v1/analytics` takes 7, 30 or 90 days, 30 by default. Who may see the dashboard: people with `manage_categories` or `edit_docs`.
- **[Free]** The comparison with the days before is shown only when all of these days were counted.
- **[Free]** Each list has 5 lines: most viewed, most helpful, needs work, searches without a result, and changed last. A doc the user may not read is left out.
- **[Free]** "Needs work" lists docs with "no" votes first, then published docs with nothing below them that nobody changed for six months.
- **[Free]** "What to do next" shows up to three steps, such as writing about words that found nothing.
- **[Free]** The filter `wedocs_dashboard_stats` lets an add-on put its lists into the answer.
- **[Free] new look** A click on a number shows its graph.
- **[Free] classic look** The numbers and the graphs stand below each other.

## Settings that change it

None. The rule holds on every site.

## Worked example

On 10 June the site is updated to 3.0.0. On 20 June the dashboard shows 11 days in the view of 30 days, without a comparison. A comparison for 7 days appears on 24 June, when the 14 days from 11 to 24 June are counted in full. The totals of all time still hold the views from before the update.

## Edge cases

- A database user without the right to create tables: the dashboard says so, and totals are still counted.
- A page from a full page cache does not reach PHP, so its views are not counted.
- A doc read as Markdown is no view, see ADR 0045.
- A page that the browser loaded early counts when the reader opens it, see ADR 0046.

## Why

An owner needs to know what to write next. Sums for each day answer that, and they are no personal data. Leaving out the team is needed because on a small site the team opens the docs more often than the readers.

## Consequences and risks

- The numbers are lower than those of a service that counts every request.
- Deleting a doc does not delete its lines of the days; they no longer show up in a list.

## Recommendations

A site with a full page cache should leave the docs out of the cache, or read the numbers as a part.

## Known gaps

None found while verifying.

## Rules for agents

- Do count through `Analytics`, never with a query of your own.
- Do keep names, addresses and accounts out of both tables.
- Do not change `wedocs_views` by hand: it also decides "Most read".

## Related

ADR 0032, ADR 0039, ADR 0040, ADR 0042, ADR 0046, ADR 0055, ADR 0057, ADR 0058; [engagement](reference/engagement.md), [REST routes](reference/rest-routes.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
