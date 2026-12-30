---
id: wedocs-adr-0033
title: "The page of a doc has three looks that share one markup"
status: "Accepted"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: business-rule
areas: [single-doc, templates]
related: [wedocs-adr-0013, wedocs-adr-0014, wedocs-adr-0034, wedocs-adr-0035, wedocs-adr-0038, wedocs-adr-0052]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/DocTemplates.php
  - wedocs/includes/Frontend/Templates/ArticleTemplate.php
  - wedocs/includes/Frontend/Templates/Classic.php
  - wedocs/includes/Frontend/Templates/Reader.php
  - wedocs/includes/Frontend/Templates/Compact.php
  - wedocs/templates/doc-page.php
  - wedocs/src/frontend/styles/article-reader.css
  - wedocs/src/frontend/styles/article-compact.css
  - wedocs/tests/test-doc-templates.php
trade_off: "A look is a stylesheet on the same page, so themes and scripts keep working, at the cost that a look cannot add a part of its own without the filter for it."
risk: "Markup of its own for one look would break the scripts, the tests and the theme files that know the page."
last_verified: 2026-12-30
---

# The page of a doc has three looks that share one markup

Status: Accepted

## Summary

Classic, Reader and Compact are the looks of the page that weDocs draws for a doc. The setting chooses one for all docs. Reader is one calm column for long texts, Compact is small and dense for technical docs.

## Context

Up to 2.6.6 there was one look. Classic is that page with a new stylesheet. Owners who write long guides asked for more room for the text, and owners of technical docs for more text on the screen.

## Rule

- **[Free]** The looks are `classic`, `reader` and `compact`: `free:includes/Services/DocTemplates.php::articles()`. The default is `classic`. An add-on can add looks with the filter `wedocs_single_doc_templates`.
- **[Free]** `::article()` decides: the preview first, then the block that draws the page, then the setting. An unknown name counts as no choice.
- **[Free]** All three use the same markup, `free:templates/doc-page.php`. A look is a stylesheet for the class `wedocs-article--reader` or `wedocs-article--compact` of the body.
- **[Free]** Classic: the list of docs on the left, 230 to 300 pixels wide, and the article beside it.
- **[Free]** Reader: one column of up to 700 pixels. The list opens as a drawer from a bar that stays at the top. A line in the bar shows how far the reader is: `free:src/frontend/styles/article-reader.css`.
- **[Free]** Compact: type of 15 pixels, less room between things, a list of 248 pixels: `free:src/frontend/styles/article-compact.css`.
- **[Free]** On a window of up to 860 pixels every look opens the list as a drawer.
- **[Free]** Classic has no dark look. Reader and Compact have one, which the Pro add-on switches on.
- **[Free]** The setting applies when weDocs draws the page in PHP or with the block "weDocs Doc Page". A page made of single blocks or with Elementor has its own look, see ADR 0034.
- **[Free]** The names of three looks of the Pro add-on stand in the settings with a badge.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `templates.article` | Settings, Templates | `classic` | The look |
| `general.single_doc_template` | Settings, General | empty | Who draws the page at all |

## Worked example

The owner picks Reader in the settings and looks at the preview beside them, which shows a real article of the site. After "Save" every doc has the new look. One guide needs the list beside the text: on a block theme the owner opens it in the editor and chooses the template "Doc page: Classic" for this one doc.

## Edge cases

- The progress line of Reader needs a browser with scroll timelines. Others show the bar without it.
- A theme with a file `single-docs.php` in a folder `wedocs` draws its own page. It gets neither the look nor its stylesheet.
- Printing shows the text only, in all looks.

## Why

The class on the body and a second stylesheet are the smallest way to a new look. Print, search, votes and the scripts of other plugins find what they know. The three cover the usual wishes: known, quiet, dense.

## Consequences and risks

- A change of the markup of the page concerns all looks at once. Each needs a check at a wide and at a narrow window.
- CSS that a site has written for the page of 2.6.6 can need a change, since sizes and colours are new.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do write a new look as a class that extends `ArticleTemplate` with a stylesheet that loads after `wedocs-single-doc`.
- Do put a part above the doc with `top()`, not with a copy of the page.
- Do not read `templates.article` directly: ask `article()`.

## Related

ADR 0013, ADR 0014, ADR 0034, ADR 0035, ADR 0038, ADR 0052; [single doc page](reference/single-doc-page.md), [settings](reference/settings.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
