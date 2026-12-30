---
id: wedocs-ref-blocks-shortcodes-and-elementor
title: "Blocks shortcodes and Elementor"
status: Accepted
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
areas: [blocks, elementor]
last_verified: 2026-12-30
---

# Blocks shortcodes and Elementor

The ways to put docs into a page. The rules are in ADR 0030, ADR 0034, ADR 0043, ADR 0049, ADR 0052, ADR 0056, ADR 0062 and ADR 0066. All attributes are in [blocks and data](blocks-and-data.md).

## 1 Purpose and ownership

This part owns the two shortcodes, the blocks and the widgets of Elementor. Each of them asks the same services for docs, votes and searches. None has rules of its own about who may read.

## 2 Entry points

| Way in | Where it starts |
|---|---|
| Shortcodes | `free:includes/Shortcode.php::register_hooks()` |
| Blocks | `free:includes/Core/Blocks.php::register_blocks()` |
| Scripts of the blocks in the editor | `free:src/blocks/index.js` |
| Widgets of Elementor | `free:includes/Elementor.php::register_widgets()` |
| Templates for the Site Editor | `free:includes/Templates/SiteTemplates.php::register()` |
| Widget of WordPress | `free:includes/Core/Widgets.php::register_widget()` |

## 3 What there is

### Shortcodes

| Shortcode | Parameters |
|---|---|
| `[wedocs]` | `include`, `exclude`, `col`, `items`, `paginate`, `more`, `template`, `heading`, `show_heading`, `new_tab`, `trending`, `recent`, `products`, `dark_topics`, `categories` |
| `[wedocs_faq]` | `group`, `limit`, `orderby`, `order` |

### Blocks for any page

| Block | Draws |
|---|---|
| `wedocs/wedocs-docs-grid` | The list of docs, in a look or in the grid of its own |
| `wedocs/faq` | Questions and answers |
| `wedocs/wedocs-search` | A search bar |
| `wedocs/quick-search` | A field that opens the search window |
| `wedocs/sidebar` | The list of a doc |
| `wedocs/block-need-more-help-contact-modal` | The help form |
| `wedocs/breadcrumbs` | Where the page is |
| `wedocs/last-updated` | The date of the last change |

### Blocks for the page of a doc

| Block | Draws |
|---|---|
| `wedocs/doc-page` | The whole page, only in a template |
| `wedocs/doc-navigation` | Previous and next |
| `wedocs/helpful-feedback` | The vote |
| `wedocs/print-button` | The print button |

### Blocks that need the Pro add-on

`wedocs/ai-summary`, `wedocs/reading-progress`, `wedocs/doc-actions`, `wedocs/font-size-switcher`, `wedocs/table-of-contents`, `wedocs/contributors` and `wedocs/social-share` are in the list of blocks with a badge. Without the add-on they draw nothing on the site.

### Widgets of Elementor

| Widget | Name in Elementor |
|---|---|
| Docs Grid | `wedocs-docs-grid` |
| Table of Contents | `wedocs-toc` |
| Need More Help | `wedocs-need-help` |
| Was This Helpful | `wedocs-was-helpful` |
| Docs Sidebar | `wedocs-docs-sidebar` |
| Search Modal | `wedocs-search-modal` |
| Doc Navigation | `wedocs-doc-navigation` |
| Hamburger Menu | `wedocs-hamburger-menu` |
| Breadcrumb | `wedocs-breadcrumb` |

### Templates in the Site Editor

| Template | For |
|---|---|
| Single Documentation | All docs |
| Doc page: Classic, Reader, Compact | One doc |
| Docs home: Cards, Help desk, Tiles, Directory | A page |
| FAQ page | A page |

They are there on a block theme with WordPress 6.7 or newer.

## 4 Flow

1. WordPress or Elementor finds the shortcode, block or widget in a page.
2. The code for it reads its own values, never values of the request.
3. A service gives the docs that the reader may read.
4. The part is drawn, and its style and script are added to the page.

### Which one to take

| The site | Take |
|---|---|
| Classic theme | `[wedocs]` on a page, or the block Docs Grid with a template |
| Block theme | A template "Docs home: ..." for the page, or the block |
| Elementor | The widget Docs Grid, or the shortcode in a widget for shortcodes |

## 5 Hooks

| Hook | Use |
|---|---|
| `wedocs_request_can_render_blocks` | Keep the stylesheets of the blocks on a page |
| `wedocs_elementor_can_render_single_doc` | Say that Elementor can draw the page of a doc |
| `wedocs_single_doc_renderer` | Say who draws the page of a doc |
| `wedocs_doc_page` | What the block "weDocs Doc Page" draws |

The hooks of the list of docs are in [docs home and templates](docs-home-and-templates.md).

## 6 Data

- A block or a shortcode keeps its values in the text of the page.
- A widget keeps them in the data of Elementor for the page.
- The templates of the Site Editor are part of the plugin until an owner changes one. Then WordPress stores a copy.
- The options `wedocs_elementor_templates_imported` and `wedocs_elementor_templates_repaired` remember the import of the template for Elementor.

## 7 REST

`GET /shortcode-pages` names the pages that show a shortcode or its block. The blocks of the editor draw their preview through the route of WordPress for blocks.

## 8 Permissions

Whoever may edit the page may add a part. What it shows depends on the reader, not on the author of the page.

## 9 Differences between the two admin looks

None. The panel Shortcodes in the settings has the same content.

## 10 Dependencies

- WordPress 6.7 for the templates of the Site Editor.
- Elementor for the widgets, and Elementor Pro for the page of a doc made with it.

## 11 Extension points

- An add-on can register its own shortcode and name it in the panel with the filter `wedocs.settings.shortcodes`.
- A look added to the docs home is offered in the block and in the Site Editor, too.

## Known gaps

- The folder `src/blocks/AdvanceContributors` holds a block that is not registered.
- The file `includes/Elementor/Widgets/Search.php` holds a widget that is not registered.
- Some blocks and widgets do not follow the switches under General, see ADR 0040 and ADR 0042.

_Verified against free `9f6c92ed` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
