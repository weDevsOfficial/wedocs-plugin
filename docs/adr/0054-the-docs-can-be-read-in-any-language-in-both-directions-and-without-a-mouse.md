---
id: wedocs-adr-0054
title: "The docs can be read in any language in both directions and without a mouse"
status: "Accepted"
version: 3.0.0
as_of: "free 7bc2e39c"
scope: free
look: both
kind: business-rule
areas: [accessibility, language]
related: [wedocs-adr-0010, wedocs-adr-0015, wedocs-adr-0037, wedocs-adr-0038, wedocs-adr-0044, wedocs-adr-0046]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Core/Localization.php
  - wedocs/includes/Frontend/Renderer.php
  - wedocs/includes/Frontend/Kit.php
  - wedocs/includes/Frontend/Html.php
  - wedocs/includes/Frontend/Colors.php
  - wedocs/includes/Admin/App.php
  - wedocs/includes/functions.php
  - wedocs/src/frontend/kit
  - wedocs/src/frontend/styles
  - wedocs/tests/test-localization.php
  - wedocs/tests/test-multibyte-string-truncation.php
trade_off: "Everybody can use the docs, at the cost of a check of each new part with a keyboard, a screen reader and a language from right to left."
risk: "A part that works with the mouse only shuts out readers without a word."
last_verified: 2026-12-30
---

# The docs can be read in any language in both directions and without a mouse

Status: Accepted

## Summary

All texts can be translated. In languages such as Arabic the page and the admin are mirrored. Links, lists, windows and the search work with the keyboard and have names for screen readers. Colours keep a contrast that can be read.

## Context

A help centre is for everybody who needs help. WordPress brings translations and the direction of a language. The rest is up to the plugin.

## Rule

- **[Free]** The texts have the domain `wedocs`: `free:includes/Core/Localization.php::localization_setup()`. Parts of the admin that load later bring their translations along: `::add_lazy_texts()`.
- **[Free]** The stylesheets of the docs home and of the page of a doc have a mirrored copy that WordPress loads for languages from right to left: `free:includes/Frontend/Renderer.php::enqueue_style()` and `::enqueue_single_doc()`. The admin app has one, too: `free:includes/Admin/App.php::enqueue()`.
- **[Free]** Code in a doc stays from left to right.
- **[Free]** Dates and numbers follow the format and the language of the site.
- **[Free]** Text is cut by letters and not by bytes, so a word in Japanese or Bengali is never broken in the middle of a letter.
- **[Free]** Titles pass the filter `wedocs_translate_text`, for plugins that keep several languages in one text.
- **[Free]** Icons are hidden from screen readers, and a button with an icon only has a name: `free:includes/Frontend/Kit.php::icon()`.
- **[Free]** The windows for search and help keep the keyboard inside, close with Escape and give the place back. Results are announced.
- **[Free]** The open article in the list is marked with `aria-current`.
- **[Free]** The list of docs, the questions of the FAQ and the search field work without JavaScript.
- **[Free]** Movements are left out for readers who asked their system for less motion.
- **[Free]** Text has a contrast of 4.5 to 1 or more, see ADR 0037.

## Settings that change it

None. The rule holds on every site.

## Worked example

A reader in Arabic opens an article. The list stands on the right, the arrows of "next" point to the left, and a line of code still starts on the left. The reader presses Control and K, types, goes to the second result with the arrow keys and opens it with Enter, without touching the mouse.

## Edge cases

- A theme with its own colours for links can break the contrast in the text of a doc. weDocs sets the colours of its own parts only.
- A title that is written in two languages with a plugin is shown in the language of the page.
- An image in a doc needs its text from the author.
- In a language without a translation the texts are in English.

## Why

Mirrored copies come from the same source, so nobody has to write them. Elements of the browser, such as `details` for the FAQ, bring the keyboard with them.

## Consequences and risks

- Each new part needs a look at both directions and a try with the keyboard only.
- A new text needs a function for translation, also in a script.

## Recommendations

None for 3.0.0.

## Known gaps

The block "Last Updated" has words that cannot be translated, see ADR 0044. The site was not checked with every screen reader.

## Rules for agents

- Do use `Kit` and `Html` for new parts: they set names and escape texts.
- Do write CSS with start and end in place of left and right.
- Do cut texts with `mb_substr()` or `wp_trim_words()`.
- Do not give a colour alone the task of saying something.

## Related

ADR 0010, ADR 0015, ADR 0037, ADR 0038, ADR 0044, ADR 0046; [single doc page](reference/single-doc-page.md), [docs home and templates](reference/docs-home-and-templates.md).

_Verified against free `7bc2e39c` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
