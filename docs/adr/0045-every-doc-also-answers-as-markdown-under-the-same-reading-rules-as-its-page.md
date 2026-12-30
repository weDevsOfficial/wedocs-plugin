---
id: wedocs-adr-0045
title: "Every doc also answers as Markdown under the same reading rules as its page"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [markdown, ai]
related: [wedocs-adr-0022, wedocs-adr-0023, wedocs-adr-0024, wedocs-adr-0041, wedocs-adr-0046, wedocs-adr-0053]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Frontend/MarkdownPages.php
  - wedocs/includes/Frontend/Markdown.php
  - wedocs/tests/test-markdown-pages.php
trade_off: "AI tools read the docs without guessing at the page, at the cost of a second answer for each doc."
risk: "A Markdown answer without the reading rules would hand out the text of a closed doc."
last_verified: 2026-12-30
---

# Every doc also answers as Markdown under the same reading rules as its page

Status: Accepted

## Summary

The address of a doc with `.md` at the end gives its text as Markdown. `/llms.txt` lists all docs of the site that a visitor can read. Nobody gets more than on the page. One switch turns both off.

## Context

AI tools and developers want plain text. A page holds a menu, buttons and scripts. The format `llms.txt` is a common way to name what a site offers. This is new in 3.0.0.

## Rule

- **[Free]** Three ways lead to the Markdown: the address with `.md`, a request that accepts `text/markdown`, and the link in the head of the page: `free:includes/Frontend/MarkdownPages.php::is_asked()`, `::print_link()`.
- **[Free]** WordPress finds the doc and all rules on reading run first. Then `free:includes/Services/DocAccess.php::can_read()` is asked once more: `free:includes/Frontend/MarkdownPages.php::send_doc()`.
- **[Free]** The text holds the title, the text as the page shows it, and a list of what is right below the doc. Scripts, forms and hidden parts are left out: `free:includes/Frontend/Markdown.php::from_html()`.
- **[Free]** A doc with a password answers 403 with one sentence.
- **[Free]** `/llms.txt` is the same for everybody: the docs that a visitor can read without a password, under the name of the site. Docs for vendors are not in it. It holds up to 2000 docs: `free:includes/Frontend/MarkdownPages.php::MOST`.
- **[Free]** `/llms.txt` answers only when the site has nothing else at that address: `::send_list()`.
- **[Free]** Search engines are told not to list the Markdown (`noindex`) and which page it belongs to (`canonical`).
- **[Free]** The answer to a user who is logged in, and one that was asked for by `Accept`, must not be kept by a cache.
- **[Free]** Reading Markdown is no view on the dashboard: `::skip_count()`.
- **[Free]** On a site with plain addresses, those with a question mark, there is no `.md` and no `/llms.txt`. A request for the page that accepts `text/markdown` is answered there, too.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.markdown` | Settings, General | `on` | Both the `.md` addresses and `/llms.txt` |

## Worked example

The page docs/shop/refunds/ has its Markdown at docs/shop/refunds.md. It starts with "# Refunds". A tool reads `/llms.txt`, finds "## Shop" with a line for each doc in it, and loads the ones it needs. The owner makes "Shop" private: its lines are gone from the list, and the `.md` address answers a visitor as "not found".

## Edge cases

- A page or a post with `.md` in its address is not touched. Only docs have the second answer.
- A preview, a feed or an embed is never answered as Markdown.
- A file `llms.txt` in the folder of the site, or a page with that name, wins.
- A block that draws nothing without JavaScript has no text in the Markdown.

## Why

The same address with another ending is easy to guess and easy to read. Letting WordPress find the doc means that every rule, also the one of another plugin, has run before weDocs answers.

## Consequences and risks

- A site that does not want AI tools to read its docs switches it off. The pages themselves stay public.
- A site with more than 2000 docs has a list that is not complete.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do keep the check with `can_read()` in front of the text.
- Do build the list as for a visitor.
- Do not add a value to the Markdown that the page does not show.

## Related

ADR 0022, ADR 0023, ADR 0024, ADR 0041, ADR 0046, ADR 0053; [single doc page](reference/single-doc-page.md), [settings](reference/settings.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
