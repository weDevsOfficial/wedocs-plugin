---
id: wedocs-adr-0053
title: "The address of an article holds its doc and its section and there is no archive"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: business-rule
areas: [docs, addresses]
related: [wedocs-adr-0021, wedocs-adr-0023, wedocs-adr-0028, wedocs-adr-0030, wedocs-adr-0045, wedocs-adr-0048]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Post_Types.php
  - wedocs/includes/Installer.php
  - wedocs/includes/Frontend/PageFrame.php
  - wedocs/includes/functions.php
  - wedocs/src/admin/features/docs/EntryDialog.tsx
  - wedocs/tests/test-security-hidden-doc-addresses.php
trade_off: "An address tells a reader where they are, at the cost that moving an article changes its address."
risk: "Changing the first part of the address breaks every link to the docs at once."
last_verified: 2026-12-30
---

# The address of an article holds its doc and its section and there is no archive

Status: Accepted (retroactive: documents existing code)

## Summary

A doc has the address docs/shop, a section docs/shop/payments, an article docs/shop/payments/refunds. The list of all docs is a normal page of the site that the owner chooses. WordPress makes no archive for docs.

## Context

The addresses are as old as weDocs, and search engines know them. WordPress builds them from the parents of a post.

## Rule

- **[Free]** The first part is `docs`, and the parts of the parents follow: `free:includes/Post_Types.php::register_post_type()`.
- **[Free]** There is no archive (`has_archive` is false). The docs home is the page of `general.docs_home`.
- **[Free]** At the first activation weDocs makes a page "Documentation" with the address `docs` and the shortcode in it, unless a page with the shortcode exists: `free:includes/Installer.php::maybe_create_docs_page()`.
- **[Free]** Tags have pages under `doc-tag`: `free:includes/Post_Types.php::register_taxonomy()`.
- **[Free]** The filter `wedocs_post_type` can change the first part and everything else of the post type. After that the addresses have to be built anew, by opening Settings, Permalinks in WordPress. An add-on can offer a setting for it.
- **[Free]** FAQ have no addresses.
- **[Free]** Quick edit changes the last part of an address and warns that old links may stop working.
- **[Free]** A draft has a preview through WordPress, for people who may edit it.
- **[Free]** On a site with plain addresses the path of a doc stands behind a question mark, as in ?docs=shop/payments. Everything but the `.md` addresses and `/llms.txt` works there.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.docs_home` | Settings, General | `0` | The page with the list of docs. The breadcrumb links to it |

## Worked example

"Refunds" is in the section "Payments" of "Shop": docs/shop/payments/refunds/. The editor moves it to the section "Orders". Its address is now docs/shop/orders/refunds/. A reader with the old address may be led on by WordPress, which looks for a post with a similar name, but nobody should count on that.

## Edge cases

- Two articles with the same name in different sections can have the same last part. In one section the second gets "-2".
- A page of the site with the address `docs` and the docs live side by side, because docs always have a second part.
- A closed doc answers "not found" at each of its addresses, also at the short one with the ID, without naming the real address.
- An author may use any script in an address. WordPress stores it in the coded form.

## Why

The path helps readers and search engines, and it comes from WordPress itself, so every other plugin understands it. A page in place of an archive can be designed, named and translated.

## Consequences and risks

- Moving a section with fifty articles changes fifty addresses. weDocs makes no redirects.
- Changing `docs` to another word breaks links from outside.

## Recommendations

Set redirects with a plugin for that when a much-read article moves.

## Known gaps

None found while verifying.

## Rules for agents

- Do use `get_permalink()` and never build an address from a slug.
- Do keep `docs`, `doc-tag` and the empty archive as they are.
- Do warn before a change that alters an address.

## Related

ADR 0021, ADR 0023, ADR 0028, ADR 0030, ADR 0045, ADR 0048; [docs and sections](reference/docs-and-sections.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
