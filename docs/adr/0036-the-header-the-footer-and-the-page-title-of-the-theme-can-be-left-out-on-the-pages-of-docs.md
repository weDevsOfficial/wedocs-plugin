---
id: wedocs-adr-0036
title: "The header the footer and the page title of the theme can be left out on the pages of docs"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [single-doc, docs-home, theme]
related: [wedocs-adr-0030, wedocs-adr-0031, wedocs-adr-0034, wedocs-adr-0035, wedocs-adr-0051]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Frontend/PageFrame.php
  - wedocs/includes/Services/DocTemplates.php
  - wedocs/includes/Settings/TemplateFields.php
  - wedocs/tests/test-page-frame.php
trade_off: "A help centre can look like a site of its own without a theme for it, at the cost of a list of names that themes use for their header."
risk: "A part that is emptied after it was built leaves its scripts and windows on the page."
last_verified: 2026-12-30
---

# The header the footer and the page title of the theme can be left out on the pages of docs

Status: Accepted

## Summary

Three switches decide whether the docs show the header, the footer and the title of the page from the theme. All are on. They work on the docs home and on every doc, the title on the docs home only. The rest of the site is not touched.

## Context

Most looks of the docs home have a heading of their own, so the title of the page above it says the same twice. Some sites run their docs on an address of their own and do not want the menu of the shop there. The switches are new in 3.0.0.

## Rule

- **[Free]** The switches are `templates.site_header`, `templates.site_footer` and `templates.page_title`. Everything but `off` counts as on: `free:includes/Services/DocTemplates.php::part()`.
- **[Free]** They apply to a doc and to the docs home, as described in ADR 0035: `free:includes/Frontend/PageFrame.php::start()`. The title is left out on the docs home only.
- **[Free]** On a block theme the header and the footer are not built at all, so nothing in them adds a script or a window to the page: `::drop_part()`.
- **[Free]** The title of the page is taken out on a block theme by `::drop_title()`. Titles of other posts on the page stay.
- **[Free]** Where weDocs draws the page in PHP on a block theme, the same parts are left out by `::drop_template()`.
- **[Free]** On a classic theme a style hides them. The names of the parts in common themes and page builders are listed in `::SELECTORS`.
- **[Free]** The heading of the template is another thing: `templates.show_heading` and `templates.heading`, see ADR 0031.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `templates.site_header` | Settings, Templates | `on` | Header of the theme on the docs home and on docs |
| `templates.site_footer` | Settings, Templates | `on` | Footer of the theme on the docs home and on docs |
| `templates.page_title` | Settings, Templates | `on` | Title of the page above the list of docs |

## Worked example

The owner chooses Help desk and switches "Page title on the docs home" off. The page shows the band with "What do you need help with?" at the top, without the title "Documentation" above it. The page of a doc keeps the header of the theme, because that switch is still on.

## Edge cases

- A classic theme that uses other names for its header shows it all the same. The site needs one line of CSS.
- When the header of the page holds a picture, only the title is hidden and the picture stays.
- The admin bar of WordPress is no part of the header and stays.
- Without the header there is no menu. The breadcrumb still leads to the home page and to the docs home.

## Why

Not building a part is cleaner than hiding it, and a block theme allows that. A classic theme prints its header from a PHP file that weDocs cannot leave out, so hiding is the only way that works with all of them.

## Consequences and risks

- On a classic theme the hidden header is still in the source of the page, and its scripts run.
- A cart or a login that lives in the header is not on the docs when the header is off.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do add a new name to `SELECTORS` when a common theme needs it, and check that it hides nothing else.
- Do keep the switches away from pages that show no docs.
- Do not remove the header with a change to the files of the theme.

## Related

ADR 0030, ADR 0031, ADR 0034, ADR 0035, ADR 0051; [docs home and templates](reference/docs-home-and-templates.md), [single doc page](reference/single-doc-page.md), [settings](reference/settings.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
