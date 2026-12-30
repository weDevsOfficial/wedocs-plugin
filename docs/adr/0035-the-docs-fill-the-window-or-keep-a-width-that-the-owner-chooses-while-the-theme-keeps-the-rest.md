---
id: wedocs-adr-0035
title: "The docs fill the window or keep a width that the owner chooses while the theme keeps the rest"
status: "Accepted"
version: 3.0.0
as_of: "free 86a00fd8"
scope: free
look: both
kind: business-rule
areas: [single-doc, docs-home, theme]
related: [wedocs-adr-0015, wedocs-adr-0033, wedocs-adr-0034, wedocs-adr-0036, wedocs-adr-0038, wedocs-adr-0060]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Frontend/PageFrame.php
  - wedocs/includes/Services/DocTemplates.php
  - wedocs/includes/Settings/TemplateFields.php
  - wedocs/tests/test-page-frame.php
trade_off: "Docs get the room they need in almost any theme, at the cost of rules in the page that reach into the wrappers of the theme."
risk: "A rule without a limit to the pages of docs would change the width of the whole site."
last_verified: 2026-12-30
---

# The docs fill the window or keep a width that the owner chooses while the theme keeps the rest

Status: Accepted

## Summary

The docs home and every doc take the whole width of the window by default. The owner can choose a width in pixels or the width of the theme. No other page of the site changes.

## Context

Themes give a page the width of a blog post, about 700 pixels. A doc with a list beside it does not fit in there. The setting is new in 3.0.0. Up to 2.6.6 the width was that of the theme.

## Rule

- **[Free]** `templates.width` is `full`, `custom` or `theme`: `free:includes/Services/DocTemplates.php::max_width()`. The default is `full`.
- **[Free]** `custom` uses `templates.max_width`: 1440 by default, from 600 to 3000 pixels. A smaller or larger number is brought to the limit.
- **[Free]** `theme` prints no rule at all.
- **[Free]** The rules are printed only on a doc and on the docs home: `free:includes/Frontend/PageFrame.php::start()`. The docs home is the page of `general.docs_home`, and every page with `[wedocs]` or the block "weDocs Docs Grid": `::is_docs_home()`.
- **[Free]** At full width the page of a doc reaches the edges of the window, without a frame and without round corners.
- **[Free]** The docs home reaches the edges, too, and its text keeps a distance of 20 to 50 pixels from them: `::BESIDE`. On a block theme it gets the class `alignfull`, unless the owner gave the block the width "wide": `::widen_shortcode()` and `::widen_block()`.
- **[Free]** When the settings leave out the header of the site and the title of the page, and the docs are the first thing on it, the room of the theme above them goes at full width: `::is_at_top()`. The Help Desk, Blueprint and Panel templates then touch the top of the window. The others keep a room of 12 to 40 pixels, and a block with the width "wide" keeps the room it has at its sides.
- **[Free]** Where a sidebar of the theme stands beside the docs, they keep to the room that the theme leaves: `::SIDEBARS`.
- **[Free]** The text of a doc without a list beside it keeps a width that can be read.
- **[Free]** The block template and Elementor have a width of their own. In the block template of weDocs it is 90 percent.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `templates.width` | Settings, Templates | `full` | `full`, `custom` or `theme` |
| `templates.max_width` | Settings, Templates | `1440` | 600 to 3000, only with `custom` |

## Worked example

A theme gives its content 640 pixels. The owner leaves "Full": on a window of 1920 pixels the list and the article fill the window. The owner picks "Custom" with 1200: the docs are 1200 pixels wide and stand in the middle. On a window of 1000 pixels they take all of it.

## Edge cases

- A shortcode inside a column or a group is as wide as that column.
- A theme can give its wrappers a fixed width or room at the sides. The rules take both away around the docs, but not around the header or a sidebar of the theme.
- A text of the page above the docs keeps the room of the theme. So does the room that the owner gave the block, or a section of Elementor.
- A value that somebody writes into the option by hand, such as 50, becomes 600.
- A preview shows the width that is being tried, before it is saved.

## Why

Most owners never look for such a setting, and the default has to be right for them. Printing the rules in the page keeps them away from every other page and lets the width be any number.

## Consequences and risks

- The rules use `!important`, since themes do. CSS of a site that sets the width of the docs needs the same.
- Themes differ. A theme with an unusual wrapper can need the choice "theme" and CSS of its own.

## Recommendations

None for 3.0.0.

## Known gaps

The rules were tested with 26 themes, not with all. A theme can print a part of its own above the docs that weDocs does not know, such as breadcrumbs.

## Rules for agents

- Do limit every new rule to the pages of docs, and keep it away from the header and the sidebars of the theme.
- Do test with a classic theme, a block theme and a theme with a sidebar.
- Do not set a width in the stylesheets of a template: the setting would lose.

## Related

ADR 0015, ADR 0033, ADR 0034, ADR 0036, ADR 0038, ADR 0060; [single doc page](reference/single-doc-page.md), [docs home and templates](reference/docs-home-and-templates.md), [settings](reference/settings.md).

_Verified against free `86a00fd8` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
