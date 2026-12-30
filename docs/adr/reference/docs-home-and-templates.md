---
id: wedocs-ref-docs-home-and-templates
title: "Docs home and templates"
status: Accepted
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
areas: [docs-home, templates]
last_verified: 2026-12-30
---

# Docs home and templates

The page that lists the docs, its looks, and how the settings, a page and a preview choose between them. The rules are in ADR 0030 to ADR 0032, ADR 0035 to ADR 0037, ADR 0051 and ADR 0056. How a template is built is in ADR 0014.

## 1 Purpose and ownership

This part shows what docs a site has. It owns the shortcode `[wedocs]`, the block "weDocs Docs Grid", the four looks and the settings under Templates. The page itself belongs to the site.

## 2 Entry points

| Way in | Where it starts |
|---|---|
| `[wedocs]` | `free:includes/Shortcode.php::shortcode()` |
| Block with a template | `free:includes/Frontend/DocsGridBlock.php::render()` |
| Block without a template | `free:src/blocks/DocsGrid/render.php` |
| Template "Docs home: ..." of a block theme | `free:includes/Templates/SiteTemplates.php::register()` |
| Settings, Templates | `free:includes/Settings/TemplateFields.php::all()` |
| Settings, Shortcodes | `free:src/admin/features/settings/ShortcodeHelp.tsx` |

## 3 Key classes

| Class | Job |
|---|---|
| `free:includes/Services/DocsHome.php::DocsHome` | Which docs, sections and articles a reader gets |
| `free:includes/Stores/DocListStore.php::DocListStore` | The queries for the lists |
| `free:includes/Services/DocTemplates.php::DocTemplates` | Which look and which options count |
| `free:includes/Frontend/Templates/HomeTemplate.php::HomeTemplate` | What each look has to answer |
| `free:includes/Frontend/PageFrame.php::PageFrame` | Width, header, footer and title around it |
| `free:includes/Services/ShortcodePages.php::ShortcodePages` | On which pages the docs are |

### The four looks

| | Cards | Help desk | Tiles | Directory |
|---|---|---|---|---|
| Name in a shortcode | `cards` | `help-desk` | `tiles` | `directory` |
| Good for | A few docs | A help centre with search first | Docs with many sections | Many docs |
| Shows | Docs with sections and articles | Band, groups of cards, docs as topics | Docs with sections as tiles | Docs by letter |
| Heading | none | What do you need help with? | Browse the docs by topic | All docs from A to Z |
| Columns | from the page, 1 to 4, default 2 | 2 to 4, default 3 | 2 to 4, default 3 | 2 to 4, default 3 |
| Sections for a doc | 10 unless the page says more | all | all | not shown, counted |
| Icon without a pick | its own small page | sheet of paper | folder for a section | sheet of paper |
| Dark look with an add-on | no | yes | yes | yes |

### Which option works where

| Option | Cards | Help desk | Tiles | Directory |
|---|---|---|---|---|
| `icons` | yes | yes | yes | yes |
| `heading`, `show_heading` | no | yes | yes | yes |
| `columns`, `count` | no | yes | yes | yes |
| `text` | no | yes | yes | no |
| `popular`, `pattern`, `trending`, `recent`, `products`, `dark_topics`, `categories` | no | yes | no | no |

## 4 Flow

1. The parameters of the page are read. What is missing gets its default.
2. The docs at the top are read in their order, `include` and `exclude` are applied, and docs that the reader may not read are left out. Then the pages are counted.
3. The sections come with one query for all docs, the articles with one query for each level.
4. The look is chosen: preview, page, setting, Cards.
5. The template takes its options from the preview, the page and the settings, adds what it needs and draws.
6. The FAQ follow when the setting says so.

### Where a value comes from

| Value | First | Then | Then |
|---|---|---|---|
| Look | Preview | `template` of the page | `templates.home` |
| Heading | `heading` of the page | `templates.heading` | The one of the look |
| Trending, updated, products, dark band and categories of Help desk | The page, `on` or `off` | Preview, settings | Default |
| The four links and the pattern of Help desk | Preview, settings | Default | |
| Columns | In Cards `col` of the page | In the others preview, settings | Default |
| New tab | `new_tab` of the page | Preview, settings | off |

## 5 Hooks

| Hook | Use |
|---|---|
| `wedocs_docs_home_templates` | Add a look |
| `wedocs_shortcode_page_parent_args` | Change the query for docs |
| `wedocs_shortcode_page_section_args` | Change the query for sections |
| `wedocs_get_doc_listing_template_args` | Change what the list gets |
| `wedocs_get_doc_listing_template_dir` | Another template file |
| `wedocs_docs_home_open_in_new_tab` | Links in a new tab |
| `wedocs_theme_color` | The colour taken from the theme |

## 6 Data

- The settings are in the group `templates` of the option `wedocs_settings`. See [every setting](settings.md).
- `general.docs_home` holds the ID of the page.
- "Most read" and "Trending articles" use the post meta `wedocs_views`.
- Nothing about the list itself is stored.

## 7 REST

| Route | Use |
|---|---|
| `GET /settings`, `POST /settings` | The options |
| `GET /shortcode-pages` | On which pages the docs are |
| `GET /search/quick` | The search in the list |

## 8 Permissions

- Everybody may see the page. Each reader gets the docs that he or she may read.
- The settings and the preview need `manage_options`, see ADR 0026 and ADR 0051.
- Adding a shortcode to a page needs the right to edit that page.

## 9 Differences between the two admin looks

The settings hold the same options and the same preview, only the frame around them looks different. The page on the site is the same.

## 10 Dependencies

- The theme gives the page its header, its footer and its fonts.
- WordPress 6.7 and a block theme for the templates in the Site Editor.

## 11 Extension points

- A class that extends `HomeTemplate`, see ADR 0014.
- A file `shortcode.php` in the folder `wedocs` of the theme, see ADR 0016.
- CSS on the variables that start with `--wedocs-fe-`, see ADR 0037.

## Known gaps

- "Trending" counts views of all time, see ADR 0032.
- The block without a template does not follow the settings under Templates, see ADR 0030.
- With `paginate`, Directory sorts the docs of one page only, see ADR 0031.

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
