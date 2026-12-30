---
id: wedocs-adr-0058
title: "Every open request has a limit for one address and a full limit answers 429"
status: "Accepted"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: business-rule
areas: [security, rest]
related: [wedocs-adr-0003, wedocs-adr-0039, wedocs-adr-0040, wedocs-adr-0041, wedocs-adr-0042, wedocs-adr-0047]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/RateLimiter.php
  - wedocs/includes/Stores/HousekeepingStore.php
  - wedocs/includes/functions.php
  - wedocs/includes/Services/Search.php
  - wedocs/includes/Services/Voting.php
  - wedocs/includes/Services/FeedbackMail.php
  - wedocs/includes/Services/Analytics.php
  - wedocs/includes/Services/Ai
  - wedocs/tests/test-engagement-rest-roles.php
  - wedocs/tests/test-ai-rest-roles.php
trade_off: "The site stays usable when somebody sends many requests, at the cost that people behind one address share a limit."
risk: "An open route without a limit can fill the database, the mailbox or the bill of an AI provider."
last_verified: 2026-12-30
---

# Every open request has a limit for one address and a full limit answers 429

Status: Accepted

## Summary

Readers can search, vote, write a message and ask for a summary without a login. Each of these has a number of requests that one internet address may send in a minute or an hour. After that the answer is "Too many requests. Please try again later.".

## Context

An open request costs the site something: a query, a row, a mail or money. 2.6.6 had limits for mails, comments and summaries. In 3.0.0 one service counts for all of them.

## Rule

- **[Free]** `free:includes/Services/RateLimiter.php::hit()` counts a request and refuses it when the number is reached. The code is `wedocs_rate_limited`, the status of a route 429, and `retry_after` holds the seconds to wait. Most of the older ajax actions answer with the sentence alone.
- **[Free]** The time runs from the first request. More requests do not make it longer.
- **[Free]** The address is the one that reaches the server: `free:includes/functions.php::wedocs_get_client_ip()`. The filter `wedocs_client_ip` can name another one. A header that the caller writes is never used by itself.
- **[Free]** Requests that need a login count for the user and not for the address.
- **[Free]** The limits stand in the services as constants. There is no setting for them.
- **[Free]** The counter is a transient that ends by itself. The address in its name is a hash.

| Request | Limit | Counted for |
|---|---|---|
| Searches of all kinds | 300 in a minute | address |
| Votes | 60 in an hour | address |
| Comments after a vote | 5 in an hour | address |
| Mail from the page of a doc | 5 in an hour | address |
| Mail from the widget "Need More Help" | 5 in an hour | address |
| Reading the most helpful docs | 300 in a minute | address |
| Making a summary, for readers | 5 in an hour | address |
| Views that are counted | 600 in an hour | address, silently |
| Searches that are counted | 120 in an hour | address, silently |
| Texts of the AI, summaries too | 60 in an hour | user, or address of a visitor |
| Asking a provider for its models | 60 in an hour | user |

## Settings that change it

None. The rule holds on every site.

## Worked example

A visitor sends five messages between 10:00 and 10:20. The sixth at 10:30 gets the status 429 with 1800 seconds to wait, since the hour began at 10:00. At 11:00 the visitor can write again.

## Edge cases

- Behind a proxy or a content network all readers can have one address. The first who search a lot take the limit of all. The site has to name the real address with the filter.
- Reading a summary that is stored has no limit, like reading a page.
- Counting for the dashboard stops without a word: the page works, and the numbers do not grow.
- An address that cannot be read counts as one common address.

## Why

A limit at the service holds for every way to it, also for the older ajax actions. The numbers are far above what a person does.

## Consequences and risks

- A school or a company with one address can meet the limit for mails.
- On a site with an object cache the counters live there.

## Recommendations

On a site behind a proxy, set `wedocs_client_ip` before the docs get many readers.

## Known gaps

None found while verifying.

## Rules for agents

- Do put a limit on every new request that works without a login.
- Do give each kind of request a name of its own, or share a name on purpose.
- Do not take the address from a header without a filter of the site.

## Related

ADR 0003, ADR 0039, ADR 0040, ADR 0041, ADR 0042, ADR 0047; [engagement](reference/engagement.md), [AI](reference/ai.md), [REST routes](reference/rest-routes.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
