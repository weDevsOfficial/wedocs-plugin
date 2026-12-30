---
id: wedocs-adr-0067
title: "Every block with a text offers the fonts of WordPress and all its text follows"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [blocks, design]
related: [wedocs-adr-0015, wedocs-adr-0030, wedocs-adr-0034, wedocs-adr-0062, wedocs-adr-0066]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Core/Blocks.php
  - wedocs/src/blocks/
trade_off: "One font picker that every owner knows from WordPress, at the cost of no choice of a font on a site whose theme names no fonts"
risk: "A block that draws its frame by hand and is left out of the rule shows the font in the editor and not on the site"
last_verified: 2026-12-30
---

# Every block with a text offers the fonts of WordPress and all its text follows

Status: Accepted

## Summary

An owner can choose a font for each weDocs block, from the small ones to the whole docs home and the whole doc page. The picker is the one of WordPress, with the fonts of the theme and those added in the Font Library. Titles, buttons and search fields in the block take the font too.

## Context

In 2.6.6 some blocks had the picker and most had none. weDocs sets no font of its own on the site, so its text has the font of the theme. An owner who wanted another font for the docs only had to write CSS.

## Rule

- **[Free]** Every block of weDocs asks WordPress for the option "Font" under Typography, with `__experimentalFontFamily` in its `block.json`. The option is open from the start and not hidden in the menu of the panel.
- **[Free]** The one exception is the block "Reading Progress Bar", `free:src/blocks/ReadingProgress/block.json`.
- **[Free]** The list of fonts comes from WordPress. weDocs adds none and loads none.
- **[Free]** On the site the frame of the block gets the class WordPress uses for the font. Blocks that draw their frame by hand get it from `free:includes/Core/Blocks.php::apply_font()`, which also skips the styles a block prints before its frame.
- **[Free]** Titles, buttons and fields inside the block follow the font, also where the theme gives them another one: `::print_font_style()`. The rule is a few bytes and is loaded only with a block that has a font, and in the editor.
- **[Free]** Code keeps its own font. A block inside the article that has a font of its own keeps it.
- **[Free]** Without a choice the text of a block, its fields and the windows it opens have the font of the theme. The stylesheets with a reset say so for `.wedocs-document`, for example `free:src/blocks/QuickSearch/style.css`. The block itself is printed exactly as before.
- **[Free]** Sizes are not part of it. The docs home and the doc page have sizes set by their template, and the single blocks have their own controls for them.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| Font | Block, tab Styles, Typography | the font of the theme | The font of all text in this block |

## Worked example

A site uses Manrope. The owner opens the page with the docs home, selects the block "weDocs Docs Grid" and chooses "Fira Code" under Typography. The heading, the search field, the cards and the buttons change at once in the editor and after saving on the site. The menu and the footer of the page stay in Manrope.

## Edge cases

- A theme without fonts in its `theme.json` offers no list, and WordPress shows no picker. This is the case for most classic themes.
- The font is saved by its name in the theme. After a change of the theme the text has the font of the new theme until another one is chosen.
- The own grid of the block "weDocs Docs Grid" has separate fonts for the title, the button and the page numbers. They win over the font of the block.
- A window that opens over the page, such as the search, is no part of the block and keeps the font of the theme.
- The whole doc page takes the font only where the block "weDocs Doc Page" draws it, see ADR 0034. A page drawn by the PHP template has the font of the theme.

## Why

WordPress already has the picker, the storage, the loading of the font files and the list. A picker of our own would do the same work a second time and would not know the fonts an owner adds later.

## Consequences and risks

- A new block has to ask for the option. A test names every block that does not.
- The key in `block.json` still has the word "experimental" in WordPress 6.6 to 7.2. Core blocks use the same one.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do add `__experimentalFontFamily` to a new block that prints text.
- Do let text inherit its font. Do not set `font-family` in a stylesheet of the site, except for code and icons.
- Do not add a font picker of your own to a block.

## Related

ADR 0015, ADR 0030, ADR 0034, ADR 0062, ADR 0066; [blocks, shortcodes and Elementor](reference/blocks-shortcodes-and-elementor.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
