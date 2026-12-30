---
id: wedocs-adr-0057
title: "The browser of a reader keeps only what the reader did and nothing for tracking"
status: "Accepted"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: business-rule
areas: [privacy]
related: [wedocs-adr-0038, wedocs-adr-0040, wedocs-adr-0041, wedocs-adr-0046, wedocs-adr-0055, wedocs-adr-0064]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/src/frontend/list-handle.ts
  - wedocs/src/frontend/single-doc.ts
  - wedocs/includes/Stores/FeedbackStore.php
  - wedocs/templates/list-handle.php
  - wedocs/src/admin/shared/components/ViewSwitch.tsx
  - wedocs/src/admin/app/useMenuMode.ts
  - wedocs/includes/Services/Analytics.php
trade_off: "Comfort works without an account, at the cost that it stays on one device."
risk: "A new value in the browser without a look at this list can make a site need a consent that it does not ask for."
last_verified: 2026-12-30
---

# The browser of a reader keeps only what the reader did and nothing for tracking

Status: Accepted

## Summary

On the site weDocs stores three things in the browser: which docs somebody voted on, the width of the list, and how the list was scrolled. Each comes from something the reader did. There is no number for a visitor and no cookie for counting.

## Context

Owners in many countries have to say what their site stores. The list has to be short and true.

## Rule

- **[Free]** The cookie `wedocs_response` holds the IDs of docs on which the reader voted, for one week from the last vote: `free:includes/Stores/FeedbackStore.php::remember_vote()`. It is set after a vote only.
- **[Free]** `wedocs-doc-list-width` in the storage of the browser holds the width of the list beside an article. It is there only after the reader has moved the handle, and a double click removes it: `free:src/frontend/list-handle.ts::KEY`.
- **[Free]** `wedocs-doc-list` in the storage of the open tab holds which sections are open and how far the list is scrolled. It is gone with the tab: `free:src/frontend/single-doc.ts::LIST`.
- **[Free]** Views are counted on the server without a cookie: `free:includes/Services/Analytics.php::count_view()`.
- **[Free]** Blocks that need the Pro add-on can store more, for example the size of the letters. They draw nothing without it.
- **[Free]** In the admin the browser keeps the view of a screen, which menu is shown, how wide the panel is, which news were seen, the days of the dashboard and the set of icons used last.
- **[Free]** Everything works in a browser that stores nothing. The value then holds for the open page only.
- **[Free]** On the site of a shop with Dokan, the page "Docs" in the dashboard of a vendor folds the menu of Dokan, which keeps that in its own value.

## Settings that change it

None. The rule holds on every site.

## Worked example

A reader opens three articles, searches and goes away. The browser holds the state of the list in the open tab and no cookie of weDocs. Another reader votes on "Refunds": the cookie `wedocs_response` with the ID of this doc is there for a week.

## Edge cases

- WordPress itself sets cookies for a login, a comment or the password of a doc.
- Deleting the cookie does not allow a second vote, see ADR 0040.
- A reader who uses two browsers has two widths.

## Why

Each value answers a wish of the reader: do not ask me again, keep my list as it was. None of them helps the owner, so none is there without an action.

## Consequences and risks

- An owner can name the cookie in the privacy page with its purpose and its time.
- The server keeps more than the browser: hashes for six hours after a view and for 30 days after a vote, see ADR 0040 and ADR 0041.

## Recommendations

Name the cookie `wedocs_response` in the text about privacy.

## Known gaps

None found while verifying.

## Rules for agents

- Do put every new value for the browser into this record.
- Do wrap reading and writing in a try block: a browser can refuse both.
- Do not store anything before the reader did something.

## Related

ADR 0038, ADR 0040, ADR 0041, ADR 0046, ADR 0055, ADR 0064; [engagement](reference/engagement.md), [single doc page](reference/single-doc-page.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
