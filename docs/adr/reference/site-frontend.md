---
id: wedocs-ref-site-frontend
title: "The site frontend"
status: Accepted
version: 3.0.0
as_of: "free b012db53"
scope: free
look: both
areas: [site, architecture]
last_verified: 2026-12-30
---

# The site frontend

How weDocs draws on the site. The rules are in ADR 0012 to ADR 0016.

## 1 Purpose and ownership

This part shows docs to readers: the docs home, the page of a doc, the FAQ and the feedback. PHP is in `includes/Frontend`, `templates` and `includes/Frontend.php`, the scripts and styles in `src/frontend`.

## 2 Entry points

| Way in | Where it starts |
|---|---|
| `[wedocs]` | `free:includes/Shortcode.php::shortcode()` |
| `[wedocs_faq]` | `free:includes/Shortcode.php::faq_shortcode()` |
| Docs Grid block with a template | `free:includes/Frontend/DocsGridBlock.php::render()` |
| FAQ block | `free:includes/Frontend/PageBlock.php::draw()` |
| Doc Page block | `free:includes/Frontend/DocPageBlock.php::render()` |
| Page of a doc in PHP | `free:includes/Frontend.php::template_loader()` |
| Address with `.md` and `/llms.txt` | `free:includes/Frontend/MarkdownPages.php::register_hooks()` |

## 3 Key classes

| Class | Job |
|---|---|
| `free:includes/Frontend/Renderer.php::Renderer` | Prints parts, loads scripts and styles |
| `free:includes/Frontend/Html.php::Html` | Builds an element and escapes everything in it |
| `free:includes/Frontend/Kit.php::Kit` | Buttons, icons and pages in PHP, the same as in `src/frontend/kit` |
| `free:includes/Frontend/DocsHomePart.php::DocsHomePart` | Data and drawing of the cards |
| `free:includes/Frontend/FaqPart.php::FaqPart`, `free:includes/Frontend/FeedbackPart.php::FeedbackPart` | The two other parts |
| `free:includes/Services/DocTemplates.php::DocTemplates` | Which template counts, and its options |
| `free:includes/Frontend/PageFrame.php::PageFrame` | Width, header, footer and title around the docs |
| `free:includes/Frontend/Colors.php::Colors` | Colours that can be read |
| `free:includes/Frontend/Prerender.php::Prerender` | Pages that are loaded before the click |

### The parts

| Part | Printed for | React side |
|---|---|---|
| `docs-home` | Template Cards | `free:src/frontend/parts/docs-home.tsx` |
| `docs-home-help-desk` | Template Help desk | `free:src/frontend/parts/home/help-desk.tsx` |
| `docs-home-tiles` | Template Tiles | `free:src/frontend/parts/home/tiles.tsx` |
| `docs-home-directory` | Template Directory | `free:src/frontend/parts/home/directory.tsx` |
| `faq` | Questions | `free:src/frontend/parts/faq.tsx` |
| `feedback` | A doc outside of its own page | `free:src/frontend/parts/feedback.tsx` |

weDocs itself does not print the part `feedback` anywhere. `free:includes/Frontend/Renderer.php::feedback()` is there for an add-on. The page of a doc has template files for the vote and the form.

## 4 Flow

1. A shortcode asks the service of the docs home for the docs the reader may read.
2. The renderer asks whether a file of the theme draws this part. If so, the old way is taken.
3. The template gets the data, adds what it shows and draws HTML.
4. The renderer prints the element, the data as JSON, and queues script and style.
5. In the browser the runtime finds the element, loads the file of the part, and React takes it over.

### What loads when

| File | When |
|---|---|
| `site.js`, `site.css` | On a page with a part |
| `site-docs-home.js` and the other files of the parts | When their part is on the page |
| `site-search.js`, `site-help.js` | When the dialog opens for the first time |
| `home-help-desk.css`, `home-tiles.css`, `home-directory.css` | With their template |
| `single-doc.css`, `single-doc.js` | On the page of a doc drawn in PHP |
| `article-reader.css`, `article-compact.css` | With their template |
| `frontend.css`, `assets/js/frontend.js` | On the page of a doc, and where an old template file draws |

## 5 Hooks

| Hook | Use |
|---|---|
| `wedocs_before_main_content`, `wedocs_after_main_content` | Around the page of a doc |
| `wedocs_docs_home_templates`, `wedocs_single_doc_templates` | More templates |
| `wedocs_doc_page` | Another page inside the Doc Page block |
| `wedocs_get_doc_listing_template_args`, `wedocs_get_faq_listing_template_args` | Change what the lists get |
| `wedocs_shortcode_page_parent_args`, `wedocs_shortcode_page_section_args` | Change the queries of the docs home |
| `wedocs_docs_home_open_in_new_tab` | Links in a new tab |
| `wedocs_prerender_docs` | Switch off loading before the click |
| `wedocs_theme_color`, `wedocs_search_modal_active_colors` | Colours |

## 6 Data

A part prints its data into the page. It holds titles, addresses, short texts and counts of docs the reader may read. The runtime also gets the address of the routes, the texts of the dialogs and, for a user who is logged in, a nonce with name and e-mail address for the form.

## 7 REST

The scripts of the site call `search/quick`, `search/count`, the vote and the mail under `feedback`, and `analytics/view`. The block for a summary calls `ai/summaries`. All of them answer visitors. See [REST and permissions](rest-and-permissions.md).

## 8 Permissions

Every list goes through the rules of ADR 0022 and ADR 0023 before it is drawn. A drawing class never decides what a reader may see.

## 9 Differences between the two admin looks

None. The site is the same on both branches.

## 10 Dependencies

- React comes from WordPress. The runtime has no other library.
- The page of a doc and the old template files use jQuery and a small library for heading links.
- Tailwind is a build tool here, not a file on the site.

## 11 Extension points

- A part of an add-on: `free:includes/Frontend/Renderer.php::part()` in PHP and `free:src/frontend/mount.tsx::register()` in the browser.
- A template: ADR 0014.
- `window.wedocs.frontend` holds `kit`, `mount`, `register`, `request`, `useSearch`, `usePartPages`, `openSearch`, `openHelp` and `home`: `free:src/frontend/index.ts::frontend`.

## Known gaps

- The docs home and the FAQ are drawn twice, and no test compares the two drawings. See ADR 0012.
- The settings do not tell an owner that a file of the theme draws a part. See ADR 0016.

_Verified against free `b012db53` on 2026-12-30; the places in the code are listed in [the claims list](verification-3.0.0.md)._
