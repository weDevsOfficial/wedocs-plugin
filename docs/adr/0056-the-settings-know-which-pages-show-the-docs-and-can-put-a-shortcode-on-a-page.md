---
id: wedocs-adr-0056
title: "The settings know which pages show the docs and can put a shortcode on a page"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [settings, blocks]
related: [wedocs-adr-0011, wedocs-adr-0030, wedocs-adr-0043, wedocs-adr-0049, wedocs-adr-0051]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/ShortcodePages.php
  - wedocs/includes/Stores/PageStore.php
  - wedocs/includes/REST/ShortcodePagesController.php
  - wedocs/src/admin/features/settings/ShortcodeHelp.tsx
  - wedocs/src/admin/features/settings/AddToPage.tsx
  - wedocs/src/admin/features/settings/PageCheck.tsx
  - wedocs/src/admin/features/settings/shortcodes.ts
  - wedocs/src/admin/stores/settings/index.ts
  - wedocs/tests/test-shortcode-pages.php
trade_off: "Owners need not remember where a shortcode stands, at the cost of a look through the pages when the panel opens."
risk: "A docs home without the shortcode is an empty page for readers, and nobody notices."
last_verified: 2026-12-30
---

# The settings know which pages show the docs and can put a shortcode on a page

Status: Accepted

## Summary

Settings, Shortcodes lists the shortcodes with their parameters, builds the text to copy and names the pages that show each. A button puts the shortcode on a new page or on one that exists. The field for the docs home warns when the chosen page shows no docs.

## Context

Owners chose a page as docs home and wondered why it was empty. Others looked for the page on which they had put the FAQ. Both are new in 3.0.0.

## Rule

- **[Free]** `free:includes/Services/ShortcodePages.php::all()` looks through pages and posts for `[wedocs]` and `[wedocs_faq]` and for the blocks that show the same: `::BLOCKS`. An add-on that registers `wedocs_changelog` gets that one, too.
- **[Free]** It looks at pages and posts in every status but Trash, and at most at 200: `free:includes/Stores/PageStore.php::MOST`.
- **[Free]** Only pages that the user may edit are named. A shortcode in double brackets, which WordPress prints as text, does not count.
- **[Free]** The route `GET /wedocs/v1/shortcode-pages` is for people who may change the settings. It only reads.
- **[Free]** A page is made and changed through the routes of WordPress for pages, with the rights of the user. weDocs has no route of its own for that: `free:src/admin/stores/settings/index.ts::addToPage()`.
- **[Free]** "A new page" is published at once with the shortcode in it. "A page you have" gets it at the end of its text. A page of the classic editor gets the shortcode without a block around it.
- **[Free]** Pages made with Elementor are named apart, because Elementor does not show the text of the page. The dialog says to add the shortcode or a widget there: `free:includes/Services/ShortcodePages.php::drawn_elsewhere()`.
- **[Free]** Below "weDocs Home" a note stands when no page is chosen, or when the chosen one does not show the docs. Its button makes the page or adds the shortcode: `free:src/admin/features/settings/PageCheck.tsx::PageCheck`. A page that was made here is chosen in the field, and counts after the settings are saved.
- **[Free]** The builder writes only parameters that were chosen: `free:src/admin/features/settings/shortcodes.ts::writeShortcode()`.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `general.docs_home` | Settings, General | `0` | The page that is checked |

## Worked example

An owner chooses the page "Help" as weDocs Home. The note says "This page does not have [wedocs], so readers do not see your docs on it." A click on "Add [wedocs] to the page" puts a shortcode block at the end of the text of "Help". The note is gone, and the panel Shortcodes lists "Help" below the documentation list.

## Edge cases

- A shortcode in a widget, in a template of the theme or in another post type is not found.
- A page that is private is named with its status and without a link to view it.
- When the list cannot be loaded, copying and adding still work.
- Without https the browser gives no clipboard. The text is then copied in another way.

## Why

The answer to "where is it" is in the database, so the plugin can give it. Using the routes of WordPress for the change means that the rights, the revisions and other plugins work as for every edit of a page.

## Consequences and risks

- On a site with more than 200 pages that hold something of weDocs the list is not complete.
- Adding to a page saves the page. Somebody who has it open in the editor gets the usual warning of WordPress.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do add a new shortcode to `ShortcodePages::BLOCKS` and to the list in the settings.
- Do keep the change of a page in the routes of WordPress.
- Do not name a page that the user may not edit.

## Related

ADR 0011, ADR 0030, ADR 0043, ADR 0049, ADR 0051; [blocks, shortcodes and Elementor](reference/blocks-shortcodes-and-elementor.md), [REST routes](reference/rest-routes.md), [settings](reference/settings.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
