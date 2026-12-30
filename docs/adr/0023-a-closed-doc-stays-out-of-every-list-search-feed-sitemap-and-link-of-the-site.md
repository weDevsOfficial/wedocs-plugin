---
id: wedocs-adr-0023
title: "A closed doc stays out of every list search feed sitemap and link of the site"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [visibility, permissions]
related: [wedocs-adr-0022, wedocs-adr-0024, wedocs-adr-0039, wedocs-adr-0044, wedocs-adr-0045, wedocs-adr-0050]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/DocVisibility.php
  - wedocs/includes/Frontend.php
  - wedocs/includes/API.php
  - wedocs/includes/Services/DocsHome.php
  - wedocs/includes/Frontend/MarkdownPages.php
  - wedocs/tests/test-doc-visibility.php
  - wedocs/tests/test-service-doc-visibility.php
trade_off: "Readers never see a link that leads to nothing, at the cost of one more condition in every query for docs."
risk: "One list without the rule tells visitors the title of a doc that the owner has closed."
last_verified: 2026-12-30
---

# A closed doc stays out of every list search feed sitemap and link of the site

Status: Accepted

## Summary

What a reader cannot open does not show up anywhere: not in a list, not in the search, not in a feed, not in the sitemap and not behind "next". This is true for docs that are not published and for everything below them.

## Context

WordPress prints docs in many places. Each has a hook of its own. The rule of ADR 0022 is one rule, so one class puts it into all of these places.

## Rule

- **[Free]** `free:includes/Services/DocVisibility.php::restrict_query_args()` takes the closed docs out of a query. A list of wanted IDs that becomes empty finds nothing, not everything.
- **[Free]** Lists that show a tree, such as the one beside an article, start at a doc and go down over published ones. They never reach what is below a closed doc.
- **[Free]** Search, archives, tag pages and feeds of the site: `::exclude_from_main_query()` on `pre_get_posts`, after the search of weDocs has narrowed the query.
- **[Free]** The lists of `wp/v2/docs`: `::exclude_from_rest_query()`. The search route of WordPress: `::exclude_from_rest_search()`.
- **[Free]** The sitemap of WordPress is always built as for a visitor, whoever asks for it: `::exclude_from_sitemap()`.
- **[Free]** Comments: `::exclude_comments_from_rest()` for the REST lists and `::exclude_comments_from_feed()` for the feed. The page of a doc, open or closed, prints no link to its comments feed: `free:includes/Frontend.php::hide_doc_comments_feed_link()`.
- **[Free]** Embeds on other sites get no title and no link of a closed doc. The answer is that of a visitor: `free:includes/Services/DocVisibility.php::exclude_from_oembed()`.
- **[Free]** The docs home asks `DocAccess` for every doc, section and article before it counts pages: `free:includes/Services/DocsHome.php::readable()`.
- **[Free]** The links "next" and "previous" lead only to published docs: `free:includes/Services/DocTree.php::reading_order()`. In the REST answer of a doc, `free:includes/API.php::set_pagination()` passes over closed ones.
- **[Free]** The list for AI tools, `/llms.txt`, holds only what a visitor can read: `free:includes/Frontend/MarkdownPages.php::all()`.
- **[Free]** Docs for vendors are not on the docs home, for nobody: `free:includes/Stores/DocListStore.php::docs()`. The search and the tag pages show them only to people who have `edit_docs`: `free:includes/Services/DocVisibility.php::unlisted_ids()` and `free:includes/Frontend.php::exclude_vendor_docs()`. Vendors find them in their dashboard, see ADR 0050.
- **[Free]** The blocks keep to the same rule, also when their author chose a doc by its number: `free:tests/test-security-blocks-hidden-docs.php` draws each of them for a visitor.

## Settings that change it

None. The rule holds on every site.

## Worked example

The doc "Beta" is private and holds the published article "Beta keys". A visitor searches for "beta": no result. The sitemap has no line for "Beta keys". The tag page of a tag that "Beta keys" carries leaves it out. An editor who uses the search page of the site finds both. The search window finds only "Beta keys" for the editor, because it looks at published docs only, see ADR 0039.

## Edge cases

- An editor who opens the sitemap gets the same file as a visitor.
- A query in the admin area of WordPress is not touched, so the list of posts there shows everything the user may edit.
- An add-on or theme that lists docs with a query of its own passes the arguments through `restrict_query_args()`. weDocs takes the docs for vendors out of it by itself.
- A scheduled doc is not published yet. It and what is below it stays closed until its date.

## Why

A title can say as much as a text. A link that answers with 404 is a dead end for readers and for search engines. One class for all places means that a new kind of closed doc, such as the ones for vendors, had to be added once.

## Consequences and risks

- A new place that prints docs needs the rule, too. The tests in `free:tests/test-doc-visibility.php` go through the places one by one.
- The rule is part of the sitemap of WordPress, with the hook `wp_sitemaps_posts_query_args`. An SEO plugin that writes a sitemap of its own has settings of its own for docs.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do pass the arguments of a new query for docs through `restrict_query_args()` of `DocVisibility`.
- Do judge a file that everybody gets, such as a sitemap, as user 0.
- Do not take closed docs out after the query: the number of pages would be wrong.

## Related

ADR 0022, ADR 0024, ADR 0039, ADR 0044, ADR 0045, ADR 0050; [docs and sections](reference/docs-and-sections.md), [REST routes](reference/rest-routes.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
