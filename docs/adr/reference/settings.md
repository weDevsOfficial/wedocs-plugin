---
id: wedocs-ref-settings
title: "Every setting"
status: Accepted
version: 3.0.0
as_of: "free 9f6c92ed"
scope: free
look: both
areas: [settings]
last_verified: 2026-12-30
---

# Every setting

This page is generated from the running plugin and its code. Do not edit it by hand. It lists the settings of weDocs without an add-on. The key is `group.name` in the option `wedocs_settings`; the default is the value of a site that never saved. "Shown when" is the condition under which the field stands in the panel.

## General

The docs home page and what readers can do on an article.

| Key | Label | Kind | Default | Shown when | What it does |
|---|---|---|---|---|---|
| `general.docs_home` | weDocs Home | page | `0` | always | The page that holds the [wedocs] shortcode. |
| `general.email` | Email Feedback on Article | switch | `on` | always | Invite readers to share their thoughts through an email feedback form |
| `general.email_to` | Email Address | text | (empty) | always | Where feedback is sent. Separate several addresses with a comma. Left empty, it goes to the administrator of the site. |
| `general.enable_search` | Enable searchbar on docs home | switch | `on` | always | Enable searchbar on docs homepage, applicable only for those using the [weDocs] shortcode |
| `general.helpful` | Helpful Feedback on Article | switch | `on` | always | Enabling helpful feedback on your article allows readers to provide opinions on your content |
| `general.comments` | Allow Comments on Article | switch | `off` | always | Increase reader engagement by turning on comments |
| `general.print` | Allow Article Printing | switch | `on` | always | Allow users to print articles directly from the website |
| `general.markdown` | Markdown for AI tools | switch | `on` | always | Each doc also answers as plain Markdown, at its address with .md at the end, and /llms.txt lists your docs. Nobody gets more than they can read on the site. |
| `general.show_faq` | Show FAQ on Docs Home | switch | `off` | always | Display the FAQ section on the documentation home page where the [wedocs] shortcode is used |
| `general.single_doc_template` | Single Doc Template | select (``, `legacy`, `block`, `elementor`) | (empty) | always | Which template renders a single doc page. Automatic detects the active theme; the others force Classic, Block or Elementor. The Theme Builder of Elementor Pro is not active: with Elementor chosen, doc pages use the template of weDocs. |

## Templates

How the docs home and the single doc page look. Pages built with blocks or Elementor keep their own look.

