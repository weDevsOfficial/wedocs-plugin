---
id: wedocs-adr-0050
title: "A doc can be for Dokan vendors only and then shows in their dashboard and nowhere else"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [dokan, visibility]
related: [wedocs-adr-0021, wedocs-adr-0022, wedocs-adr-0023, wedocs-adr-0026, wedocs-adr-0039]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Dokan/VendorDashboard.php
  - wedocs/includes/Services/DocAccess.php
  - wedocs/includes/Services/DocVisibility.php
  - wedocs/includes/Services/DocTree.php
  - wedocs/includes/Frontend.php
  - wedocs/includes/Post_Types.php
  - wedocs/templates/vendor-docs.php
  - wedocs/templates/vendor-single-doc.php
  - wedocs/tests/test-vendor-dashboard.php
trade_off: "A marketplace can write for its vendors in the same place as for its customers, at the cost of one more rule in every list."
risk: "A list without the rule shows customers what is meant for vendors."
last_verified: 2026-12-30
---

# A doc can be for Dokan vendors only and then shows in their dashboard and nowhere else

Status: Accepted (retroactive: documents existing code)

## Summary

On a marketplace with Dokan the owner can mark a doc as "only for vendors". Customers cannot open it and never see it. Vendors read it in their dashboard. The free plugin lists one such doc there.

## Context

Vendors have questions that customers should not see, such as fees. The mark has been there since 2.3.0.

## Rule

- **[Third-party: Dokan]** The setting "Show Docs in Vendor Dashboard" stands in the general settings of Dokan and is off. Switched on, the dashboard of a vendor has the entry "Docs": `free:includes/Dokan/VendorDashboard.php::add_docs_vendor_dashboard_menu()`.
- **[Free]** The mark is the post meta `_is_vendor_doc` with the value 1: `free:includes/Stores/DocStore.php::VENDOR_META`. Only users with `edit_docs` can set it.
- **[Free]** The mark belongs to the whole doc. Sections and articles take it over when it changes and when they move, also drafts and what is in Trash: `free:includes/Services/DocTree.php::spread_vendor_flag()`, `::take_vendor_flag()`.
- **[Free]** Who may read: vendors, administrators and people who work on the docs: `free:includes/Services/DocAccess.php::can_read_vendor_doc()`. Everybody else gets "not found".
- **[Free]** No list and no search of the site shows the doc, not even to a vendor. The place for vendors is their dashboard. People with `edit_docs` can open it and find it with the search of the docs home. The docs home itself leaves it out for them, too.
- **[Free]** The dashboard lists published docs with the mark. Without the Pro add-on it is the first one: `free:templates/vendor-docs.php`. The admin offers the mark for a second doc only with the Pro add-on.
- **[Free]** A doc opens inside the dashboard: `free:templates/vendor-single-doc.php`. The search there finds vendor docs only: `free:includes/Services/Search.php::vendor_modal_docs()`.
- **[Free]** Whether a doc has the mark is told only to people who work on the docs: `free:includes/Services/DocVisibility.php::hide_vendor_flag()`.

## Settings that change it

None. The rule holds on every site.

## Worked example

The owner writes the doc "Fees", opens its menu and chooses "Only for vendors". A customer who has the link gets the page "not found". The search of the shop finds nothing. A vendor opens the dashboard, clicks "Docs" and reads "Fees". The owner chooses "Not only for vendors": the doc is public again, with all its articles.

## Edge cases

- Dokan is switched off later: the mark stays, and the doc stays closed for customers. The menu of the doc still offers to take the mark away.
- An article that is moved from a vendor doc into a public one becomes public.
- A vendor who has the link can open the page of the doc on the site, too.
- An import without the mark on a section: the section is still closed, because the doc above it has the mark.

## Why

A mark on the doc and not on each article keeps the rule simple. Keeping vendors' lists apart prevents a shop page from showing two kinds of help to somebody who is both a customer and a vendor.

## Consequences and risks

- The dashboard shows up to ten sections of a doc in its list. The page of the doc shows all.
- Docs that got the mark while the Pro add-on was active stay closed without it, but only the first is listed.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do ask `is_for_vendors()` of `DocAccess`, which looks at the docs above, too.
- Do add `wedocs_include_vendor_docs` to a query that has to see every doc, such as a move or a delete.
- Do not show the mark to readers.

## Related

ADR 0021, ADR 0022, ADR 0023, ADR 0026, ADR 0039; [docs and sections](reference/docs-and-sections.md), [REST routes](reference/rest-routes.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
