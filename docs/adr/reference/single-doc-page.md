---
id: wedocs-ref-single-doc-page
title: "The page of a doc"
status: Accepted
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
areas: [single-doc, templates]
last_verified: 2026-12-30
---

# The page of a doc

Everything a reader sees on the page of a doc, a section or an article, and which part of the code draws it. The rules are in ADR 0033 to ADR 0038, ADR 0044 to ADR 0046, ADR 0054 and ADR 0060.

## 1 Purpose and ownership

This part owns the page of a doc when weDocs draws it: in PHP, or with the block "weDocs Doc Page". A page made of single blocks or with Elementor uses the same services, with looks of its own.

## 2 Entry points

| Way in | Where it starts |
|---|---|
| Classic theme, or "Classic" in the settings | `free:includes/Frontend.php::template_loader()` and `free:templates/single-docs.php` |
| Block theme | `free:templates/block-templates/single-docs.html` |
| Block "weDocs Doc Page" | `free:includes/Frontend/DocPageBlock.php::render()` |
| Elementor | The template of its Theme Builder, see [blocks, shortcodes and Elementor](blocks-shortcodes-and-elementor.md) |
| Address with `.md`, `/llms.txt` | `free:includes/Frontend/MarkdownPages.php::register_hooks()` |

## 3 Key classes

| Class or file | Job |
|---|---|
| `free:includes/functions.php::wedocs_get_single_doc_renderer()` | Who draws the page |
| `free:templates/doc-page.php` | The page between header and footer |
| `free:includes/Services/SingleDoc.php::SingleDoc` | Rows, other docs, reading time, word above the title |
| `free:includes/Services/DocTemplates.php::DocTemplates` | Which look |
| `free:includes/Frontend/Templates/ArticleTemplate.php::ArticleTemplate` | What each look has to answer |
| `free:includes/Frontend/PageFrame.php::PageFrame` | Width, header and footer |
| `free:includes/Frontend/Colors.php::Colors` | Colours that can be read |
| `free:includes/Frontend/Prerender.php::Prerender` | The next page before the click |
| `free:src/frontend/single-doc.ts` | The list, its place, the help form |

### The parts of the page

| Part | File or function | Switch |
|---|---|---|
| List of docs with search and other docs | `free:templates/docs-sidebar.php` | post meta `skip_sidebar` |
| Handle for the width of the list | `free:templates/list-handle.php` | `templates.resize`, off |
| Breadcrumb | `free:includes/functions.php::wedocs_breadcrumbs()` | none |
| Reading time, date | `free:templates/doc-top.php` | none |
| Print, in windows of more than 860 pixels | `free:templates/doc-top.php` | `general.print`, on |
| "#" beside the headings of the text | `free:assets/js/frontend.js` | none |
| Word above the title | `free:templates/doc-label.php` | a tag |
| What is in the doc | `free:templates/doc-children.php` | none |
| Tags | `free:includes/functions.php::wedocs_get_the_doc_tags()` | tags |
| Previous and next | `free:includes/functions.php::wedocs_doc_nav()` | none |
| "Still stuck?" with the form | `free:templates/content-modal.php` | `general.email`, on |
| Vote | `free:templates/content-feedback.php` | `general.helpful`, on |
| Comments | The template of the theme | `general.comments`, off |

### The three looks

| | Classic | Reader | Compact |
|---|---|---|---|
| Name | `classic` | `reader` | `compact` |
| List | Beside the text, 230 to 300 pixels | Drawer at every width | Beside the text, 248 pixels |
| Text | The room that is left | One column of up to 700 pixels | The room that is left, type of 15 pixels |
| Extra | | Bar at the top with a line for the progress | Less room between things |
| Dark look with an add-on | no | yes | yes |

## 4 Flow

1. WordPress finds the doc. Closed docs end here with 404, see ADR 0022.
2. `wedocs_get_single_doc_renderer()` says who draws.
3. In PHP: a file of the theme is used when there is one, else the page of weDocs with the stylesheet of the look.
4. The width and the colours are printed in the head.
5. The view is counted, unless the browser loaded the page early. Then it is counted when the page is shown.
6. In the browser the list gets its place and its width back, and the search and the help form open as windows.

### Which look counts

| First | Then | Then | Then |
|---|---|---|---|
| Preview of the settings | Template in the block "weDocs Doc Page" | `templates.article` | Classic |

For one doc on a block theme, a template "Doc page: ..." that is chosen in the editor comes before all but the preview.

## 5 Hooks

| Hook | Use |
|---|---|
| `wedocs_single_doc_renderer` | Say who draws |
| `wedocs_single_doc_templates` | Add a look |
| `wedocs_doc_page` | Another page in the block |
| `wedocs_before_main_content`, `wedocs_after_main_content` | Around the page |
| `wedocs_doc_breadcrumb_trail`, `wedocs_breadcrumbs`, `wedocs_breadcrumbs_html` | The breadcrumb |
| `wedocs_prerender_docs` | Loading before the click |
| `wedocs_theme_color`, `wedocs_search_modal_active_colors` | Colours |

## 6 Data

- The doc and its tags, its views and its votes.
- `skip_sidebar` with the value `yes` hides the list for one doc.
- `_wp_page_template` of WordPress holds a template chosen for one doc.
- In the browser: `wedocs-doc-list-width` and `wedocs-doc-list`, see ADR 0057.

## 7 REST

| Route | From |
|---|---|
| `GET /search/quick`, `POST /search/count` | The search window |
| `POST /analytics/view` | A page that was loaded early |

The vote, the help form and the list of titles for the search go through admin-ajax to the same services as the routes.

## 8 Permissions

Whoever may read the doc sees the page. The list names private sections to users with `read_private_docs`. The picker names only docs that the reader may read.

## 9 Differences between the two admin looks

None on the site.

## 10 Dependencies

- jQuery and a small library for the links at headings, on the page that PHP draws.
- WordPress 6.7 for the block template.
- A browser with popovers for the drawer, and with scroll timelines for the line of Reader.

## 11 Extension points

- A look of its own: ADR 0014.
- Files of the theme in the folder `wedocs`: ADR 0016. The list is in [blocks and data](blocks-and-data.md).
- An add-on adds parts through the hooks above and through `wedocs_doc_page`.

## Known gaps

- The block "Last Updated" has texts that cannot be translated, see ADR 0044.
- The block template does not follow `templates.article`, see ADR 0034.
- Themes were checked in number, not all of them, see ADR 0035.

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
