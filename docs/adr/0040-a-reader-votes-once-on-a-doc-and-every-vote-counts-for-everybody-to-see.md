---
id: wedocs-adr-0040
title: "A reader votes once on a doc and every vote counts for everybody to see"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [feedback]
related: [wedocs-adr-0022, wedocs-adr-0041, wedocs-adr-0042, wedocs-adr-0057, wedocs-adr-0058]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/Voting.php
  - wedocs/includes/Stores/FeedbackStore.php
  - wedocs/includes/REST/FeedbackController.php
  - wedocs/includes/Ajax.php
  - wedocs/includes/functions.php
  - wedocs/includes/Frontend/FeedbackPart.php
  - wedocs/templates/content-feedback.php
  - wedocs/src/blocks/HelpfulFeedback
  - wedocs/tests/test-engagement-rest-routes.php
  - wedocs/tests/test-engagement-ajax-parity.php
trade_off: "Voting needs no account, at the cost that visitors behind one address share one vote for a doc."
risk: "A second way to vote that does not know the first one lets each reader vote twice."
last_verified: 2026-12-30
---

# A reader votes once on a doc and every vote counts for everybody to see

Status: Accepted

## Summary

Below an article stands "Was this article helpful to you?" with Yes and No. Everybody who may read the doc may vote, once. The numbers are kept with the doc and feed the dashboard.

## Context

Votes tell an owner which articles need work. The counters are as old as weDocs. Since 3.0.0 there is one service behind all ways to vote, and a new route.

## Rule

- **[Free]** A vote is `yes` or `no`. The numbers are the post meta `positive` and `negative`: `free:includes/Stores/FeedbackStore.php::COUNT_META`.
- **[Free]** The doc has to be published or private, and the reader must be able to read it. Else the answer is 404, 401 or 403: `free:includes/Services/Voting.php::allowed()`.
- **[Free]** One vote for each reader and doc. A second one is refused with "Sorry, we have already recorded your feedback!", over the route with the status 409: `::vote()`.
- **[Free]** A user is known by the account, in the post meta that starts with `wedocs_helpful_vote_user_` and in the user meta `wedocs_response`.
- **[Free]** A visitor is known by a cookie for one week and by the address of the internet connection for 30 days. The address is stored as a hash, not in plain text: `free:includes/functions.php::wedocs_record_anonymous_vote()`. The filter `wedocs_anonymous_vote_ttl` changes the time.
- **[Free]** One address may send 60 votes in an hour: `free:includes/Services/Voting.php::VOTES_PER_HOUR`.
- **[Free]** After a vote the widget "Was This Helpful" of Elementor can ask what was missing: `free:includes/Elementor/Widgets/WasThisHelpful.php`. A comment keeps up to 2000 letters, with the date and the address. The last 100 of a doc are kept: `free:includes/Services/Voting.php::COMMENT_LENGTH`, `free:includes/Stores/FeedbackStore.php::COMMENTS_KEPT`. One address may send 5 comments in an hour.
- **[Free]** The action `wedocs_helpful_feedback_voted` runs after each vote that was counted.
- **[Free]** The block "Helpful Feedback" can be set to ask for a login.
- **[Free]** Votes at the same moment from different readers are all counted: the store writes only onto the value that it has read, and tries again.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.helpful` | Settings, General | `on` | Shows the question on the page and in the block |

## Worked example

A visitor votes No on "Refunds". `negative` goes from 3 to 4, the page thanks the reader, and a cookie is set. The next day the visitor votes again. The vote is refused, `negative` stays at 4, and the visitor reads that the feedback was recorded already.

## Edge cases

- Several people behind one connection: only the first visitor can vote on a doc. Users with an account can still vote.
- Nobody can change or take back a vote.
- A doc in the list of docs of WordPress shows its numbers in the column "Votes", see ADR 0061.

## Why

Asking for a login would cost most of the votes. The cookie is polite, the address catches the rest, and the hash keeps the address of a voter private.

## Consequences and risks

- Deleting a doc deletes its votes.
- A comment holds the address of the reader's connection as it is. An owner who must not keep such addresses needs to know that.
- An owner sees the numbers. weDocs has no button to change them.

## Recommendations

None for 3.0.0.

## Known gaps

The widget "Was This Helpful" of Elementor shows even when `general.helpful` is off. The owner takes the widget out of the template.

## Rules for agents

- Do send every vote through `vote()` of `Voting`.
- Do keep the names of the meta and of the cookie: old votes live there.
- Do not print who voted.

## Related

ADR 0022, ADR 0041, ADR 0042, ADR 0057, ADR 0058; [engagement](reference/engagement.md), [REST routes](reference/rest-routes.md), [settings](reference/settings.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
