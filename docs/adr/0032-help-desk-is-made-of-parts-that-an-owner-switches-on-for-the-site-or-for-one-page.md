---
id: wedocs-adr-0032
title: "Help desk is made of parts that an owner switches on for the site or for one page"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [docs-home, templates]
related: [wedocs-adr-0022, wedocs-adr-0024, wedocs-adr-0030, wedocs-adr-0031, wedocs-adr-0041]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Frontend/Templates/HelpDesk.php
  - wedocs/includes/Services/DocsHome.php
  - wedocs/includes/Stores/DocListStore.php
  - wedocs/includes/Services/DocTemplates.php
  - wedocs/src/blocks/DocsGrid/TemplateEdit.js
  - wedocs/tests/test-doc-templates.php
trade_off: "One look serves a small help centre and a large one, at the cost of more switches than the other looks have."
risk: "A part that ignores the list of docs of the page would show articles of a product that the page is not about."
last_verified: 2026-12-30
---

# Help desk is made of parts that an owner switches on for the site or for one page

Status: Accepted

## Summary

Help desk is a band with a question, a search field and links, and below it groups of cards. The owner chooses the groups: trending articles, recently updated articles, docs and sections. Every group shows only what belongs to the docs of the page and what the reader may read.

## Context

A help centre has two kinds of readers: those who search and those who look around. Help desk puts the search first. The parts "Trending articles", "Recently updated", "Browse by product", "Browse by category" and the dark background are the newest ones.

## Rule

- **[Free]** The band holds the heading ("What do you need help with?" by default), the search field when `general.enable_search` is on, and four links under "Most read": `free:includes/Frontend/Templates/HomeTemplate.php::data()`.
- **[Free]** The pattern behind the band is made of the icons of the docs, 40 of them. It is there only when at least one doc has an icon to show.
- **[Free]** "Trending articles" shows up to ten articles with the most views as cards: `free:includes/Frontend/Templates/HelpDesk.php::CARDS`. While it is on, the links in the band are gone.
- **[Free]** "Recently updated" shows up to ten articles in the order of their last change.
- **[Free]** "Browse by product" is the list of the docs, each with icon, short text and number of articles. The name stands above the list only when another group is on the page.
- **[Free]** The dark background puts the list of docs on a dark band.
- **[Free]** "Browse by category" shows the sections of the listed docs as cards. When the page lists several docs, each card names its doc. A section without an icon has a folder.
- **[Free]** Articles in these groups are docs with a parent, so a section can be one of them. Docs with a password are left out.
- **[Free]** The groups keep to `include` and `exclude` of the page: `free:includes/Services/DocsHome.php::within()`.
- **[Free]** `::popular()` reads five times as many as it needs, because the reader may not be allowed to read each.
- **[Free]** A page can switch the heading, the trending and the updated articles, the products, the dark background and the categories on or off for itself, in the shortcode or in the block: `free:includes/Services/DocTemplates.php::OWN`. The four links and the pattern follow the settings on every page.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `templates.popular` | Settings, Templates | `on` | Four links in the band |
| `templates.pattern` | Settings, Templates | `on` | Icons behind the band |
| `templates.trending` | Settings, Templates | `off` | Ten cards in place of the links |
| `templates.recent` | Settings, Templates | `off` | Ten cards |
| `templates.products` | Settings, Templates | `on` | The list of docs |
| `templates.dark_topics` | Settings, Templates | `off` | Dark band behind the list of docs |
| `templates.categories` | Settings, Templates | `off` | Sections as cards |

## Worked example

A shop has the docs "Plugin A" and "Plugin B". The page for A has `[wedocs template="help-desk" include="12" trending="on" categories="on" products="off"]`. It shows the ten most read articles of A and the sections of A. No card names a doc, because the page lists one doc. Nothing of B is on the page.

## Edge cases

- A new site has no views yet. "Most read" and "Trending articles" stay away until there are some.
- With products and categories off, there are no numbers for further pages, since nothing on the page is a list of docs.
- A group without cards is not drawn, and neither is its name.
- A new view changes the order of "Trending articles" at the next load of the page. A page cache shows the old order until it is emptied.

## Why

"Trending" replaces the links because both show the same thing. The groups follow the docs of the page, since a page for one product is the most common reason to use `include`.

## Consequences and risks

- "Trending" means the most views of all time, not of the last days.
- Each group costs a query, whatever the number of docs.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do pass `include` and `exclude` on to every query of a new group.
- Do count a new part in `DocTemplates::OWN` when a page may switch it.
- Do not draw the name of an empty group.

## Related

ADR 0022, ADR 0024, ADR 0030, ADR 0031, ADR 0041; [docs home and templates](reference/docs-home-and-templates.md), [settings](reference/settings.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
