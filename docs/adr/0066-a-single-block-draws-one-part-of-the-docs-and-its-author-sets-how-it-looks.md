---
id: wedocs-adr-0066
title: "A single block draws one part of the docs and its author sets how it looks"
status: "Accepted (retroactive: documents existing code)"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [blocks]
related: [wedocs-adr-0030, wedocs-adr-0034, wedocs-adr-0039, wedocs-adr-0040, wedocs-adr-0042, wedocs-adr-0044, wedocs-adr-0062]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/src/blocks/Sidebar
  - wedocs/src/blocks/QuickSearch
  - wedocs/src/blocks/Search
  - wedocs/src/blocks/Breadcrumb
  - wedocs/src/blocks/LastUpdated
  - wedocs/src/blocks/HelpfulFeedback
  - wedocs/src/blocks/HelpfulModal
  - wedocs/src/blocks/PrintButton
  - wedocs/src/blocks/DocNavigation
  - wedocs/src/blocks/DocPage
  - wedocs/src/blocks/commonControls
  - wedocs/src/blocks/components
  - wedocs/src/blocks/helpers
  - wedocs/src/blocks/CustomControls
  - wedocs/templates/modals
trade_off: "An owner can build a page of a doc from parts, at the cost that the settings for templates do not reach these parts."
risk: "A changed default in a block changes every page on which the block was saved without that value."
last_verified: 2026-12-30
---

# A single block draws one part of the docs and its author sets how it looks

Status: Accepted (retroactive: documents existing code)

## Summary

Beside the block for the whole page there are blocks for its parts: the list, the search, the breadcrumb, the date, the vote, the help form, the print button and the links to the neighbours. Colours, sizes and texts are set in the block. What a part does is the same as on the page that weDocs draws.

## Context

On a block theme the page of a doc is made of blocks, and an owner can move, change or remove each. They were there in 2.6.6. The controls for colours, room and letters are shared by all of them.

## Rule

- **[Free]** The values of a block are saved in the text of the page or the template. The settings under Templates do not change them. The handle of ADR 0038 is the exception.
- **[Free]** weDocs Sidebar, `free:src/blocks/Sidebar/render.php`: the list of the doc that is open, and on another page the list of all docs. Sections can be left out, sections and articles can be sorted, by their place on the site by default, and deeper articles are shown unless they are switched off.
- **[Free]** weDocs Quick Search, `free:src/blocks/QuickSearch/render.php`: a field that opens a search window. Before the reader types, the window lists the ten docs with the best votes. The author can choose sections or articles, another number, or no list. A doc the reader may not open is left out, whatever the author chose. A result opens in a new tab.
- **[Free]** weDocs Searchbar, `free:src/blocks/Search/save.js`: a field with a button inside or outside of it.
- **[Free]** weDocs Breadcrumbs, `free:src/blocks/Breadcrumb/render.php`: a slash between the parts, titles cut after 20 letters, and the middle folded when there are more than three parts. All three can be changed.
- **[Free]** weDocs Last Updated Date, `free:src/blocks/LastUpdated/render.php`: the words "Last updated" and the date as month, day and year. Five other forms can be chosen, one of them the time that has passed.
- **[Free]** weDocs Helpful Feedback, `free:src/blocks/HelpfulFeedback/render.php`: the vote with its numbers. The author can hide the numbers and can ask for a login. The block follows `general.helpful` and ADR 0040.
- **[Free]** weDocs Need More Help - Contact Modal, `free:src/blocks/HelpfulModal/render.php`: a link or a button that opens a form with name, address and message. A field for the subject can be added. The mail follows ADR 0042.
- **[Free]** weDocs Print Button, `free:src/blocks/PrintButton/render.php`: follows `general.print`.
- **[Free]** weDocs Doc Navigation, `free:src/blocks/DocNavigation/render.php`: the neighbours of ADR 0044. On a page that is no doc it draws nothing.
- **[Free]** The template "Single Documentation" is made of these blocks. The blocks that need the Pro add-on are the topic of ADR 0052.
- **[Free]** Every block with a text can have a font of its own, see ADR 0067.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.helpful` | Settings, General | `on` | Off, the block with the vote draws nothing |
| `general.print` | Settings, General | `on` | Off, the print button draws nothing |
| `templates.resize` | Settings, Templates | `off` | A handle beside the block "weDocs Sidebar" |

## Worked example

An owner opens "Single Documentation" in the Site Editor, moves the vote above the comments, sets the breadcrumb to 40 letters and saves. Every doc has the change. Later the owner switches "Helpful Feedback on Article" off under General: the vote is gone from the page, although the block still stands in the template.

## Edge cases

- "Reset" in the Site Editor brings the template of weDocs back, with all blocks in their first state.
- A block on a page that shows no doc: ADR 0062 says which ones show a note in the editor.
- The keys Command or Control and K open the Quick Search of the page when there is one, on the page of a doc.
- Pages with blocks from 2.6.6 keep their look, since a value that was saved stays.

## Why

A block theme has its own way to design a page, and blocks fit into it. Keeping the switches under General in force means that an owner can turn a part off in one place without looking for the block.

## Consequences and risks

- A part of the page can look different on a site with a classic theme and on one with a block theme.
- A new option of a block needs a default that leaves saved pages as they are.

## Recommendations

None for 3.0.0.

## Known gaps

The block "Quick Search" shows up to five of the sections or articles that its author chose, and of the articles only those right below a section. The block "Need More Help" does not follow `general.email`. The block "Last Updated" has words that are not translated, see ADR 0044.

## Rules for agents

- Do use the shared controls in `src/blocks/components` and `src/blocks/commonControls` for a new option.
- Do keep the names of attributes: they are saved in pages.
- Do ask the switches under General in the drawing of a block.

## Related

ADR 0030, ADR 0034, ADR 0039, ADR 0040, ADR 0042, ADR 0044, ADR 0062; [blocks, shortcodes and Elementor](reference/blocks-shortcodes-and-elementor.md), [blocks and data](reference/blocks-and-data.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
