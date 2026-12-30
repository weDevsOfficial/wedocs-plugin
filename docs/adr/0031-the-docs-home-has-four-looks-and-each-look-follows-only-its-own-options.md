---
id: wedocs-adr-0031
title: "The docs home has four looks and each look follows only its own options"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [docs-home, templates]
related: [wedocs-adr-0014, wedocs-adr-0030, wedocs-adr-0032, wedocs-adr-0035, wedocs-adr-0037, wedocs-adr-0052]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/DocTemplates.php
  - wedocs/includes/Frontend/Templates/HomeTemplate.php
  - wedocs/includes/Frontend/Templates/Cards.php
  - wedocs/includes/Frontend/Templates/HelpDesk.php
  - wedocs/includes/Frontend/Templates/Tiles.php
  - wedocs/includes/Frontend/Templates/Directory.php
  - wedocs/includes/Settings/TemplateFields.php
  - wedocs/tests/test-doc-templates.php
trade_off: "An owner chooses a finished look and a few switches, at the cost that a look cannot be mixed from parts."
risk: "An option that a template does not declare has no effect there, and an owner would search for the mistake."
last_verified: 2026-12-30
---

# The docs home has four looks and each look follows only its own options

Status: Accepted

## Summary

Cards, Help desk, Tiles and Directory are part of the free plugin. The settings choose one for the whole site, a page can choose another one. The settings show only the options that the chosen look follows.

## Context

Up to 2.6.6 there was one look, the cards. It is still the default, so an update changes nothing on the page. The others are new.

## Rule

- **[Free]** The looks are `cards`, `help-desk`, `tiles` and `directory`: `free:includes/Services/DocTemplates.php::homes()`. The default is `cards`. An add-on can add looks with the filter `wedocs_docs_home_templates`.
- **[Free]** `::home()` decides: the preview first, then the page, then the setting. A name that does not exist counts as no choice.
- **[Free]** `::OPTIONS` holds every option with its default. A template names the ones it follows in `options()`.
- **[Free]** Cards: each doc as a card with its sections, which open and close, and a link "View Details". It follows `icons` only. The number of columns comes from the page.
- **[Free]** Help desk: a coloured band with a heading, the search and links, and the docs as topics below it. Its parts are the topic of ADR 0032.
- **[Free]** Tiles: each doc as a heading with its text, and its sections as small tiles with an icon and the number of articles. Heading: "Browse the docs by topic".
- **[Free]** Directory: the docs from A to Z under their letters, with a bar of letters to jump to. Heading: "All docs from A to Z". Accents and signs at the start of a title do not count for the letter. Titles that then start with a number, or have no letter or number at all, stand under "#", which comes first. With one letter there is no bar.
- **[Free]** Columns are a number from 2 to 4, 3 by default, for Help desk, Tiles and Directory.
- **[Free]** The heading can be written in the settings or on the page, and it can be switched off.
- **[Free]** The short text of a doc is up to 16 words, from its excerpt, else from the start of its text: `free:includes/Services/DocsHome.php::summary()`.
- **[Free]** Cards has no dark look: `free:includes/Frontend/Templates/Cards.php::has_dark()`. The light and dark switch itself needs the Pro add-on.
- **[Free]** The names of five looks of the Pro add-on stand in the settings with a badge and cannot be chosen, see ADR 0052.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `templates.home` | Settings, Templates | `cards` | The look |
| `templates.show_heading`, `templates.heading` | Settings, Templates | `on`, empty | The line above the docs, not in Cards |
| `templates.columns` | Settings, Templates | `3` | 2 to 4, not in Cards |
| `templates.icons` | Settings, Templates | `on` | Icons of the docs |
| `templates.text` | Settings, Templates | `on` | Short text, in Help desk and Tiles |
| `templates.count` | Settings, Templates | `on` | Number of articles, not in Cards |

## Worked example

The site has 60 docs. The owner chooses Directory with 4 columns. "Élan" stands under E, "2FA" under "#" and "“Quotes”" under Q. A reader clicks "M" in the bar and lands on the docs with M.

## Edge cases

- With `paginate`, Directory sorts the docs of one page. The bar shows the letters of that page.
- On a narrow window every look has fewer columns than the setting says.
- A site that used a look of the Pro add-on and turns the add-on off shows Cards. The setting stays stored and works again with the add-on.
- Two docs with the same title stand beside each other. Nothing merges them.

## Why

A finished look needs no knowledge of design. Declaring the options per look keeps the settings short: an option that has no effect is not shown.

## Consequences and risks

- A new option needs three places: the list of defaults, the template that follows it and the field in the settings.
- The option `articles` (1 to 8) has a default in the code and no template of the free plugin uses it. It is there for add-ons.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do name an option in `options()` of the template before you read it.
- Do keep `cards` as the first and default look.
- Do not take an unknown template as an error: fall back.

## Related

ADR 0014, ADR 0030, ADR 0032, ADR 0035, ADR 0037, ADR 0052; [docs home and templates](reference/docs-home-and-templates.md), [settings](reference/settings.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
