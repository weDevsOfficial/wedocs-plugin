---
id: wedocs-adr-0062
title: "Blocks load their stylesheets only where they stand and a block about a doc says so elsewhere"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [blocks, speed]
related: [wedocs-adr-0015, wedocs-adr-0030, wedocs-adr-0034, wedocs-adr-0044, wedocs-adr-0052]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Assets.php
  - wedocs/includes/Core/Blocks.php
  - wedocs/src/blocks/components/docsOnly.js
  - wedocs/src/blocks/index.js
  - wedocs/includes/Theme_Support.php
  - wedocs/tests/test-block-template.php
trade_off: "Pages without docs stay light, at the cost of a filter for the few pages where weDocs cannot see its blocks."
risk: "A page that draws a block in an unusual way can lose its stylesheet."
last_verified: 2026-12-30
---

# Blocks load their stylesheets only where they stand and a block about a doc says so elsewhere

Status: Accepted

## Summary

weDocs has 19 blocks in the free plugin, 7 of them for the Pro add-on. Their stylesheets load on pages of docs and where a block of weDocs stands. Some blocks belong to a doc, such as "Print Button". In the editor of another page they show a note in place of an empty frame.

## Context

WordPress can load the stylesheet of every block on every page of a classic theme. For a plugin with many blocks that is much weight for a shop page.

## Rule

- **[Free]** The blocks are registered from their folders in one place: `free:includes/Core/Blocks.php::register_blocks()`. They stand in the category "weDocs".
- **[Free]** `free:includes/Assets.php::dequeue_block_styles_when_unused()` takes the stylesheets of the blocks from a page that cannot show one.
- **[Free]** They stay on docs, on pages of tags, on the docs home and on every page whose text holds a block of weDocs: `::request_can_render_blocks()`.
- **[Free]** The filter `wedocs_request_can_render_blocks` with `true` keeps them, for a page that draws a block in another way, for example from a template of a page builder.
- **[Free]** On a site where WordPress loads the styles of blocks when they are used, weDocs changes nothing. All block themes are such sites.
- **[Free]** AI Summary, Doc Navigation, Helpful Feedback, Print Button and Social Share draw something on a doc only. In the editor of a page they show "This block belongs to a doc, so it shows only on doc pages.": `free:src/blocks/components/docsOnly.js::BLOCKS`.
- **[Free]** In a template, in a part of a template and in a list of posts they show normally.

## Settings that change it

None. The rule holds on every site.

## Worked example

A shop with a classic theme has 200 product pages and ten docs. A product page loads no stylesheet of weDocs. The page "Help" has the block Docs Grid in its text and loads it. The owner has put a search block of weDocs into a widget area of all pages: it stands there without its style until the site returns `true` from the filter.

## Edge cases

- A shortcode loads what it needs by itself.
- The editor always loads all styles, because an author can add any block.
- A feed and the routes for the editor are not touched.

## Why

Looking at the text of the page is cheap and right in nearly all cases. A note in the editor saves the question why a block is empty.

## Consequences and risks

- Widget areas are the known case that needs the filter.
- A new block that belongs to a doc has to be added to the list in `docsOnly.js`.

## Recommendations

A classic theme with a weDocs block in a widget area needs the filter `wedocs_request_can_render_blocks`.

## Known gaps

None found while verifying.

## Rules for agents

- Do register a new block in `register_blocks()` with a stylesheet of its own.
- Do add a block that needs a doc to the list of blocks for docs.
- Do not enqueue the style of a block by hand on every page.

## Related

ADR 0015, ADR 0030, ADR 0034, ADR 0044, ADR 0052; [blocks, shortcodes and Elementor](reference/blocks-shortcodes-and-elementor.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
