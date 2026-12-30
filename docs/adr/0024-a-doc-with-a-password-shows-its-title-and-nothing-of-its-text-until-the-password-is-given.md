---
id: wedocs-adr-0024
title: "A doc with a password shows its title and nothing of its text until the password is given"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [visibility]
related: [wedocs-adr-0022, wedocs-adr-0039, wedocs-adr-0045, wedocs-adr-0046, wedocs-adr-0047]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/DocsHome.php
  - wedocs/includes/Services/SearchExcerpt.php
  - wedocs/includes/Services/SingleDoc.php
  - wedocs/includes/Frontend/MarkdownPages.php
  - wedocs/includes/Services/Ai/Summary.php
  - wedocs/includes/Stores/DocListStore.php
  - wedocs/includes/Frontend.php
trade_off: "Readers see that a protected doc exists and can ask for the password, at the cost that its title is public."
risk: "A new place that prints a part of the text gives away what the password protects."
last_verified: 2026-12-30
---

# A doc with a password shows its title and nothing of its text until the password is given

Status: Accepted

## Summary

The password is the one of WordPress, set for one post in the editor. The title of the doc stays in the lists. On its page the text and everything made from the text stays away until the reader has typed the password. Lists and search results show no text of it at all.

## Context

A doc can carry a password like every post. weDocs prints pieces of the text in many places: cards, rows, search results, the summary, the Markdown answer. Each of them has to respect the password.

## Rule

- **[Free]** The page shows the password form of WordPress in place of the text. The title, the tags, the list of what is below the doc and the links to its neighbours stay: `free:templates/doc-page.php`.
- **[Free]** The short text of a doc in a list is empty, also after the password was given: `free:includes/Services/DocsHome.php::summary()`.
- **[Free]** A search result has no text when the doc, or any doc above it, has a password, whether it was given or not: `free:includes/Services/SearchExcerpt.php::around()`.
- **[Free]** The reading time is 0 and is not printed: `free:includes/Services/SingleDoc.php::minutes()`.
- **[Free]** "Most read", "Trending articles" and "Recently updated" leave out docs with a password: `free:includes/Stores/DocListStore.php::open_articles()`.
- **[Free]** The Markdown answer has the status 403 and says "This doc asks for a password.": `free:includes/Frontend/MarkdownPages.php::send_doc()`. `/llms.txt` does not list the doc or what is below it: `::all()`.
- **[Free]** The AI summary cannot be read until the password was given. Who may edit the doc reads it at once: `free:includes/Services/Ai/Summary.php::can_read()`.
- **[Free]** The data for search engines carries no description of the doc: `free:includes/Templates/SingleDocTemplate.php::output_article_schema()`.
- **[Free]** The preview of a template never picks a doc with a password as its sample: `free:includes/Stores/DocListStore.php::sample_article()`.
- **[Free]** A password covers its own doc only. Sections and articles below it keep their own setting, and their pages open.

## Settings that change it

None. The rule holds on every site.

## Worked example

"Price list" has a password and an article "Discounts" below it without one. On the docs home "Price list" shows with its title and without a text. Its page asks for the password. The page of "Discounts" opens for everybody. A search for "discount" finds "Discounts" and shows no text under the title, because the doc above it has a password.

## Edge cases

- WordPress remembers the password in a cookie of the browser. After that the reader sees the text, the reading time and the summary on the page of the doc.
- The search of WordPress leaves a post with a password out for visitors who are not logged in.
- An owner who wants to close the whole branch uses the status Private, see ADR 0022.

## Why

The password is a wish of the owner about the text. The title is needed, since a reader has to find the place where the password goes. The stricter rule for search results is on purpose: a result shows words out of the text, and an owner who protects a doc often means what is in it, too.

## Consequences and risks

- A doc with a password still has its place in "next" and "previous" and in the list beside the article.
- Each new part that prints text has to call `post_password_required()`.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do check `post_password_required()` before you print anything that comes from the text.
- Do leave docs with a password out of lists that recommend something to read.
- Do not treat a password as a way to close a whole tree.

## Related

ADR 0022, ADR 0039, ADR 0045, ADR 0046, ADR 0047; [docs and sections](reference/docs-and-sections.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
