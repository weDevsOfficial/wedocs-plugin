---
id: wedocs-adr-0051
title: "The settings show a live preview and nothing changes on the site before it is saved"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: business-rule
areas: [settings, templates]
related: [wedocs-adr-0011, wedocs-adr-0031, wedocs-adr-0033, wedocs-adr-0035, wedocs-adr-0036, wedocs-adr-0041]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/DocTemplates.php
  - wedocs/includes/Settings/TemplateFields.php
  - wedocs/includes/Services/Settings.php
  - wedocs/includes/Frontend/DocPageBlock.php
  - wedocs/src/admin/shared/components/PagePreview.tsx
  - wedocs/templates/doc-page-canvas.php
  - wedocs/tests/test-doc-templates.php
  - wedocs/tests/test-doc-page-block.php
trade_off: "Owners see their own page in a new look before they choose, at the cost of a second way to read each value."
risk: "A preview that works from any link could show a site other than it is."
last_verified: 2026-12-30
---

# The settings show a live preview and nothing changes on the site before it is saved

Status: Accepted

## Summary

Beside the options for templates stands the real page of the site, drawn with the values that are being tried. Every change shows at once. Readers see the old look until "Save".

## Context

Choosing a look from a drawing is guessing. The own theme, the own docs and the own header decide how a page looks. The preview is new in 3.0.0.

## Rule

- **[Free]** The preview is the normal page of the site with a parameter `wedocs_preview` that holds the values being tried: `free:includes/Services/DocTemplates.php::PREVIEW`.
- **[Free]** It works only for somebody who may change the settings, and only with a nonce from the settings screen: `::tried()`.
- **[Free]** The values are checked like values that are saved. What does not fit is left out: `free:includes/Services/Settings.php::clean()`.
- **[Free]** Nothing is stored. The next request without the parameter shows the site as it is.
- **[Free]** The preview wins over the template that a page or a block has chosen, since the owner wants to see the choice: `free:includes/Services/DocTemplates.php::home()`, `::article()`.
- **[Free]** The admin bar is hidden in it, and no view is counted.
- **[Free]** The page of the docs home is the one from `general.docs_home`. Without one the settings say what to do.
- **[Free]** For the page of a doc weDocs picks an article with much text out of the first 20 published ones without a password: `free:includes/Stores/DocListStore.php::sample_article()`. A section is no sample.
- **[Free]** When the block template or Elementor draws the docs, the settings say that the choice does not show, and where to find the templates.
- **[Free]** The block "weDocs Doc Page" uses the same way for its picture in the Site Editor, without the header and footer of the theme.

## Settings that change it

None. The rule holds on every site.

## Worked example

The owner opens Settings, Templates and clicks "Reader". The picture loads an article of the site as Reader. The owner switches the site header off: the header is gone in the picture. A reader who loads the article at this moment sees Classic with the header. The owner leaves without saving, and nothing has changed.

## Edge cases

- A copied address of the preview shows the normal page to everybody else.
- A nonce that is too old shows the normal page.
- A site without a published article has the note "Publish an article to see the template here.".
- The picture can be wider than its place. It is made smaller to fit.

## Why

The real page is the only honest preview: it has the theme, the fonts and the plugins of the site. Checking the right and the nonce keeps the parameter without effect for everybody else.

## Consequences and risks

- Every value that changes the look has to be read through `DocTemplates`. A value that is read from the option directly does not show in the preview.
- The preview loads a page of the site for each change. On a slow host it follows with a delay.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do read a value for the look through `part()`, `options()`, `max_width()` or `theme_color()`.
- Do keep the check of right and nonce in one place, `tried()`.
- Do not count, mail or store anything while `tried()` has values.

## Related

ADR 0011, ADR 0031, ADR 0033, ADR 0035, ADR 0036, ADR 0041; [docs home and templates](reference/docs-home-and-templates.md), [single doc page](reference/single-doc-page.md), [settings](reference/settings.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
