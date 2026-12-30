---
id: wedocs-adr-0046
title: "The browser may load the next doc before the click and that load changes nothing"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [single-doc, speed]
related: [wedocs-adr-0041, wedocs-adr-0045, wedocs-adr-0053, wedocs-adr-0057]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Frontend/Prerender.php
  - wedocs/includes/Services/Analytics.php
  - wedocs/includes/REST/AnalyticsController.php
  - wedocs/src/frontend/styles/single-doc.css
  - wedocs/src/frontend/single-doc.ts
  - wedocs/tests/test-engagement-views.php
trade_off: "The next doc is there at the moment of the click, at the cost of some pages that are loaded and never read."
risk: "A link that does something when it is opened would do it while the pointer rests on it."
last_verified: 2026-12-30
---

# The browser may load the next doc before the click and that load changes nothing

Status: Accepted

## Summary

When the pointer rests on a link to a doc, the browser gets the page ready. The click then shows it at once. Links that could change something are left out. A page that was only loaded early is not counted as a view.

## Context

Docs are read one after the other, and each page used to load anew. Browsers have rules for loading ahead, called speculation rules. A browser that does not know them follows the link as always. This is new in 3.0.0.

## Rule

- **[Free]** `free:includes/Frontend/Prerender.php::print_rules()` prints the rules in the footer. The browser acts when the pointer rests on a link, not for every link of the page.
- **[Free]** On every page of the site: links to the docs and to the docs home, `::addresses()`, and links inside the parts of weDocs or in an element with the class `wedocs-prerender`: `::ASKED_FOR`.
- **[Free]** On the page of a doc also the list, the other docs, the rows of articles, "previous" and "next": `::LINKS`.
- **[Free]** Left out are addresses with a question mark, the admin area, feeds, `.md` addresses, and links that open a new tab, jump on the page, download a file, or have `nofollow`: `::LEFT_OUT`. The classes `no-prerender` and `no-prefetch` leave out a link or a whole part.
- **[Free]** The filter `wedocs_prerender_docs` with `false` switches it off.
- **[Free]** The view of a page that was loaded early is counted when the reader sees it, through `POST /wedocs/v1/analytics/view`: `::print_count()`.
- **[Free]** Pages fade into each other only when the reader has not asked for less motion.

## Settings that change it

None. The rule holds on every site.

## Worked example

A reader rests the pointer on "Refunds" for a moment. The browser loads the page in the background. The click shows it without waiting, and one view is counted. Another reader moves on without a click: the page is thrown away, and no view is counted.

## Edge cases

- Links that open in a new tab cannot be loaded early. A site with `templates.new_tab` on has no early pages from its docs home.
- A site with plain addresses has a question mark in each, so only the links on the page of a doc are loaded early.
- Data saving in the browser switches it off.
- The list beside the article keeps its place from one page to the next, see ADR 0038.

## Why

The time between resting on a link and clicking it is often enough to load a page. The rules of the browser need no script of weDocs, and they know when to stop.

## Consequences and risks

- The server answers some pages that nobody reads. On a very small host the filter can switch that off.
- Services that count visits by themselves have to know about early pages. Most do.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do put `no-prerender` on a link that does something when it is opened.
- Do count or store nothing while a page is loaded early.
- Do not add links that lead to something else than the docs to the rules. Links to docs inside a text are covered already.

## Related

ADR 0041, ADR 0045, ADR 0053, ADR 0057; [single doc page](reference/single-doc-page.md), [REST routes](reference/rest-routes.md), [hooks](reference/hooks.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
