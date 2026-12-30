---
id: wedocs-adr-0037
title: "The colours of the docs follow a pick or the theme and the text on them stays readable"
status: "Accepted"
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
kind: business-rule
areas: [single-doc, docs-home, theme]
related: [wedocs-adr-0015, wedocs-adr-0031, wedocs-adr-0033, wedocs-adr-0035, wedocs-adr-0052, wedocs-adr-0054]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Frontend/Colors.php
  - wedocs/includes/Services/DocTemplates.php
  - wedocs/includes/Settings/TemplateFields.php
  - wedocs/includes/functions.php
  - wedocs/src/frontend/styles/colors.css
trade_off: "Any colour can be picked and still be read, at the cost that a shade on the page can differ from the pick."
risk: "Printing a picked colour without the check gives white text on yellow."
last_verified: 2026-12-30
---

# The colours of the docs follow a pick or the theme and the text on them stays readable

Status: Accepted

## Summary

Buttons, links and the open entry of the list have one main colour. Without a choice it is a blue. The free plugin can take the colour of the theme. weDocs makes a text darker, or black in place of white, until it can be read.

## Context

Owners want the docs in the colour of their brand. Many brand colours are too light for text on white. The rules for readable text ask for a contrast of 4.5 to 1.

## Rule

- **[Free]** All colours on the site are CSS variables that start with `--wedocs-fe-`. Their defaults stand in `free:src/frontend/styles/colors.css`. A site can set them in its own CSS.
- **[Free]** The default colour is `#2563eb` where text stands on it or where it is text: `free:includes/Frontend/Colors.php::READABLE_DEFAULT`.
- **[Free]** The contrast has to be 4.5 or more: `::READABLE`. White text on a colour turns black when white cannot be read: `::text_on()`. A colour that is used as text gets darker in steps of 5 percent: `::darken()`.
- **[Free]** With `templates.theme_color` on, the docs take the colour of the theme: `::of_theme()`. It reads the background of the buttons, then the palette entries `primary`, `accent`, `accent-1` and `brand`. A colour that cannot be seen on white is passed over.
- **[Free]** The filter `wedocs_theme_color` can name the colour for a theme that keeps it elsewhere.
- **[Free]** When no colour can be read from the theme, the switch cannot be used, and the settings say "weDocs cannot read a colour from your theme.".
- **[Free]** The colour of the theme wins over colours that an add-on has picked: `free:includes/Services/DocTemplates.php::use_theme_color()` runs last on `wedocs_search_modal_active_colors`.
- **[Free]** Picking single colours in the settings needs the Pro add-on.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `templates.theme_color` | Settings, Templates | `off` | Take the colour of the theme |

## Worked example

A theme has bright yellow buttons. The owner switches the colour of the theme on. The search button of the docs is yellow with black text, because white on yellow cannot be read. A link in the text is a dark yellow-brown: the same colour, made darker until it has the contrast.

## Edge cases

- Black and white themes: a white button is passed over, and the next entry of the palette is used.
- A colour with transparency is read as it looks on a white page.
- `#32373c`, the grey that WordPress gives buttons without a colour, does not count as a colour of the theme.
- Blocks and Elementor widgets have colours of their own, which the owner sets there.

## Why

The owner picks the colour once, and it is right everywhere. Correcting the text and not the pick keeps the brand on the buttons, where people see it.

## Consequences and risks

- Two parts can have two shades of one colour.
- When the theme changes, the docs change with it.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do send every colour that comes from a setting through `Colors`.
- Do use the variables in CSS, never a fixed colour.
- Do not lower `READABLE`.

## Related

ADR 0015, ADR 0031, ADR 0033, ADR 0035, ADR 0052, ADR 0054; [single doc page](reference/single-doc-page.md), [docs home and templates](reference/docs-home-and-templates.md), [settings](reference/settings.md).

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
