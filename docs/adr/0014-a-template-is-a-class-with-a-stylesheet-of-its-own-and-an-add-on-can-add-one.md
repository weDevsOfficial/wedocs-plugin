---
id: wedocs-adr-0014
title: "A template is a class with a stylesheet of its own and an add-on can add one"
status: "Accepted"
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
kind: architecture
areas: [architecture, templates, add-on]
related: [wedocs-adr-0012, wedocs-adr-0013, wedocs-adr-0015, wedocs-adr-0019, wedocs-adr-0030, wedocs-adr-0031, wedocs-adr-0032, wedocs-adr-0033, wedocs-adr-0051]
supersedes: []
superseded_by: []
code_paths:
  - wedocs/includes/Services/DocTemplates.php
  - wedocs/includes/Frontend/Templates
  - wedocs/includes/Settings/TemplateFields.php
  - wedocs/includes/Templates/SiteTemplates.php
  - wedocs/src/frontend/parts/home
  - wedocs/src/frontend/styles
trade_off: "A new look is a small set of files that no other look notices, at the cost of drawing a docs home in PHP and in React."
risk: "A template that changes shared data or shared styles changes the other templates with it."
last_verified: 2026-12-30
---

# A template is a class with a stylesheet of its own and an add-on can add one

Status: Accepted

## Summary

A template is a look for the docs home or for the page of a doc. Each one is a PHP class with a name, a label and its own stylesheet. The settings, a shortcode and a block choose between them. An add-on can add more.

## Context

2.6.6 had one look for the docs home in the free plugin. 3.0.0 has four for the docs home and three for the doc page. They must be able to grow without a list of conditions in one large file.

## Rule

- **[Free]** `free:includes/Services/DocTemplates.php::homes()` lists the templates of the docs home: `cards`, `help-desk`, `tiles` and `directory`. `::articles()` lists those of the doc page: `classic`, `reader` and `compact`.
- **[Free]** The filters `wedocs_docs_home_templates` and `wedocs_single_doc_templates` add more. Only objects of the right class count. Cards and Classic are always there, whatever a filter returns.
- **[Free]** A template of the docs home extends `free:includes/Frontend/Templates/HomeTemplate.php::HomeTemplate`. It says its ID, its label, the options it follows and how it is drawn. `::data()` gives it the docs with icons, texts and counts.
- **[Free]** Its React side is a part with the name `docs-home-` and the ID. The data is the same as in PHP.
- **[Free]** A template of the doc page extends `free:includes/Frontend/Templates/ArticleTemplate.php::ArticleTemplate`. It is a stylesheet on top of the same markup, and what it prints above the doc: `::top()`. The page gets a class with its ID on the body.
- **[Free]** The stylesheet is registered with `free:includes/Frontend/Renderer.php::template_style()` and loaded only where the template is used.
- **[Free]** `free:includes/Services/DocTemplates.php::OPTIONS` holds every option with its default. A template names those it uses in `options()`, and the settings show only these.
- **[Free]** The choice for the docs home: the shortcode or block first, then the setting, then Cards: `::home()`. For the doc page: the block first, then the setting, then Classic: `::article()`.
- **[Free]** A template that is not there counts as no choice. So a site whose add-on is off shows the default and not an error.
- **[Free]** On a block theme each template is also an entry and a pattern in the Site Editor: `free:includes/Templates/SiteTemplates.php::register()`.

## Settings that change it

| Setting | Where | Default | Effect |
|---|---|---|---|
| Template of the docs home | `templates.home` | `cards` | Which look the docs home has |
| Template of the single doc page | `templates.article` | `classic` | Which look a doc has that weDocs draws in PHP |

The options of the templates are in the list of every setting.

## Worked example

An add-on returns one more object from `wedocs_docs_home_templates` with the ID `wall`. The settings show it as a fifth card with its label. The shortcode with `template="wall"` draws it. The owner switches the add-on off. The same shortcode now finds no such template and draws the one of the settings.

## Edge cases

- An option can be set for one shortcode or block alone, but only those in `free:includes/Services/DocTemplates.php::OWN`.
- Numbers outside of their limits are brought back into them: columns 2 to 4, articles 1 to 8: `::options()`.
- While somebody tries a template in the settings, the preview wins over the choice of the page. See ADR 0051.
- Cards shows ten sections of each doc unless the shortcode says another number. The other templates have no such limit.
- The names of templates that only the add-on has are shown as locked in the settings and cannot be saved.

## Why

A class with a few methods is easy to read and to test. A stylesheet of its own cannot break another look. The rule "not there means no choice" makes it safe to switch an add-on off.

## Consequences and risks

- A method that is added to a base class can clash with a method of the same name in an add-on. PHP then stops the page.
- All templates of the docs home get the same queries. A template that needs more asks the service of the docs home.

## Recommendations

None for 3.0.0.

## Known gaps

None found while verifying.

## Rules for agents

- Do copy the smallest existing template to start a new one, and give it a stylesheet in its own file.
- Do add a new option to `OPTIONS` with a default that keeps every site as it is.
- Do search the add-on for a method name before you add it to a base class.
- Do not change the look of one template in the stylesheet that all share.
- Do not remove or rename the ID of a template. It is stored in settings, shortcodes and blocks.

## Related

ADR 0012, ADR 0013, ADR 0015, ADR 0019, ADR 0030, ADR 0031, ADR 0032, ADR 0033, ADR 0051. Reference pages: [the site frontend](reference/site-frontend.md), [every setting](reference/settings.md), [every hook](reference/hooks.md).

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](reference/verification-3.0.0.md)._
