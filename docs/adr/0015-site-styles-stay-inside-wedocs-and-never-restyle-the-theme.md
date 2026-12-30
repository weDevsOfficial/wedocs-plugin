---
id: wedocs-adr-0015
title: "Site styles stay inside weDocs and never restyle the theme"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: architecture
areas: [architecture, site, styles]
related: [wedocs-adr-0012, wedocs-adr-0013, wedocs-adr-0014, wedocs-adr-0035, wedocs-adr-0036, wedocs-adr-0037]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/src/frontend/postcss.config.js
  - wedocs/src/frontend/styles
  - wedocs/src/admin/postcss.config.js
  - wedocs/src/admin/styles
  - wedocs/postcss.config.js
  - wedocs/tailwind.blocks.config.js
  - wedocs/includes/Assets.php
  - wedocs/includes/Frontend/Colors.php
trade_off: "weDocs looks the same in every theme and leaves the theme alone, at the cost of heavier selectors."
risk: "A rule without the scope of weDocs changes buttons, lists or forms of the whole site."
last_verified: 2026-12-30
---

# Site styles stay inside weDocs and never restyle the theme

Status: Accepted

## Summary

The styles of weDocs apply to weDocs only. A theme cannot break them by accident, and they do not touch anything outside. An owner can still overrule them with own CSS.

## Context

Docs stand inside hundreds of themes. Themes style bare elements such as links, buttons and lists, some with heavy selectors. A plugin that answers with a reset of the page breaks the theme instead.

## Rule

- **[Free]** On the site every rule is written under `.wedocs-frontend`. `free:src/frontend/postcss.config.js::scopeToFrontend` adds this and gives each rule the weight of an ID with a `:not()` that matches nothing.
- **[Free]** So weDocs wins over the theme without `!important`. A site owner wins with `!important`.
- **[Free]** The elements of the kit have classes that start with `wedocs-fe-`. One rule in `free:src/frontend/styles/site/kit.css` takes back what the theme does to them. Content of the owner inside, such as the answer of a question, has no such class and looks as the theme wants.
- **[Free]** Colours, corners and shadows are CSS variables that start with `--wedocs-fe-`. Their defaults are in `free:src/frontend/styles/colors.css` and in no other file.
- **[Free]** `free:includes/Frontend/Colors.php::css()` prints the picked colours after the stylesheet. Only `site.css` and `single-doc.css` import the defaults, because any later file would undo the pick. `free:tests/js/source-rules.test.ts` checks it.
- **[Free]** The variables themselves have a light weight, so a site can set its own value with a rule that is only a little heavier.
- **[Free]** Tailwind is used while building, for its scale and for short notation. Its reset is not loaded on the site.
- **[Free]** In the admin every rule is under `.pui-root`, the root of the app. `free:tests/js/css-scope.js::FULL_SCREEN` lists the few rules that may reach outside of it.
- **[Free]** Four blocks carry Tailwind utilities, scoped to `.wedocs-document`: breadcrumbs, sidebar, doc navigation and quick search.
- **[Free]** On a classic theme the stylesheets of the blocks are taken off pages that cannot show a block of weDocs: `free:includes/Assets.php::dequeue_block_styles_when_unused()`.

## Settings that change it

None changes the rule. Colours and width can be chosen, see ADR 0037 and ADR 0035.

## Worked example

A theme has `#content a { color: red }`. The links of the docs home stay in the colour of the docs, because the rule of weDocs weighs as much as an ID and comes with more classes. The owner wants green buttons and writes `body .wedocs-frontend { --wedocs-fe-primary: green }`. The main buttons change in every template.

## Edge cases

- Sizes on the site are in pixels, because themes change what a `rem` is.
- Two rules reach beyond an element of weDocs on purpose: the width of the page around the docs and the header, footer or title of the theme that is left out. Both are printed only on docs pages. See ADR 0035 and ADR 0036.
- Styles of a block come back when the block is drawn later, for example in a widget.
- The admin styles win over wp-admin with `!important` on utilities, because the styles of wp-admin stand in no cascade layer.

## Why

A scope that a build step adds cannot be forgotten. Weight instead of `!important` leaves the last word to the owner of the site. One place for the default colours is needed because the order of stylesheets decides who wins.

## Consequences and risks

- A rule that starts outside of `.wedocs-frontend` has to name that class itself in the full selector.
- The old stylesheet of the doc page is still loaded below the new one, because its markup is older than this rule.

## Recommendations

None for 3.0.0.

## Known gaps

The old stylesheet `src/assets/less/frontend.less` of the doc page and of theme overrides is not scoped by the build step. The check for the scope exists for the admin stylesheet only, and it is a command to run after a build, not a step of the build.

## Rules for agents

- Do write a rule flat with its class. The build step adds the scope.
- Do use the variables for every colour, and never import `colors.css` in a template.
- Do look at a change with a colour that is not the default and with a theme that is not from WordPress.
- Do not add a reset, a rule for a bare element or a global font.
- Do not use `!important` in the styles of the site, except where a theme prints one itself.

## Related

ADR 0012, ADR 0013, ADR 0014, ADR 0035, ADR 0036, ADR 0037. Reference pages: [the site frontend](reference/site-frontend.md), [the admin app](reference/admin-app.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
