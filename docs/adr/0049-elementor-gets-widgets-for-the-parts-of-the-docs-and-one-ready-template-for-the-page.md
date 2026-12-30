---
id: wedocs-adr-0049
title: "Elementor gets widgets for the parts of the docs and one ready template for the page"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [elementor]
related: [wedocs-adr-0034, wedocs-adr-0039, wedocs-adr-0040, wedocs-adr-0042, wedocs-adr-0052]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Elementor.php
  - wedocs/includes/Elementor/Widgets
  - wedocs/includes/Elementor/Templates
  - wedocs/includes/Stores/WidgetStore.php
  - wedocs/includes/Services/Search.php
  - wedocs/tests/test-engagement-elementor.php
  - wedocs/tests/test-elementor-inline-scripts.php
  - wedocs/tests/test-security-elementor-settings.php
trade_off: "Sites that build with Elementor design the doc page like any other, at the cost of parts that weDocs keeps up to date twice."
risk: "A widget that trusts what the browser sends would let a visitor choose what it queries or whom it mails."
last_verified: 2026-12-30
---

# Elementor gets widgets for the parts of the docs and one ready template for the page

Status: Accepted (retroactive: documents existing code)

## Summary

With Elementor on the site, weDocs adds nine widgets in a group of their own. They put the list of docs, the search, the vote and other parts on any page. A ready template for the page of a doc is imported once. It works on the site when Elementor Pro is active.

## Context

Many sites are built with Elementor and have no use for block templates. The widgets and the template were there in 2.6.6.

## Rule

- **[Third-party: Elementor]** The widgets are registered only when Elementor is loaded: `free:includes/Elementor.php::register_widgets()`.
- **[Free]** The widgets are Docs Grid, Table of Contents, Need More Help, Was This Helpful, Docs Sidebar, Search Modal, Doc Navigation, Hamburger Menu and Breadcrumb. They stand in the group "weDocs".
- **[Free]** The template "weDocs - Single Doc Page" is imported into the library of Elementor the first time the admin area loads with Elementor: `::import_default_templates()`. It applies to all docs.
- **[Third-party: Elementor Pro]** Only its Theme Builder can draw a page from a template. Without it the setting "Elementor" falls back, see ADR 0034.
- **[Free]** A template that an owner has changed is not replaced by an update. Once for each version weDocs repairs one that an old version stored in a wrong format: `::fix_existing_template_conditions()`.
- **[Free]** Docs Grid shows 9 docs on a page by default, with numbers. A button "Load More", endless scrolling and previous and next can be chosen. The next cards are made with the settings that are saved in the widget, never with values from the request, and follow ADR 0023: `free:includes/Services/Search.php::grid_cards()`.
- **[Free]** "Need More Help" mails to the address saved in the widget, see ADR 0042.
- **[Free]** On a site without Elementor a request for more cards answers `wedocs_elementor_required` with 501.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.single_doc_template` | Settings, General | empty | With `elementor`, or on "Automatic" with a template of weDocs in the library, Elementor draws the page |

## Worked example

An owner has Elementor and Elementor Pro and leaves the setting on "Automatic". weDocs has imported its template, so every doc is drawn with it. The owner opens the template in Elementor, takes the vote out and saves. An update of weDocs keeps that. When Elementor Pro is switched off, the docs go back to the template for the theme.

## Edge cases

- An owner who deletes the template for good does not get it again by itself.
- A page that was built with Elementor cannot take a shortcode from the weDocs settings. The settings say so and name Elementor as the place to add it.
- The widgets have texts, colours and sizes of their own. The settings under Templates do not change them.
- The widget "Table of Contents" works in the free plugin, although the block of the same name needs the Pro add-on.

## Why

The page of a doc is a page of the theme for people who use a page builder. Importing one good template once gives them a start, and leaving it alone afterwards respects their work.

## Consequences and risks

- A new part of the doc page is on Elementor sites only after somebody adds the widget.
- Votes, searches and mails of the widgets go through the same services as everywhere.

## Recommendations

None for 3.0.0.

## Known gaps

The widget "Was This Helpful" does not look at `general.helpful`. The file for a widget "Search" is in the plugin and is not registered; "Search Modal" took its place.

## Rules for agents

- Do read the settings of a widget from the saved page by its ID.
- Do put a new widget into `register_widgets()` and into the group `wedocs-category`.
- Do not change a template that is in the library already.

## Related

ADR 0034, ADR 0039, ADR 0040, ADR 0042, ADR 0052; [blocks, shortcodes and Elementor](reference/blocks-shortcodes-and-elementor.md), [settings](reference/settings.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
