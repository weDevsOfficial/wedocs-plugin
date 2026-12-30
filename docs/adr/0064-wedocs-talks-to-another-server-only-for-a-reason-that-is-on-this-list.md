---
id: wedocs-adr-0064
title: "weDocs talks to another server only for a reason that is on this list"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [privacy]
related: [wedocs-adr-0029, wedocs-adr-0041, wedocs-adr-0047, wedocs-adr-0052, wedocs-adr-0055, wedocs-adr-0057]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/Ai/Client.php
  - wedocs/includes/Services/Promotion.php
  - wedocs/includes/Appsero/Client.php
  - wedocs/includes/Appsero/Insights.php
  - wedocs/includes/Stores/HousekeepingStore.php
  - wedocs/src/admin/shared/components/WhatsNew.tsx
trade_off: "An owner can say what leaves the site, at the cost of a record for each new request."
risk: "A request that nobody knows about breaks a promise in the privacy text of a site."
last_verified: 2026-12-30
---

# weDocs talks to another server only for a reason that is on this list

Status: Accepted

## Summary

The pages of the docs load nothing from another server: no fonts, no scripts, no counter. In the admin there are a few cases, and each has a reason that an administrator can see.

## Context

Owners have to know which services a site talks to. Some sites are not allowed to talk to any. The rule has to be simple to check.

## Rule

- **[Free]** For readers: none. Icons, scripts and styles of weDocs come from the site itself.
- **[Free]** AI: a request to the provider that the owner has set up, when somebody asks for a text or a list of models, and when a reader asks for a summary that is not there yet: `free:includes/Services/Ai/Client.php::generate()` and `::models()`. Nothing is sent without a key.
- **[Free]** Offers: once a day the file with the current offer is read, when an administrator is in the admin area: `free:includes/Services/Promotion.php::latest()`. weDocs adds nothing about the site to the request. The filter `wedocs_show_promotional_notice` with `false` stops it.
- **[Third-party: WordPress]** WordPress writes its version and the address of the site into the header of the requests that a site sends. This holds for the file with the offer and for the AI providers, too.
- **[Free]** News: the window "What's new" loads a page of the service Headway, only when somebody opens it, and without the address of the site: `free:src/admin/shared/components/WhatsNew.tsx::WhatsNew`.
- **[Free]** The page "Premium" has a video. It loads from YouTube after a click on it.
- **[Free]** The small pictures of authors on the docs screen come from where WordPress has them, normally Gravatar. They are off when the site shows no avatars.
- **[Free]** Usage data: only after an administrator has agreed or sends a reason for switching off: ADR 0055.
- **[Free]** Links to the site of weDocs, to its docs and to the support open only with a click.
- **[Free]** Updates come from WordPress, as for every plugin of its directory.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `ai.providers.openai.api_key` and the keys of the others | Settings, AI Control | empty | Without a key no AI provider is asked |

## Worked example

A public office checks a new site. A reader opens docs, searches and votes: every request goes to the own server. An administrator opens the admin: one request asks for the current offer. The office returns `false` from `wedocs_show_promotional_notice`, leaves the keys empty and chooses "No thanks" for the usage data. After that only a click on "What's new" or on the video is left, and the pictures of authors that WordPress shows.

## Edge cases

- An embed that an author puts into a doc, such as a video, loads from its own site.
- A theme can load fonts from another server. That is not weDocs.
- The comments below a doc show pictures of their authors in the way WordPress does.
- A server without a way to the internet: the offer and the AI fail quietly, everything else works.
- An answer that is no list of texts is not shown as an offer.

## Why

A help centre is often the most visited part of a site. Keeping it free of other servers makes it fast and makes the privacy text short.

## Consequences and risks

- The Pro add-on can talk to more services. Its own records name them.
- A new library with a request of its own has to be found before it is used.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do add a new request to this list with the reason and the moment.
- Do ask before anything about the site is sent.
- Do not load a font, a script or a picture for readers from another server.

## Related

ADR 0029, ADR 0041, ADR 0047, ADR 0052, ADR 0055, ADR 0057; [AI](reference/ai.md), [engagement](reference/engagement.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