| Key | Label | Kind | Default | Shown when | What it does |
|---|---|---|---|---|---|
| `templates.home` | Template of the docs home | template (`cards`, `help-desk`, `tiles`, `directory`) | `cards` | always | The look of the page with the [wedocs] shortcode. A shortcode can name another one: [wedocs template="help-desk"]. |
| `templates.show_heading` | Show the heading | switch | `on` | `templates.home` is `help-desk` or `tiles` or `directory` | The line of the template above your docs. |
| `templates.heading` | Heading | text | (empty) | `templates.home` is `help-desk` or `tiles` or `directory` | Left empty, the template has its own. |
| `templates.popular` | Most-read articles | switch | `on` | `templates.home` is `help-desk` | Links to the four articles with the most views. |
| `templates.pattern` | Icon pattern | switch | `on` | `templates.home` is `help-desk` | The icons of your docs in the background of the band. |
| `templates.trending` | Trending articles | switch | `off` | `templates.home` is `help-desk` | The ten articles with the most views as cards below the band, in place of the links in it. |
| `templates.recent` | Recently updated | switch | `off` | `templates.home` is `help-desk` | The ten articles that were changed last, as cards. |
| `templates.products` | Browse by product | switch | `on` | `templates.home` is `help-desk` | The list of your docs. |
| `templates.dark_topics` | Dark background for the docs | switch | `off` | `templates.home` is `help-desk`; `templates.products` is `on` | The list of your docs stands as cards on a dark band. |
| `templates.categories` | Browse by category | switch | `off` | `templates.home` is `help-desk` | The sections of all your docs as cards. |
| `templates.columns` | Columns | number (2 to 4) | `3` | `templates.home` is `help-desk` or `tiles` or `directory` | On a wide screen. A narrow one has fewer. |
| `templates.icons` | Icons | switch | `on` | `templates.home` is `cards` or `help-desk` or `tiles` or `directory` | The icon you pick for a doc in the Docs screen. Gallery shows it only where a doc has no featured image. |
| `templates.text` | Short text of each doc | switch | `on` | `templates.home` is `help-desk` or `tiles` | Its excerpt, or the start of its text. |
| `templates.count` | Number of articles | switch | `on` | `templates.home` is `help-desk` or `tiles` or `directory` | How many articles are in it. |
| `templates.new_tab` | Open docs in a new tab | switch | `off` | always | For the links on the docs home. In the same tab a doc opens faster. A shortcode can say it for itself: [wedocs new_tab="yes"]. |
| `templates.article` | Template of the single doc page | template (`classic`, `reader`, `compact`) | `classic` | always | The look of a doc that weDocs draws itself. With the block template or Elementor under General, that one decides. |
| `templates.resize` | Readers can resize the list of docs | switch | `off` | always | A handle between the list and the article, also in the block template. The browser of the reader remembers the width, and a double click resets it. Reader has no list beside the article. |
| `templates.width` | Width of the docs | select (`full`, `custom`, `theme`) | `full` | always | For the docs home and every doc. The other pages of your site keep the width of your theme. The block template and Elementor have a width of their own. |
| `templates.max_width` | Widest, in pixels | number (600 to 3000) | `1440` | `templates.width` is `custom` | On a narrower screen the docs take all of it. |
| `templates.page_title` | Page title on the docs home | switch | `on` | always | The title your theme shows above the list of docs. Most templates have a heading of their own. |
| `templates.site_header` | Site header | switch | `on` | always | The header of your theme on the docs home and on every doc. |
| `templates.site_footer` | Site footer | switch | `on` | always | The footer of your theme on the docs home and on every doc. |
| `templates.theme_color` | Use the colour of your theme | switch | `off` | always | Buttons and links of your docs take the colour of the buttons of your theme, instead of one that is picked for the docs. It gets darker where it would be hard to read. |

## AI Control

The AI provider, its model and its API key.

| Key | Label | Kind | Default | Shown when | What it does |
|---|---|---|---|---|---|
| `ai.default_provider` | Default AI Provider | providers (`openai`, `anthropic`, `google`) | `openai` | always | Writes and answers in all AI features unless another one is chosen there. Each keeps its own key and model. |
| `ai.providers.openai.api_key` | OpenAI API Key | secret | (empty) | `ai.default_provider` is `openai` | The key is kept on your site and is never shown again. |
| `ai.providers.openai.selected_model` | OpenAI Model | select (`gpt-4o`, `gpt-4o-mini`, `gpt-4-turbo`, `gpt-4`, `gpt-3.5-turbo`) | `gpt-4o` | `ai.default_provider` is `openai` | Select the model for this provider |
| `ai.providers.anthropic.api_key` | Anthropic Claude API Key | secret | (empty) | `ai.default_provider` is `anthropic` | The key is kept on your site and is never shown again. |
| `ai.providers.anthropic.selected_model` | Anthropic Claude Model | select (`claude-opus-4-5-20251101`, `claude-opus-4-20250514`, `claude-sonnet-4-20250514`, `claude-3-7-sonnet-20250219`, `claude-3-5-sonnet-20241022`, `claude-3-5-sonnet-20240620`, `claude-3-5-haiku-20241022`, `claude-3-opus-20240229`, `claude-3-haiku-20240307`) | `claude-opus-4-5-20251101` | `ai.default_provider` is `anthropic` | Select the model for this provider |
| `ai.providers.google.api_key` | Google Gemini API Key | secret | (empty) | `ai.default_provider` is `google` | The key is kept on your site and is never shown again. |
| `ai.providers.google.selected_model` | Google Gemini Model | select (`gemini-2.5-flash`, `gemini-2.5-pro`, `gemini-2.5-flash-lite`, `gemini-flash-latest`, `gemini-pro-latest`) | `gemini-2.5-flash` | `ai.default_provider` is `google` | Select the model for this provider |

40 settings.

_Generated from free 9f6c92ed on 2026-12-30._
