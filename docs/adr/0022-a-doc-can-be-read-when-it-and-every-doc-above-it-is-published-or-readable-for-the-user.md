---
id: wedocs-adr-0022
title: "A doc can be read when it and every doc above it is published or readable for the user"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [visibility, permissions]
related: [wedocs-adr-0021, wedocs-adr-0023, wedocs-adr-0024, wedocs-adr-0026, wedocs-adr-0050]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/DocAccess.php
  - wedocs/includes/Services/DocVisibility.php
  - wedocs/includes/Stores/DocStore.php
  - wedocs/tests/test-service-doc-visibility.php
  - wedocs/tests/test-doc-visibility.php
trade_off: "A closed doc closes everything in it without a change to the articles, at the cost of a look at every doc above for each read."
risk: "A list or a route that looks only at the status of the article shows content of a doc that its owner has closed."
last_verified: 2026-12-30
---

# A doc can be read when it and every doc above it is published or readable for the user

Status: Accepted

## Summary

Closing a doc closes everything in it. A reader can open an article only when the article and each doc above it is published, or when the reader has the right to read the ones that are not. Publishing the doc again brings everything back at once.

## Context

WordPress judges every post by its own status. An article stays "published" when its doc becomes a draft. weDocs therefore has a rule of its own that looks up the tree. It exists since 2.6.2.

## Rule

- **[Free]** `free:includes/Services/DocAccess.php::can_read()` judges one doc. It looks at the doc and at every doc above it. Each must have the status `publish`, or the user must have the right `read_post` for it.
- **[Free]** A doc for Dokan vendors, and everything below it, can be read only by vendors and by people who work on the docs: `::can_read_vendor_doc()`. The filter `wedocs_can_read_vendor_docs` can change the answer.
- **[Free]** `free:includes/Services/DocVisibility.php::hidden_ids()` answers for all docs at once, for pages and queries: everything below a doc that is not published and not readable for the user, and the docs for vendors.
- **[Free]** The answer is kept for each user during the request, until a post changes.
- **[Free]** The page of a closed article answers with the status 404, for visitors and for users who may not read it: `::hide_single_doc()`. The browser is told not to keep the answer.
- **[Free]** A read of one closed doc over `wp/v2/docs` answers with 401 for a visitor and 403 for a user, code `rest_forbidden`: `::guard_rest_item()`. The same holds for a comment on it.
- **[Free]** Nothing in the database changes when a doc is closed. The articles keep their status.
- **[Free]** The statuses that count as "in the list" are `publish`, `draft`, `pending`, `future` and `private`: `free:includes/Models/Doc.php::LISTED_STATUSES`.

## Settings that change it

None. The rule holds on every site.

## Worked example

"Handbook" is a doc with ten published articles. An editor switches "Handbook" to Draft. A visitor who opens one of the articles now gets the page "not found" with the status 404. The editor still sees it. The editor publishes "Handbook" again, and all ten articles answer with 200.

## Edge cases

- A private doc: administrators and editors read it and everything in it, because they have `read_private_docs`. Others get 404 for its articles.
- The author of a draft can read the draft, and with it the published articles below it.
- The content of a doc goes to Trash together with the doc, see ADR 0025.
- A feed or an embed of a closed doc is answered as a page that does not exist.
- A password does not close a doc. See ADR 0024.

## Why

An owner who hides a doc means the whole doc. Changing the status of each article would do that, too, but then nobody could say later which articles had been drafts before. Reading the tree keeps the old state and needs no cleaning up.

## Consequences and risks

- Each new list, search or route has to ask one of the two services. Asking WordPress for `publish` is not enough.
- The list of hidden docs grows with the number of unpublished docs that have content. It is built once for a user in a request.
- A page cache that keeps the page of an article does not know the rule. It has to be emptied when a doc is closed, as for every change of a status.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do use `can_read()` of `DocAccess` for one doc and `restrict_query_args()` of `DocVisibility` for a query.
- Do test a new list with a published article below a draft.
- Do not write another status into the articles when a doc is closed.
- Do not answer with a reason that names the closed doc.

## Related

ADR 0021, ADR 0023, ADR 0024, ADR 0026, ADR 0050; [docs and sections](reference/docs-and-sections.md), [REST routes](reference/rest-routes.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
