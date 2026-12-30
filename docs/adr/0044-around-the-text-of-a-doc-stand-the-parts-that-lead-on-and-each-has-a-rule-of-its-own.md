---
id: wedocs-adr-0044
title: "Around the text of a doc stand the parts that lead on and each has a rule of its own"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [single-doc]
related: [wedocs-adr-0021, wedocs-adr-0023, wedocs-adr-0027, wedocs-adr-0033, wedocs-adr-0052, wedocs-adr-0054, wedocs-adr-0063]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/templates/doc-page.php
  - wedocs/templates/doc-top.php
  - wedocs/templates/doc-label.php
  - wedocs/includes/Services/SingleDoc.php
  - wedocs/includes/Services/DocTree.php
  - wedocs/includes/functions.php
  - wedocs/assets/js/frontend.js
  - wedocs/src/blocks/DocNavigation
  - wedocs/src/blocks/Breadcrumb
  - wedocs/src/blocks/LastUpdated
  - wedocs/src/blocks/PrintButton
  - wedocs/tests/test-single-doc-rows.php
  - wedocs/tests/test-doc-tree-service.php
trade_off: "A reader always sees where they are and where to go, at the cost of many small parts around the text."
risk: "A part that asks only for published neighbours can lead into a doc that is closed."
last_verified: 2026-12-30
---

# Around the text of a doc stand the parts that lead on and each has a rule of its own

Status: Accepted (retroactive: documents existing code)

## Summary

Above the text stand the breadcrumb, the reading time, the date of the last change and the print button. Below it stand what is in the doc, its tags, "previous" and "next", the help link, the vote and the comments. Some can be switched off.

## Context

Most parts exist since the first versions. The reading time, the word above the title and the rows of articles are new in 3.0.0.

## Rule

- **[Free]** Breadcrumb: the home page, the docs home when one is set, every doc above, and the title of the page. Long titles on the way are cut after 25 letters, the title of the page itself is not: `free:includes/functions.php::wedocs_breadcrumbs()`. The filter `wedocs_doc_breadcrumb_trail` can change the way.
- **[Free]** Reading time: 200 words in a minute, or 500 letters in scripts without spaces, at least one minute: `free:includes/Services/SingleDoc.php::minutes()`.
- **[Free]** Print: the button is there while `general.print` is on, in windows of more than 860 pixels. It opens a window of its own and prints that: the title, the text, and at the end the name and the address of the site with "Powered by weDocs plugin for WordPress". Folded parts of the text are open on paper. When the browser blocks the window, it prints the page itself: `free:assets/js/frontend.js::printArticle()`.
- **[Free]** The word above the title is the first tag of the doc: `free:includes/Services/SingleDoc.php::label()`.
- **[Free]** The larger headings in the text, `h2` and `h3`, have a "#" beside them that is a link to this place on the page.
- **[Free]** "Previous" and "next" follow the order of the whole doc: the doc itself, a section, the articles in it, the next section. Only published ones count: `free:includes/Services/DocTree.php::neighbours()`.
- **[Free]** Comments show when `general.comments` is on, and the doc is open for comments or has some.
- **[Free]** The help link and the vote are the topics of ADR 0042 and ADR 0040.
- **[Free]** For search engines the page that PHP draws is marked as an article. The author and the dates are part of the line "Still stuck?", so they are there only while `general.email` is on.
- **[Free]** The blocks for these parts follow the same rules, with looks of their own. The block "Print Button" also keeps to `general.print`.
- **[Free]** The blocks for the list of contents, the contributors and social sharing are registered and draw nothing without the Pro add-on. The Elementor widget "Table of Contents" works in the free plugin. See ADR 0052.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.print` | Settings, General | `on` | The print button |
| `general.comments` | Settings, General | `off` | Comments below a doc |
| `general.email` | Settings, General | `on` | "Still stuck?" with the form |
| `general.helpful` | Settings, General | `on` | The vote |

## Worked example

The doc "Shop" has the sections "Start" and "Payments". "Start" holds "Install". On "Install" the breadcrumb reads "Home, Docs, Shop, Start, Install". "Previous" leads to "Start", "next" to "Payments". On "Shop" there is no "previous". On the last article of "Shop" there is no "next": the way ends with the doc.

## Edge cases

- A draft between two articles is passed over, together with what is below it.
- Two articles with the same place number follow each other by title.
- A doc whose parents form a circle, after a damaged import, has no "previous" and "next".
- A doc with a password has no reading time.
- With comments switched on, a doc that is closed for comments shows the ones it has.

## Why

The way through a doc is the same as the list beside it, so a reader who only clicks "next" sees all of it. Comments are off by default, because most docs do not want a discussion.

## Consequences and risks

- "Next" can lead into another section. This is on purpose.
- The date is that of the last save, also when only a typing error was corrected.

## Recommendations

None for 3.0.0.

## Known gaps

The block "Last Updated" writes the words " ago" and its first text in English on every site, while the PHP page is translated. An owner can change the text in the block and choose a date in place of the time that has passed.

## Rules for agents

- Do take neighbours from `neighbours()` of `DocTree`.
- Do ask the setting in every new way to draw a part.
- Do keep the class names of the page, since themes and scripts use them.

## Related

ADR 0021, ADR 0023, ADR 0027, ADR 0033, ADR 0052, ADR 0054, ADR 0063; [single doc page](reference/single-doc-page.md), [settings](reference/settings.md), [hooks](reference/hooks.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
