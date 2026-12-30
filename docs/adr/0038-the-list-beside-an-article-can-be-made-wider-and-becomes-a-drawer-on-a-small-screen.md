---
id: wedocs-adr-0038
title: "The list beside an article can be made wider and becomes a drawer on a small screen"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [single-doc]
related: [wedocs-adr-0021, wedocs-adr-0033, wedocs-adr-0035, wedocs-adr-0054, wedocs-adr-0057]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/templates/docs-sidebar.php
  - wedocs/templates/list-handle.php
  - wedocs/templates/doc-picker.php
  - wedocs/src/frontend/list-handle.ts
  - wedocs/src/frontend/single-doc.ts
  - wedocs/src/frontend/styles/doc-drawer-phone.css
  - wedocs/src/blocks/Sidebar/render.php
  - wedocs/includes/Services/SingleDoc.php
  - wedocs/tests/test-doc-page-block.php
trade_off: "Readers with long titles can make room for themselves, at the cost of a value that each browser keeps for itself."
risk: "A width without limits could push the article off the screen."
last_verified: 2026-12-30
---

# The list beside an article can be made wider and becomes a drawer on a small screen

Status: Accepted

## Summary

Beside an article stands the list of its whole doc, with a search field and a way to the other docs. On a small screen a button opens the list as a drawer. An owner can let readers drag the edge of the list.

## Context

Titles of articles are long in some docs and in some languages. A fixed width cuts them. On a phone the list used to be hidden; now it is one tap away.

## Rule

- **[Free]** The list shows all published sections and articles of the doc that is open. Private ones are listed for users with `read_private_docs`: `free:templates/docs-sidebar.php`.
- **[Free]** The section of the open article is open, and the article is marked as the current page.
- **[Free]** The title above the list opens the other docs of the site that the reader may read: `free:includes/Services/SingleDoc.php::other_docs()`. With one doc it is only a title.
- **[Free]** A doc with the post meta `skip_sidebar` set to `yes` has no list.
- **[Free]** Up to 860 pixels the list is a drawer behind the button "Browse this doc". It works without JavaScript: `free:src/frontend/styles/doc-drawer-phone.css`. Reader uses the drawer at every width.
- **[Free]** With `templates.resize` on, a handle stands between the list and the article: `free:templates/list-handle.php`. It is there in Classic and Compact, and with the block "weDocs Sidebar" in a column from 782 pixels.
- **[Free]** The list can be from 200 pixels to 40 percent of the page: `free:src/frontend/list-handle.ts::startListHandle`.
- **[Free]** The handle works with the mouse, with a finger and with the arrow keys, in steps of 20 pixels: `::STEP`. A double click goes back to the width of the layout.
- **[Free]** The browser keeps the width as `wedocs-doc-list-width`: `::KEY`. It is applied before the page is drawn, so nothing jumps.
- **[Free]** Going from article to article keeps what is open in the list and how far it is scrolled, for the open tab only: `free:src/frontend/single-doc.ts::LIST`.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| `templates.resize` | Settings, Templates | `off` | Shows the handle |

## Worked example

The owner switches the handle on. A reader drags the list from 300 to 420 pixels on one article. The next article opens with 420. On a small laptop with a page of 900 pixels the same reader gets 360, which is 40 percent. A double click brings back the 300.

## Edge cases

- A browser that stores nothing uses the width for the open page only.
- In a language that reads from right to left the list is on the other side, and the keys follow the direction.
- When the owner switches the handle off, the stored widths have no effect any more.
- A theme with its own `docs-sidebar.php` in the folder `wedocs` shows its own list.

## Why

The handle is off by default, because most lists fit. Limits in pixels and in percent hold for a phone turned sideways as well as for a wide screen. Storing the width in the browser needs no login and sends nothing.

## Consequences and risks

- The width belongs to the browser. On another device the reader starts again.
- A long list scrolls after the page has loaded, until the open article is in sight.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do keep the limits in `list-handle.php` and `list-handle.ts` the same.
- Do give a new control in the list a name for screen readers and a way with the keyboard.
- Do not store the width on the server.

## Related

ADR 0021, ADR 0033, ADR 0035, ADR 0054, ADR 0057; [single doc page](reference/single-doc-page.md), [settings](reference/settings.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
